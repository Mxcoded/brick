<?php

namespace Modules\Maintenance\Tests\Feature;

use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Excel;
use Modules\Maintenance\Exports\PendingJobsExport;
use Modules\Maintenance\Mail\PendingJobsReportMail;
use Modules\Maintenance\Models\MaintenanceLocation;
use Modules\Maintenance\Models\MaintenanceLog;
use Modules\Maintenance\Models\MaintenanceReportSend;
use Modules\Maintenance\Services\MaintenanceJobService;
use Modules\Maintenance\Services\MaintenancePendingReportService;
use Modules\Website\Models\Settings;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MaintenancePendingReportTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([ValidateCsrfToken::class]);
        Mail::fake();
        Storage::fake('local');

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        foreach ([
            'access_maintenance_dashboard', 'maintenance.read', 'maintenance.create', 'maintenance.update',
            'maintenance.jobs.create', 'maintenance.jobs.update', 'maintenance.urgency.set',
            'maintenance.reports.view', 'maintenance.reports.share',
        ] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $this->admin = User::factory()->create(['type' => 'staff', 'status' => 'active']);
        $this->admin->givePermissionTo([
            'access_maintenance_dashboard', 'maintenance.read', 'maintenance.create', 'maintenance.update',
            'maintenance.jobs.create', 'maintenance.jobs.update', 'maintenance.urgency.set',
            'maintenance.reports.view', 'maintenance.reports.share',
        ]);

        $this->setting('hotel_name', 'Brickspoint Hotel');
        $this->setting('branch_primary_name', 'Asokoro');
        $this->setting('branch_secondary_name', 'Wuse');
    }

    private function setting(string $key, string $value): void
    {
        Settings::updateOrCreate(['key' => $key, 'domain' => null], ['value' => $value, 'type' => 'string']);
        flush_site_settings();
    }

    private function location(string $name = 'AP1', string $branch = 'primary'): MaintenanceLocation
    {
        return MaintenanceLocation::firstOrCreate(
            ['branch' => $branch, 'name' => $name],
            ['code' => strtolower($name), 'type' => 'unit', 'is_active' => true, 'sort_order' => 1]
        );
    }

    private function makeJob(MaintenanceLocation $location, array $overrides = []): MaintenanceLog
    {
        $data = array_merge([
            'branch' => $location->branch,
            'department' => 'Maintenance',
            'location_ids' => [$location->id],
            'urgency' => 'normal',
            'assigned_to' => $this->admin->id,
            'expected_completion_date' => null,
            'complaint_datetime' => now()->format('Y-m-d H:i:s'),
            'nature_of_complaint' => 'Maintenance job',
            'lodged_by' => 'Tester',
            'received_by' => 'Desk',
            'status' => 'new',
            'affects_room_availability' => false,
            'estimated_cost' => null,
            'quoted_cost' => null,
            'approved_cost' => null,
            'actual_cost' => null,
            'vendor' => null,
        ], $overrides);

        return app(MaintenanceJobService::class)->create($data, $this->admin);
    }

    #[Test]
    public function default_report_excludes_completed_and_cancelled_and_orders_by_urgency(): void
    {
        $location = $this->location();
        $normal = $this->makeJob($location, ['nature_of_complaint' => 'Normal job']);
        $urgentLate = $this->makeJob($location, [
            'nature_of_complaint' => 'Urgent late',
            'urgency' => 'urgent',
            'expected_completion_date' => now()->addDays(8)->toDateString(),
        ]);
        $urgentSoon = $this->makeJob($location, [
            'nature_of_complaint' => 'Urgent soon',
            'urgency' => 'urgent',
            'expected_completion_date' => now()->addDays(2)->toDateString(),
        ]);
        $critical = $this->makeJob($location, [
            'nature_of_complaint' => 'Critical job',
            'urgency' => 'critical',
            'expected_completion_date' => now()->addDays(4)->toDateString(),
        ]);
        $completed = $this->makeJob($location, ['nature_of_complaint' => 'Completed job', 'status' => 'completed']);
        $cancelled = $this->makeJob($location, ['nature_of_complaint' => 'Cancelled job', 'status' => 'cancelled']);

        $report = app(MaintenancePendingReportService::class)->report([]);
        $ids = $report['logs']->pluck('id')->all();

        $this->assertSame([$critical->id, $urgentSoon->id, $urgentLate->id, $normal->id], $ids);
        $this->assertNotContains($completed->id, $ids);
        $this->assertNotContains($cancelled->id, $ids);
        $this->assertSame(4, $report['summary']['total_pending']);
        $this->assertSame(1, $report['summary']['urgency_counts']['critical']);
        $this->assertSame(2, $report['summary']['urgency_counts']['urgent']);
        $this->assertSame(1, $report['summary']['urgency_counts']['normal']);

        $this->actingAs($this->admin)->get(route('maintenance.pending-jobs'))
            ->assertOk()
            ->assertSee('Pending Jobs Report')
            ->assertSee('Critical job')
            ->assertDontSee('Completed job')
            ->assertDontSee('Cancelled job');
    }

    #[Test]
    public function report_filters_cover_branch_urgency_status_location_vendor_date_overdue_and_completed_window(): void
    {
        $ap1 = $this->location('AP1', 'primary');
        $ap2 = $this->location('AP2', 'primary');
        $wuseLobby = $this->location('Lobby entrance', 'secondary');
        $vendor = 'Cool Air Ltd';

        $criticalOverdue = $this->makeJob($ap1, [
            'nature_of_complaint' => 'Critical overdue',
            'urgency' => 'critical',
            'expected_completion_date' => now()->subDays(2)->toDateString(),
            'vendor' => $vendor,
            'complaint_datetime' => now()->subDays(5)->format('Y-m-d H:i:s'),
        ]);
        $recentCompleted = $this->makeJob($ap2, [
            'nature_of_complaint' => 'Recently completed',
            'status' => 'completed',
            'complaint_datetime' => now()->subDays(3)->format('Y-m-d H:i:s'),
        ]);
        MaintenanceLog::whereKey($recentCompleted->id)->update(['completion_date' => now()->subDays(2)->toDateString()]);
        $oldCompleted = $this->makeJob($ap2, [
            'nature_of_complaint' => 'Old completed',
            'status' => 'completed',
            'complaint_datetime' => now()->subDays(40)->format('Y-m-d H:i:s'),
        ]);
        MaintenanceLog::whereKey($oldCompleted->id)->update(['completion_date' => now()->subDays(30)->toDateString()]);
        $secondaryJob = $this->makeJob($wuseLobby, [
            'nature_of_complaint' => 'Wuse job',
            'urgency' => 'normal',
            'complaint_datetime' => now()->subDays(1)->format('Y-m-d H:i:s'),
        ]);

        $service = app(MaintenancePendingReportService::class);

        $this->assertSame([$secondaryJob->id], $service->report(['branch' => 'secondary'])['logs']->pluck('id')->all());
        $this->assertSame([$criticalOverdue->id], $service->report(['urgency' => 'critical'])['logs']->pluck('id')->all());
        $this->assertSame([$recentCompleted->id, $oldCompleted->id], $service->report(['status' => 'completed'])['logs']->pluck('id')->all());
        $this->assertSame([$criticalOverdue->id], $service->report(['location_id' => $ap1->id])['logs']->pluck('id')->all());
        $this->assertSame([$criticalOverdue->id], $service->report(['vendor' => $vendor])['logs']->pluck('id')->all());
        $this->assertSame([$criticalOverdue->id], $service->report(['overdue_only' => 1])['logs']->pluck('id')->all());

        $dateFiltered = $service->report([
            'from' => now()->subDays(4)->toDateString(),
            'to' => now()->subDays(4)->toDateString(),
        ])['logs']->pluck('id')->all();
        $this->assertSame([], $dateFiltered);

        $includeCompleted = $service->report(['include_completed_days' => 7])['logs']->pluck('id')->all();
        $this->assertContains($criticalOverdue->id, $includeCompleted);
        $this->assertContains($secondaryJob->id, $includeCompleted);
        $this->assertContains($recentCompleted->id, $includeCompleted);
        $this->assertNotContains($oldCompleted->id, $includeCompleted);
    }

    #[Test]
    public function report_summary_tracks_awaiting_counts_and_cost_totals_by_urgency(): void
    {
        $location = $this->location();

        $this->makeJob($location, [
            'urgency' => 'critical',
            'estimated_cost' => 1000,
            'approved_cost' => 1500,
        ]);
        $this->makeJob($location, [
            'urgency' => 'urgent',
            'expected_completion_date' => now()->addDays(2)->toDateString(),
            'estimated_cost' => 2000,
            'quoted_cost' => 3000,
            'status' => 'awaiting_quotation',
        ]);
        $this->makeJob($location, [
            'urgency' => 'normal',
            'estimated_cost' => 500,
            'status' => 'awaiting_approval',
        ]);

        $report = app(MaintenancePendingReportService::class)->report([]);
        $summary = $report['summary'];

        $this->assertSame(3, $summary['total_pending']);
        $this->assertSame(1, $summary['awaiting_quotation_count']);
        $this->assertSame(1, $summary['awaiting_approval_count']);
        $this->assertSame(2, $summary['awaiting_total_count']);
        $this->assertSame(1500.0, (float) $summary['cost_by_urgency']['critical']);
        $this->assertSame(3000.0, (float) $summary['cost_by_urgency']['urgent']);
        $this->assertSame(500.0, (float) $summary['cost_by_urgency']['normal']);
        $this->assertSame(5000.0, (float) $summary['total_cost_implication']);
        $this->assertSame(500.0, (float) $summary['estimated_cost_by_urgency']['normal']);
    }

    #[Test]
    public function pending_report_page_pdf_excel_include_metadata_and_formatted_excel_features(): void
    {
        $location = $this->location('AP1');
        $log = $this->makeJob($location, [
            'nature_of_complaint' => 'Mould treatment',
            'urgency' => 'urgent',
            'expected_completion_date' => now()->subDay()->toDateString(),
            'estimated_cost' => 125000,
            'vendor' => 'Clean Pro',
        ]);

        $this->actingAs($this->admin)->get(route('maintenance.pending-jobs', ['branch' => 'primary']))
            ->assertOk()
            ->assertSee('Brickspoint Hotel')
            ->assertSee('Asokoro')
            ->assertSee('Mould treatment')
            ->assertSee('Clean Pro')
            ->assertSee('Cost implication (₦)')
            ->assertSee('Overdue 1 days');

        $pdf = $this->actingAs($this->admin)->get(route('maintenance.pending-jobs.pdf', ['branch' => 'primary']));
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', $pdf->headers->get('content-type'));
        $this->assertStringContainsString('pending-jobs-report-', $pdf->headers->get('content-disposition'));

        $excel = $this->actingAs($this->admin)->get(route('maintenance.pending-jobs.excel', ['branch' => 'primary']));
        $excel->assertOk();
        $this->assertStringContainsString('spreadsheetml.sheet', $excel->headers->get('content-type'));

        $report = app(MaintenancePendingReportService::class)->report(['branch' => 'primary']);
        $bytes = \Maatwebsite\Excel\Facades\Excel::raw(new PendingJobsExport($report, $report['meta']), Excel::XLSX);
        $tmp = tempnam(sys_get_temp_dir(), 'pending-xlsx-');
        file_put_contents($tmp, $bytes);
        $spreadsheet = IOFactory::load($tmp);
        $sheet = $spreadsheet->getActiveSheet();

        $this->assertSame('Pending Jobs', $sheet->getTitle());
        $this->assertSame('A9', $sheet->getFreezePane());
        $this->assertSame('A8:J9', $sheet->getAutoFilter()->getRange());
        $this->assertSame('S/N', $sheet->getCell('A8')->getValue());
        $this->assertSame('Pending maintenance job', $sheet->getCell('B8')->getValue());
        $this->assertSame('Cost implication (₦)', $sheet->getCell('G8')->getValue());
        $this->assertSame('Mould treatment', $sheet->getCell('B9')->getValue());
        $this->assertEquals(125000, $sheet->getCell('G9')->getValue());
        $this->assertSame('"₦"#,##0.00', $sheet->getStyle('G9')->getNumberFormat()->getFormatCode());
        $this->assertStringContainsString('Brickspoint Hotel', (string) $sheet->getCell('A1')->getValue());
        $this->assertStringContainsString('Asokoro', (string) $sheet->getCell('A3')->getValue());
    }

    #[Test]
    public function share_action_emails_pdf_and_excel_to_configured_recipients_and_records_send(): void
    {
        $this->setting('maintenance_report_recipients', 'ops@example.com, manager@example.com');
        $this->makeJob($this->location(), ['nature_of_complaint' => 'Shared job', 'urgency' => 'normal']);

        $this->actingAs($this->admin)
            ->post(route('maintenance.pending-jobs.share'), ['branch' => 'primary'])
            ->assertRedirect()
            ->assertSessionHas('success');

        Mail::assertSent(PendingJobsReportMail::class, function (PendingJobsReportMail $mail) {
            return $mail->hasTo('ops@example.com')
                && $mail->hasTo('manager@example.com')
                && count($mail->attachments()) === 2;
        });

        $send = MaintenanceReportSend::firstOrFail();
        $this->assertSame('manual', $send->trigger);
        $this->assertSame('sent', $send->status);
        $this->assertSame($this->admin->id, $send->generated_by);
        $this->assertNotNull($send->sent_at);
        $this->assertSame('primary', $send->filters['branch']);
        Storage::disk('local')->assertExists($send->pdf_path);
        Storage::disk('local')->assertExists($send->xlsx_path);

        $noShare = User::factory()->create(['type' => 'staff', 'status' => 'active']);
        $noShare->givePermissionTo('maintenance.reports.view');
        $this->actingAs($noShare)->post(route('maintenance.pending-jobs.share'), [])->assertForbidden();
    }

    #[Test]
    public function scheduled_report_command_is_registered_and_runs_once_when_due(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) $event->command, 'maintenance:share-pending-jobs'));
        $this->assertNotNull($event);
        $this->assertSame('* * * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);

        $this->setting('maintenance_report_recipients', 'ops@example.com');
        $this->setting('maintenance_report_schedule_enabled', '0');
        $this->artisan('maintenance:share-pending-jobs --scheduled')->assertExitCode(0);
        Mail::assertNothingSent();

        $now = now()->timezone('Africa/Lagos');
        $this->setting('maintenance_report_schedule_enabled', '1');
        $this->setting('maintenance_report_schedule_day', strtolower($now->format('l')));
        $this->setting('maintenance_report_schedule_time', $now->format('H:i'));

        $this->artisan('maintenance:share-pending-jobs --scheduled')->assertExitCode(0);
        Mail::assertSentTimes(PendingJobsReportMail::class, 1);
        $this->assertDatabaseHas('maintenance_report_sends', ['trigger' => 'scheduled', 'status' => 'sent']);

        $this->artisan('maintenance:share-pending-jobs --scheduled')->assertExitCode(0);
        Mail::assertSentTimes(PendingJobsReportMail::class, 1);
        $this->assertSame(1, MaintenanceReportSend::where('trigger', 'scheduled')->count());
    }

    #[Test]
    public function report_requires_view_permission(): void
    {
        $user = User::factory()->create(['type' => 'staff', 'status' => 'active']);
        $this->actingAs($user)->get(route('maintenance.pending-jobs'))->assertForbidden();
    }
}
