<?php

namespace Modules\Maintenance\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Maintenance\Models\MaintenanceLocation;
use Modules\Maintenance\Models\MaintenanceLog;
use Modules\Maintenance\Models\MaintenanceLogLocation;
use Modules\Maintenance\Models\MaintenanceLogNote;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class ImportPendingJobs extends Command
{
    protected $signature = 'maintenance:import-pending-jobs
        {--file= : Path to the sample workbook (default: docs/samples/Pending_Job_GGm.xlsx)}
        {--branch=primary : Branch key for imported locations/jobs}
        {--apply : Persist the imported jobs (default is dry run)}';

    protected $description = 'Import pending maintenance jobs from the GGM sample spreadsheet (dry run by default)';

    public function handle(): int
    {
        $file = $this->option('file') ?: base_path('docs/samples/Pending_Job_GGm.xlsx');
        $branch = (string) $this->option('branch');

        if (! is_file($file)) {
            $this->error('Workbook not found: '.$file);

            return self::FAILURE;
        }

        if (! array_key_exists($branch, MaintenanceLocation::branchOptions())) {
            $this->error('Invalid branch key: '.$branch);

            return self::FAILURE;
        }

        try {
            $spreadsheet = IOFactory::load($file);
        } catch (\Throwable $e) {
            $this->error('Unable to read workbook: '.$e->getMessage());

            return self::FAILURE;
        }

        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, false);
        $headerIndex = null;
        $columns = [];

        foreach ($rows as $index => $row) {
            $normalized = array_map(fn ($cell) => Str::lower(trim((string) $cell)), $row);
            $hasJob = collect($normalized)->contains(fn ($cell) => str_contains($cell, 'pending') && (str_contains($cell, 'job') || str_contains($cell, 'maintenance')));
            $hasLocation = collect($normalized)->contains(fn ($cell) => str_contains($cell, 'location'));
            if ($hasJob && $hasLocation) {
                $headerIndex = $index;
                foreach ($normalized as $col => $label) {
                    if ($columns === [] || ! isset($columns['sn'])) {
                        if (str_contains($label, 's/n') || $label === 'sn' || $label === '#') {
                            $columns['sn'] = $col;
                        }
                    }
                    if (! isset($columns['job']) && (str_contains($label, 'pending') || str_contains($label, 'job') || str_contains($label, 'complaint'))) {
                        $columns['job'] = $col;
                    }
                    if (! isset($columns['location']) && str_contains($label, 'location')) {
                        $columns['location'] = $col;
                    }
                    if (! isset($columns['urgency']) && str_contains($label, 'urgency')) {
                        $columns['urgency'] = $col;
                    }
                    if (! isset($columns['status']) && str_contains($label, 'status')) {
                        $columns['status'] = $col;
                    }
                    if (! isset($columns['expected']) && str_contains($label, 'expected')) {
                        $columns['expected'] = $col;
                    }
                    if (! isset($columns['cost']) && str_contains($label, 'cost')) {
                        $columns['cost'] = $col;
                    }
                }
                break;
            }
        }

        if ($headerIndex === null || ! isset($columns['job'], $columns['location'])) {
            $this->error('Could not find the Pending Jobs header row (expected columns like S/N, Pending maintenance job, Location, Level of urgency, Status, Expected date of completion, Cost implication).');

            return self::FAILURE;
        }

        $items = [];
        foreach ($rows as $index => $row) {
            if ($index <= $headerIndex) {
                continue;
            }

            $job = trim((string) ($row[$columns['job']] ?? ''));
            if ($job === '') {
                continue;
            }

            $locationText = trim((string) ($row[$columns['location']] ?? ''));
            $statusText = trim((string) ($row[$columns['status']] ?? ''));
            $status = $this->mapStatus($statusText);
            $locationNames = $this->parseLocations($locationText);
            $isMould = str_contains(Str::lower($job), 'mould') || str_contains(Str::lower($job), 'mold');

            $locationStatuses = [];
            if ($isMould) {
                $completedNames = ['ap1', 'ap2', 'ap18', 'ap10'];
                foreach ($locationNames as $name) {
                    $locationStatuses[$name] = in_array(Str::lower($name), $completedNames, true)
                        ? MaintenanceLog::STATUS_COMPLETED
                        : MaintenanceLog::STATUS_IN_PROGRESS;
                }
                $statuses = array_values($locationStatuses);
                $status = collect($statuses)->every(fn ($value) => $value === MaintenanceLog::STATUS_COMPLETED)
                    ? MaintenanceLog::STATUS_COMPLETED
                    : MaintenanceLog::STATUS_IN_PROGRESS;
            } else {
                foreach ($locationNames as $name) {
                    $locationStatuses[$name] = $status;
                }
            }

            $expected = isset($columns['expected']) ? $this->parseDate($row[$columns['expected']] ?? null) : null;
            $cost = isset($columns['cost']) ? $this->parseCost($row[$columns['cost']] ?? null) : null;

            $items[] = [
                'row' => $index + 1,
                'job' => $job,
                'locations' => $locationNames,
                'location_statuses' => $locationStatuses,
                'status' => $status,
                'original_status' => $statusText,
                'expected' => $expected,
                'estimated_cost' => $cost,
                'is_mould' => $isMould,
            ];
        }

        $totalLocations = collect($items)->sum(fn ($item) => count($item['locations']));

        if (! $this->option('apply')) {
            $this->info('DRY RUN — no database changes will be made.');
            $this->table(
                ['Row', 'Pending maintenance job', 'Locations', 'Mapped status', 'Location statuses'],
                array_map(fn ($item) => [
                    $item['row'],
                    Str::limit($item['job'], 60),
                    implode(', ', $item['locations']),
                    MaintenanceLog::STATUSES[$item['status']] ?? $item['status'],
                    $item['is_mould']
                        ? collect($item['location_statuses'])->map(fn ($status, $name) => $name.': '.$status)->implode(', ')
                        : 'same as job',
                ], $items)
            );
            $this->info(count($items).' jobs, '.$totalLocations.' location entries found. Re-run with --apply to import.');

            return self::SUCCESS;
        }

        $source = basename($file);
        $imported = 0;
        $skipped = 0;
        $createdLocations = 0;

        DB::transaction(function () use ($items, $branch, $source, &$imported, &$skipped, &$createdLocations) {
            $nextSort = (int) MaintenanceLocation::withTrashed()->where('branch', $branch)->max('sort_order') + 10;

            foreach ($items as $item) {
                if (MaintenanceLog::where('import_source', $source)->where('import_row', $item['row'])->exists()) {
                    $skipped++;

                    continue;
                }

                $locationModels = [];
                foreach ($item['locations'] as $name) {
                    $location = MaintenanceLocation::withTrashed()->firstOrNew([
                        'branch' => $branch,
                        'name' => $name,
                    ]);
                    $isNew = ! $location->exists;
                    if ($isNew || $location->trashed()) {
                        if ($isNew) {
                            $location->fill([
                                'code' => preg_replace('/\s+/', '_', Str::lower($name)),
                                'type' => in_array(Str::lower($name), ['lobby entrance', 'generator house', 'laundry', 'swimming pool', 'building exterior'], true)
                                    ? 'common_area'
                                    : (str_contains(Str::lower($name), 'office') ? 'office' : 'unit'),
                                'sort_order' => $nextSort,
                            ]);
                            $nextSort += 10;
                            $createdLocations++;
                        }
                        $location->is_active = true;
                        $location->deleted_at = null;
                        $location->save();
                    } elseif ($location->is_active !== true) {
                        $location->is_active = true;
                        $location->save();
                    }
                    $locationModels[$name] = $location;
                }

                $names = $item['locations'];
                $log = MaintenanceLog::create([
                    'location' => Str::limit(implode(', ', $names), 97, '...'),
                    'branch' => $branch,
                    'department' => 'Maintenance',
                    'priority' => 'medium',
                    'urgency' => null,
                    'urgency_to_set' => true,
                    'assigned_to' => null,
                    'expected_completion_date' => $item['expected'],
                    'complaint_datetime' => now(),
                    'nature_of_complaint' => $item['job'],
                    'lodged_by' => 'GGM Pending Jobs Import',
                    'received_by' => null,
                    'estimated_cost' => $item['estimated_cost'],
                    'actual_cost' => null,
                    'cost_of_fixing' => null,
                    'status' => $item['status'],
                    'completion_date' => $item['status'] === MaintenanceLog::STATUS_COMPLETED ? today()->toDateString() : null,
                    'import_source' => $source,
                    'import_row' => $item['row'],
                ]);

                foreach ($item['locations'] as $name) {
                    MaintenanceLogLocation::create([
                        'maintenance_log_id' => $log->id,
                        'maintenance_location_id' => $locationModels[$name]->id,
                        'status' => $item['location_statuses'][$name] ?? $item['status'],
                        'notes' => null,
                        'completed_date' => ($item['location_statuses'][$name] ?? $item['status']) === MaintenanceLog::STATUS_COMPLETED
                            ? today()->toDateString()
                            : null,
                    ]);
                }

                if ($item['original_status'] !== '') {
                    $noteBody = $item['original_status'];
                    if ($item['is_mould']) {
                        $noteBody .= "\nPer-location split: AP1, AP2, AP18, AP10 completed; remaining locations in progress.";
                    }

                    MaintenanceLogNote::create([
                        'maintenance_log_id' => $log->id,
                        'user_id' => null,
                        'body' => $noteBody,
                    ]);
                }

                $imported++;
            }
        });

        $this->info('Imported '.$imported.' jobs ('.$createdLocations.' new locations). Skipped '.$skipped.' existing imported rows.');
        $this->warn('All imported jobs have urgency empty and flagged "urgency to be set". Set urgency in the admin UI.');

        return self::SUCCESS;
    }

    private function parseLocations(string $value): array
    {
        if (trim($value) === '') {
            return ['Unspecified'];
        }

        $parts = preg_split('/\s*(?:,|;|\r\n|\r|\n|&|\band\b)\s*/i', $value) ?: [];
        $result = [];
        $seen = [];
        foreach ($parts as $part) {
            $part = trim(preg_replace('/\s+/', ' ', $part), " \t\n\r\0\x0B.-");
            if ($part === '') {
                continue;
            }
            $key = Str::lower($part);
            if (! isset($seen[$key])) {
                $seen[$key] = true;
                $result[] = $part;
            }
        }

        return $result ?: ['Unspecified'];
    }

    private function mapStatus(string $raw): string
    {
        $text = Str::lower(trim($raw));
        if ($text === '') {
            return MaintenanceLog::STATUS_NEW;
        }

        if (str_contains($text, 'awaiting new quotation') || (str_contains($text, 'await') && str_contains($text, 'quotation'))) {
            return MaintenanceLog::STATUS_AWAITING_QUOTATION;
        }
        if (str_contains($text, 'awaiting approval') || str_contains($text, 'await approval')) {
            return MaintenanceLog::STATUS_AWAITING_APPROVAL;
        }
        if (str_contains($text, 'to be advised') || (str_contains($text, 'management') && (str_contains($text, 'advise') || str_contains($text, 'decision') || str_contains($text, 'hold')))) {
            return MaintenanceLog::STATUS_ON_HOLD_MANAGEMENT;
        }
        if (str_contains($text, 'in progress') || str_contains($text, 'in-progress') || str_contains($text, 'ongoing')) {
            return MaintenanceLog::STATUS_IN_PROGRESS;
        }
        if (preg_match('/\b(done|completed|complete|fixed)\b/', $text)) {
            return MaintenanceLog::STATUS_COMPLETED;
        }
        if (str_contains($text, 'approved')) {
            return MaintenanceLog::STATUS_APPROVED;
        }
        if (str_contains($text, 'hold') && (str_contains($text, 'material') || str_contains($text, 'vendor'))) {
            return MaintenanceLog::STATUS_ON_HOLD_MATERIALS;
        }
        if (str_contains($text, 'cancel')) {
            return MaintenanceLog::STATUS_CANCELLED;
        }

        return MaintenanceLog::STATUS_NEW;
    }

    private function parseDate(mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        try {
            if (is_numeric($value)) {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            }

            return date('Y-m-d', strtotime((string) $value));
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseCost(mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        if (is_numeric($value)) {
            return number_format((float) $value, 2, '.', '');
        }

        $clean = preg_replace('/[^0-9.\-]/', '', (string) $value);
        if ($clean === '' || ! is_numeric($clean)) {
            return null;
        }

        return number_format((float) $clean, 2, '.', '');
    }
}
