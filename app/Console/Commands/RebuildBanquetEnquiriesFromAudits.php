<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Banquet\Models\BanquetEnquiry;

class RebuildBanquetEnquiriesFromAudits extends Command
{
    protected $signature = 'banquet:rebuild-enquiries-from-audits
                            {--apply : Insert recovered enquiries instead of only reporting them}
                            {--limit=100 : Maximum audit rows to inspect}';

    protected $description = 'Rebuild missing banquet enquiries from audit create payloads (dry-run by default)';

    public function handle(): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $apply = (bool) $this->option('apply');

        $audits = DB::table('audits')
            ->where('auditable_type', BanquetEnquiry::class)
            ->where('event', 'created')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        if ($audits->isEmpty()) {
            $this->warn('No BanquetEnquiry create audits were found.');

            return self::SUCCESS;
        }

        $rows = [];
        $recoverable = [];

        foreach ($audits as $audit) {
            $values = json_decode((string) $audit->new_values, true);

            if (! is_array($values)) {
                $rows[] = [$audit->id, 'invalid JSON', 'skipped'];

                continue;
            }

            $reference = $values['reference'] ?? null;
            $existing = BanquetEnquiry::query()
                ->when($reference, fn ($q) => $q->where('reference', $reference))
                ->when(! $reference, function ($q) use ($values) {
                    $q->where('email', $values['email'] ?? '')
                        ->where('event_date', $values['event_date'] ?? '');
                })
                ->exists();

            if ($existing) {
                $rows[] = [$audit->id, $values['email'] ?? '—', 'already exists'];

                continue;
            }

            $required = ['name', 'email', 'phone', 'event_type', 'event_date', 'guest_count', 'catering_option'];
            $missing = array_values(array_filter($required, fn ($key) => empty($values[$key])));

            if ($missing !== []) {
                $rows[] = [$audit->id, $values['email'] ?? '—', 'missing: '.implode(', ', $missing)];

                continue;
            }

            $rows[] = [$audit->id, $values['email'], $apply ? 'recovering' : 'would recover'];
            $recoverable[] = [$audit, $values];
        }

        $this->table(['Audit ID', 'Email', 'Result'], $rows);

        if (! $apply) {
            $this->info('Dry run only. Re-run with --apply to insert recoverable enquiries.');

            return self::SUCCESS;
        }

        $created = 0;
        $failed = 0;

        foreach ($recoverable as [$audit, $values]) {
            try {
                DB::transaction(function () use ($audit, $values) {
                    $enquiry = BanquetEnquiry::create([
                        'name' => $values['name'],
                        'email' => $values['email'],
                        'phone' => $values['phone'],
                        'company' => $values['company'] ?? null,
                        'event_type' => $values['event_type'],
                        'event_date' => $values['event_date'],
                        'event_end_date' => $values['event_end_date'] ?? $values['event_date'],
                        'guest_count' => $values['guest_count'],
                        'start_time' => $values['start_time'] ?? null,
                        'end_time' => $values['end_time'] ?? null,
                        'setup_style' => $values['setup_style'] ?? null,
                        'catering_option' => $values['catering_option'],
                        'accommodation_required' => (bool) ($values['accommodation_required'] ?? false),
                        'rooms_required' => $values['rooms_required'] ?? null,
                        'arrival_date' => $values['arrival_date'] ?? null,
                        'departure_date' => $values['departure_date'] ?? null,
                        'parking_required' => (bool) ($values['parking_required'] ?? false),
                        'site_inspection_required' => (bool) ($values['site_inspection_required'] ?? false),
                        'hear_about_us' => $values['hear_about_us'] ?? null,
                        'special_requirements' => $values['special_requirements'] ?? null,
                        'venue_interest' => $values['venue_interest'] ?? null,
                        'status' => $values['status'] ?? 'Pending',
                        'submitted_at' => $values['submitted_at'] ?? $audit->created_at,
                    ]);

                    $enquiry->forceFill([
                        'reference' => $values['reference']
                            ?? 'EVT-'.now('Africa/Lagos')->format('Ymd').'-'.str_pad((string) $enquiry->id, 4, '0', STR_PAD_LEFT),
                    ])->save();
                });

                $created++;
            } catch (\Throwable $e) {
                $failed++;
                Log::error('Could not rebuild banquet enquiry from audit', [
                    'audit_id' => $audit->id,
                    'error' => $e->getMessage(),
                ]);
                $this->error("Audit {$audit->id} failed: {$e->getMessage()}");
            }
        }

        $this->info("Recovered {$created} enquiry/enquiries; {$failed} failed.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
