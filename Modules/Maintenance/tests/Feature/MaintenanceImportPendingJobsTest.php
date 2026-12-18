<?php

namespace Modules\Maintenance\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Maintenance\Models\MaintenanceLocation;
use Modules\Maintenance\Models\MaintenanceLog;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MaintenanceImportPendingJobsTest extends TestCase
{
    use DatabaseTransactions;

    private function makeFixture(): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['S/N', 'Pending maintenance job', 'Location', 'Level of urgency', 'Status', 'Expected date of completion', 'Cost implication (₦)'],
            [1, 'Mould treatment', 'AP1, AP2, AP8, AP9, AP10, AP14, AP15, AP17, AP18, T1 and Penthouse', '', 'Done at AP1, AP2, AP18 and AP10; In progress on the rest', '', ''],
            [2, 'Generator servicing', 'Generator house', '', 'Awaiting new quotation from the vendor', '', ''],
            [3, 'AC repair', 'T1', '', 'Awaiting approval', '', ''],
            [4, 'Lobby light replacement', 'Lobby entrance', '', 'To be advised by the management', '', ''],
            [5, 'Leak in AP3', 'AP3', '', '', '', ''],
            [6, 'Broken door', 'AP4', '', 'In progress', '', ''],
        ]);

        $path = tempnam(sys_get_temp_dir(), 'pending-jobs-import-').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }

    #[Test]
    public function import_is_dry_run_by_default_and_apply_creates_structured_jobs_idempotently(): void
    {
        $path = $this->makeFixture();

        try {
            $this->artisan('maintenance:import-pending-jobs', ['--file' => $path])
                ->expectsOutputToContain('DRY RUN')
                ->assertExitCode(0);

            $this->assertSame(0, MaintenanceLog::count());
            $this->assertSame(0, MaintenanceLocation::count());

            $this->artisan('maintenance:import-pending-jobs', ['--file' => $path, '--apply' => true])
                ->assertExitCode(0);

            $this->assertSame(6, MaintenanceLog::count());
            $this->assertTrue(MaintenanceLocation::where('branch', 'primary')->where('name', 'AP1')->exists());
            $this->assertTrue(MaintenanceLocation::where('name', 'Lobby entrance')->exists());

            $mould = MaintenanceLog::where('nature_of_complaint', 'Mould treatment')->firstOrFail();
            $this->assertNull($mould->urgency);
            $this->assertTrue($mould->urgency_to_set);
            $this->assertSame('in_progress', $mould->status);
            $this->assertCount(11, $mould->jobLocations);
            $this->assertSame(4, $mould->completedLocationsCount());
            $this->assertSame('4 of 11 locations done', $mould->multiLocationProgressLabel());
            $completedLocations = $mould->jobLocations()->where('status', 'completed')->with('location')->get()->pluck('location.name')->sort()->values()->all();
            $this->assertSame(['AP1', 'AP10', 'AP18', 'AP2'], $completedLocations);
            $this->assertStringContainsString('Done at AP1, AP2, AP18 and AP10', $mould->notes()->firstOrFail()->body);
            $this->assertStringContainsString('Per-location split', $mould->notes()->firstOrFail()->body);

            $this->assertSame('awaiting_quotation', MaintenanceLog::where('nature_of_complaint', 'Generator servicing')->firstOrFail()->status);
            $this->assertSame('awaiting_approval', MaintenanceLog::where('nature_of_complaint', 'AC repair')->firstOrFail()->status);
            $this->assertSame('on_hold_management', MaintenanceLog::where('nature_of_complaint', 'Lobby light replacement')->firstOrFail()->status);
            $this->assertSame('new', MaintenanceLog::where('nature_of_complaint', 'Leak in AP3')->firstOrFail()->status);
            $this->assertSame('in_progress', MaintenanceLog::where('nature_of_complaint', 'Broken door')->firstOrFail()->status);

            $awaitingQuote = MaintenanceLog::where('nature_of_complaint', 'Generator servicing')->firstOrFail();
            $this->assertTrue($awaitingQuote->urgency_to_set);
            $this->assertSame('Awaiting new quotation from the vendor', $awaitingQuote->notes()->firstOrFail()->body);

            $this->artisan('maintenance:import-pending-jobs', ['--file' => $path, '--apply' => true])
                ->assertExitCode(0);
            $this->assertSame(6, MaintenanceLog::count());
        } finally {
            @unlink($path);
        }
    }

    #[Test]
    public function import_command_reports_missing_workbook(): void
    {
        $this->artisan('maintenance:import-pending-jobs', ['--file' => sys_get_temp_dir().'/missing-pending-jobs.xlsx'])
            ->expectsOutputToContain('Workbook not found')
            ->assertExitCode(1);
    }
}
