<?php

namespace Modules\Banquet\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Banquet\Jobs\SendBanquetBeoAcknowledgementEmail;
use Modules\Banquet\Jobs\SendBanquetBeoEmail;
use Modules\Banquet\Models\BanquetBeoRevision;
use Modules\Banquet\Models\BanquetBeoShare;
use Modules\Banquet\Models\BanquetDepartment;
use Modules\Banquet\Models\BanquetOrder;

class BanquetBeoService
{
    public function __construct(
        private BanquetBeoData $data,
        private BanquetBeoPdfService $pdf,
        private BanquetBeoDocxService $docx,
    ) {}

    public function generate(BanquetOrder $order, array $input, ?User $user = null): BanquetBeoRevision
    {
        return DB::transaction(function () use ($order, $input, $user) {
            $latest = $order->beoRevisions()->first();
            $candidate = $this->data->build($order, $input);
            $hash = $this->hash($candidate);

            if ($latest && $latest->snapshot_hash === $hash) {
                $latest->update([
                    'pdf_path' => $this->pdf->generate($latest->setRelation('order', $order)),
                    'docx_path' => $this->docx->generate($latest->setRelation('order', $order)),
                    'generated_by' => $user?->id ?? $latest->generated_by,
                    'generated_at' => now(),
                ]);

                return $latest->fresh();
            }

            $revisionNo = ($latest?->revision_no ?? 0) + 1;
            $candidate['revision_no'] = $revisionNo;
            $candidate['top']['revision_no'] = $revisionNo;

            $revision = BanquetBeoRevision::create([
                'banquet_order_id' => $order->id,
                'revision_no' => $revisionNo,
                'status' => 'current',
                'snapshot_hash' => $hash,
                'snapshot' => $candidate,
                'change_summary' => $this->changeSummary($latest?->snapshot, $candidate, $revisionNo),
                'generated_by' => $user?->id,
                'generated_at' => now(),
            ]);

            if ($latest) {
                $latest->update([
                    'status' => 'superseded',
                    'superseded_at' => now(),
                    'superseded_by' => $user?->id,
                ]);
            }

            $revision->setRelation('order', $order);
            $revision->update([
                'pdf_path' => $this->pdf->generate($revision),
                'docx_path' => $this->docx->generate($revision),
            ]);

            return $revision->fresh();
        });
    }

    public function share(BanquetBeoRevision $revision, array $departmentCodes, ?User $user = null): array
    {
        $revision->loadMissing('order', 'shares');
        $departments = BanquetDepartment::whereIn('code', $departmentCodes)->get();
        $created = [];

        foreach ($departments as $department) {
            $emails = $this->addresses($department->email);
            if ($emails === []) {
                continue;
            }

            foreach ($emails as $email) {
                $share = BanquetBeoShare::create([
                    'banquet_beo_revision_id' => $revision->id,
                    'department_code' => $department->code,
                    'department_name' => $department->name,
                    'email' => $email,
                    'sent_by' => $user?->id,
                    'sent_at' => now(),
                    'acknowledgement_token' => Str::random(48),
                ]);

                try {
                    // Send immediately so the manager does not need a separate
                    // queue worker for the share action to deliver the BEO.
                    SendBanquetBeoEmail::dispatchSync($revision, $share);
                } catch (\Throwable $e) {
                    Log::warning('BEO email could not be sent immediately; queueing for retry', [
                        'share_id' => $share->id,
                        'email' => $share->email,
                        'error' => $e->getMessage(),
                    ]);

                    SendBanquetBeoEmail::dispatch($revision, $share);
                }

                $created[] = $share;
            }
        }

        if ($created !== []) {
            $snapshot = $revision->snapshot;
            $snapshot['distribution'] = array_values(array_unique(array_merge(
                (array) ($snapshot['distribution'] ?? []),
                array_column($created, 'department_code')
            )));
            $revision->update([
                'snapshot' => $snapshot,
                'snapshot_hash' => $this->hash($snapshot),
            ]);

            $revision->setRelation('order', $revision->order);
            $revision->update([
                'pdf_path' => $this->pdf->generate($revision),
                'docx_path' => $this->docx->generate($revision),
            ]);
        }

        return $created;
    }

    public function acknowledge(BanquetBeoShare $share, string $name): BanquetBeoShare
    {
        // Keep repeated submissions from overwriting the original acknowledgement
        // or sending duplicate manager notifications.
        if ($share->isAcknowledged()) {
            return $share;
        }

        $share->update([
            'acknowledged_name' => $name,
            'acknowledged_at' => now(),
        ]);

        $share = $share->fresh();

        try {
            SendBanquetBeoAcknowledgementEmail::dispatchSync($share);
        } catch (\Throwable $e) {
            Log::warning('BEO acknowledgement notification could not be sent immediately; queueing for retry', [
                'share_id' => $share->id,
                'email' => $share->email,
                'error' => $e->getMessage(),
            ]);

            SendBanquetBeoAcknowledgementEmail::dispatch($share);
        }

        return $share;
    }

    private function hash(array $snapshot): string
    {
        unset($snapshot['revision_no']);
        unset($snapshot['top']['revision_no']);

        return hash('sha256', json_encode($snapshot));
    }

    private function addresses(mixed $value): array
    {
        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/[,;]+/', $value) ?: [])));
    }

    private function changeSummary(?array $previous, array $next, int $revisionNo): string
    {
        if (! $previous) {
            return 'Revision 1: initial BEO.';
        }

        $labels = [
            'top' => 'event details',
            'agenda' => 'agenda',
            'departments' => 'department instructions',
            'distribution' => 'distribution list',
            'finance' => 'finance section',
        ];

        $changed = [];
        foreach ($labels as $key => $label) {
            if (json_encode($previous[$key] ?? null) !== json_encode($next[$key] ?? null)) {
                $changed[] = $label;
            }
        }

        return 'Revision '.$revisionNo.': '.($changed ? 'updated '.implode(', ', $changed) : 'regenerated document').'.';
    }
}
