<?php

namespace Modules\Maintenance\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Modules\Maintenance\Mail\CriticalMaintenanceJobMail;
use Modules\Maintenance\Models\MaintenanceLocation;
use Modules\Maintenance\Models\MaintenanceLog;
use Modules\Maintenance\Models\MaintenanceLogEvent;
use Modules\Maintenance\Notifications\CriticalMaintenanceJobNotification;
use Modules\Maintenance\Services\MaintenanceJobService;
use Modules\Website\Models\RoomType;
use Modules\Website\Models\RoomUnit;
use Modules\Website\Models\Settings;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MaintenanceUrgencyWorkflowTest extends TestCase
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
            'access_maintenance_dashboard', 'maintenance.read', 'maintenance.create', 'maintenance.update', 'maintenance.delete',
            'maintenance.jobs.create', 'maintenance.jobs.update', 'maintenance.urgency.set',
            'maintenance.reports.view', 'maintenance.reports.share',
        ] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $this->admin = User::factory()->create(['type' => 'staff', 'status' => 'active']);
        $this->admin->givePermissionTo([
            'access_maintenance_dashboard', 'maintenance.read', 'maintenance.create', 'maintenance.update', 'maintenance.delete',
            'maintenance.jobs.create', 'maintenance.jobs.update', 'maintenance.urgency.set',
            'maintenance.reports.view', 'maintenance.reports.share',
        ]);
    }

    private function setting(string $key, string $value): void
    {
        Settings::updateOrCreate(['key' => $key, 'domain' => null], ['value' => $value, 'type' => 'string']);
        flush_site_settings();
    }

    private function location(string $name = 'AP1'): MaintenanceLocation
    {
        return MaintenanceLocation::firstOrCreate(
            ['branch' => 'primary', 'name' => $name],
            ['code' => strtolower($name), 'type' => 'unit', 'is_active' => true, 'sort_order' => 1]
        );
    }

    private function jobData(array $overrides = []): array
    {
        $location = $overrides['location_ids'] ?? [$this->location()->id];

        return array_merge([
            'branch' => 'primary',
            'department' => 'Maintenance',
            'location_ids' => $location,
            'urgency' => 'normal',
            'assigned_to' => null,
            'expected_completion_date' => null,
            'complaint_datetime' => now()->subDay()->format('Y-m-d H:i:s'),
            'nature_of_complaint' => 'Leaking tap in common area',
            'lodged_by' => 'Tester',
            'received_by' => 'Desk',
            'status' => 'new',
            'affects_room_availability' => false,
        ], $overrides);
    }

    #[Test]
    public function critical_job_requires_assignee_and_notifies_configured_recipients(): void
    {
        $this->setting('maintenance_head_email', 'head@example.com');
        $this->setting('maintenance_gm_email', 'gm@example.com');

        $head = User::factory()->create(['email' => 'head@example.com', 'type' => 'staff', 'status' => 'active']);
        $gm = User::factory()->create(['email' => 'gm@example.com', 'type' => 'staff', 'status' => 'active']);
        $assignee = User::factory()->create(['type' => 'staff', 'status' => 'active']);
        $location = $this->location();

        $payload = [
            'branch' => 'primary',
            'department' => 'Maintenance',
            'location_ids' => [$location->id],
            'urgency' => 'critical',
            'assigned_to' => '',
            'expected_completion_date' => '',
            'complaint_datetime' => now()->format('Y-m-d H:i'),
            'nature_of_complaint' => 'Flooded bathroom',
            'lodged_by' => 'Reception',
            'status' => 'new',
        ];

        $this->actingAs($this->admin)->post(route('maintenance.store'), $payload)
            ->assertSessionHasErrors('assigned_to');

        $this->assertSame(0, MaintenanceLog::count());

        $payload['assigned_to'] = $assignee->id;
        $response = $this->actingAs($this->admin)->post(route('maintenance.store'), $payload);
        $log = MaintenanceLog::firstOrFail();
        $response->assertRedirect(route('maintenance.show', $log->id));

        $this->assertSame(MaintenanceLog::URGENCY_CRITICAL, $log->urgency);
        $this->assertSame($assignee->id, $log->assigned_to);

        Mail::assertSent(CriticalMaintenanceJobMail::class, function (CriticalMaintenanceJobMail $mail) {
            return $mail->hasTo('head@example.com') && $mail->hasTo('gm@example.com');
        });

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $head->id,
            'notifiable_type' => User::class,
            'type' => CriticalMaintenanceJobNotification::class,
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $gm->id,
            'notifiable_type' => User::class,
            'type' => CriticalMaintenanceJobNotification::class,
        ]);
    }

    #[Test]
    public function urgent_job_requires_expected_completion_date_on_save_and_status_move(): void
    {
        $location = $this->location();
        $base = $this->jobData(['urgency' => 'urgent', 'expected_completion_date' => null, 'location_ids' => [$location->id]]);

        try {
            app(MaintenanceJobService::class)->create($base, $this->admin);
            $this->fail('Urgent job without a date should fail.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('expected_completion_date', $e->errors());
        }

        $log = app(MaintenanceJobService::class)->create(
            $this->jobData(['urgency' => 'urgent', 'expected_completion_date' => now()->addDays(3)->toDateString()]),
            $this->admin
        );

        // Simulate a legacy/imported invalid urgent row to verify status moves are blocked too.
        MaintenanceLog::whereKey($log->id)->update(['expected_completion_date' => null]);
        $log->refresh();

        $this->actingAs($this->admin)
            ->patch(route('maintenance.toggle-status', $log->id), ['status' => 'in_progress'])
            ->assertSessionHasErrors('expected_completion_date');

        $this->assertSame('new', $log->fresh()->status);
    }

    #[Test]
    public function changing_urgency_logs_actor_from_to_reason_and_requires_permission(): void
    {
        $location = $this->location();
        $assignee = User::factory()->create(['type' => 'staff', 'status' => 'active']);
        $log = app(MaintenanceJobService::class)->create($this->jobData(['location_ids' => [$location->id]]), $this->admin);

        $updatePayload = [
            'branch' => 'primary',
            'department' => 'Maintenance',
            'location_ids' => [$location->id],
            'urgency' => 'critical',
            'assigned_to' => $assignee->id,
            'expected_completion_date' => '',
            'complaint_datetime' => now()->format('Y-m-d H:i'),
            'nature_of_complaint' => $log->nature_of_complaint,
            'lodged_by' => 'Tester',
            'status' => 'new',
            'urgency_reason' => '',
        ];

        $this->actingAs($this->admin)->put(route('maintenance.update', $log), $updatePayload)
            ->assertSessionHasErrors('urgency_reason');

        $updatePayload['urgency_reason'] = 'Water leak escalating';
        $this->actingAs($this->admin)->put(route('maintenance.update', $log), $updatePayload)
            ->assertRedirect(route('maintenance.show', $log->id));

        $this->assertSame('critical', $log->fresh()->urgency);
        $event = MaintenanceLogEvent::where('maintenance_log_id', $log->id)->where('type', 'urgency_changed')->latest('id')->firstOrFail();
        $this->assertSame('normal', $event->from_value);
        $this->assertSame('critical', $event->to_value);
        $this->assertSame('Water leak escalating', $event->reason);
        $this->assertSame($this->admin->id, $event->user_id);

        $editor = User::factory()->create(['type' => 'staff', 'status' => 'active']);
        $editor->givePermissionTo(['access_maintenance_dashboard', 'maintenance.jobs.update']);

        $second = app(MaintenanceJobService::class)->create($this->jobData(['location_ids' => [$location->id]]), $this->admin);
        $payload = $updatePayload;
        $payload['urgency'] = 'urgent';
        $payload['expected_completion_date'] = now()->addDays(2)->toDateString();
        $payload['nature_of_complaint'] = $second->nature_of_complaint;
        $payload['assigned_to'] = null;

        $this->actingAs($editor)->put(route('maintenance.update', $second), $payload)->assertForbidden();
    }

    #[Test]
    public function normal_job_without_date_is_listed_to_prioritise_and_adding_date_logs_prioritised(): void
    {
        $location = $this->location();
        $log = app(MaintenanceJobService::class)->create($this->jobData([
            'urgency' => 'normal',
            'expected_completion_date' => null,
            'nature_of_complaint' => 'Repaint corridor',
            'location_ids' => [$location->id],
        ]), $this->admin);

        $this->actingAs($this->admin)->get(route('maintenance.pending-jobs'))
            ->assertOk()
            ->assertSee('To prioritise')
            ->assertSee('Repaint corridor');

        $log = app(MaintenanceJobService::class)->update($log, [
            'expected_completion_date' => now()->addDays(5)->toDateString(),
            'prioritisation_reason' => 'Prioritised for weekend',
        ], $this->admin);

        $event = MaintenanceLogEvent::where('maintenance_log_id', $log->id)->where('type', 'prioritised')->firstOrFail();
        $this->assertNull($event->from_value);
        $this->assertSame(now()->addDays(5)->toDateString(), $event->to_value);
        $this->assertSame($this->admin->id, $event->user_id);
        $this->assertNotNull($log->prioritised_at);
    }

    #[Test]
    public function status_transitions_track_awaiting_quotation_and_approval_dates(): void
    {
        $location = $this->location();
        $log = app(MaintenanceJobService::class)->create($this->jobData(['location_ids' => [$location->id]]), $this->admin);

        $this->actingAs($this->admin)->patch(route('maintenance.toggle-status', $log->id), ['status' => 'awaiting_quotation'])->assertRedirect();
        $log->refresh();
        $this->assertNotNull($log->awaiting_quotation_since);
        $this->assertNull($log->awaiting_approval_since);

        $this->actingAs($this->admin)->patch(route('maintenance.toggle-status', $log->id), ['status' => 'awaiting_approval'])->assertRedirect();
        $log->refresh();
        $this->assertNull($log->awaiting_quotation_since);
        $this->assertNotNull($log->awaiting_approval_since);

        $this->actingAs($this->admin)->patch(route('maintenance.toggle-status', $log->id), ['status' => 'approved'])->assertRedirect();
        $log->refresh();
        $this->assertNull($log->awaiting_approval_since);
        $this->assertSame('approved', $log->status);
        $this->assertSame(3, MaintenanceLogEvent::where('maintenance_log_id', $log->id)->where('type', 'status_changed')->count());
    }

    #[Test]
    public function multi_location_job_tracks_completed_and_remaining_locations(): void
    {
        $names = ['AP1', 'AP2', 'AP3', 'AP4', 'AP5', 'AP6', 'AP7', 'AP8', 'AP9', 'AP10', 'T1'];
        $locations = collect($names)->map(fn ($name) => $this->location($name));
        $locationIds = $locations->pluck('id')->all();

        $statuses = [];
        $completed = ['AP1', 'AP2', 'AP10'];
        foreach ($locations as $location) {
            $statuses[$location->id] = in_array($location->name, $completed, true) ? 'completed' : 'in_progress';
        }

        $log = app(MaintenanceJobService::class)->create($this->jobData([
            'location_ids' => $locationIds,
            'location_statuses' => $statuses,
            'urgency' => 'urgent',
            'expected_completion_date' => now()->addWeek()->toDateString(),
            'nature_of_complaint' => 'Mould treatment',
        ]), $this->admin);

        $log->load('jobLocations.location');
        $this->assertCount(11, $log->jobLocations);
        $this->assertSame(3, $log->completedLocationsCount());
        $this->assertSame('3 of 11 locations done', $log->multiLocationProgressLabel());
        $this->assertCount(8, $log->remainingLocations());
    }

    #[Test]
    public function overdue_days_and_cost_implication_priority_are_correct(): void
    {
        $location = $this->location();
        $log = app(MaintenanceJobService::class)->create($this->jobData([
            'location_ids' => [$location->id],
            'urgency' => 'urgent',
            'expected_completion_date' => now()->subDays(3)->toDateString(),
            'estimated_cost' => 1000,
            'quoted_cost' => 2500,
            'approved_cost' => 2000,
        ]), $this->admin);

        $this->assertTrue($log->isOverdue());
        $this->assertSame(3, $log->daysOverdue());

        $cost = $log->costImplication();
        $this->assertSame(2000.0, $cost['amount']);
        $this->assertSame('Approved cost', $cost['label']);

        MaintenanceLog::whereKey($log->id)->update(['approved_cost' => null]);
        $cost = $log->fresh()->costImplication();
        $this->assertSame(2500.0, $cost['amount']);
        $this->assertSame('Quoted cost', $cost['label']);

        MaintenanceLog::whereKey($log->id)->update(['quoted_cost' => null]);
        $cost = $log->fresh()->costImplication();
        $this->assertSame(1000.0, $cost['amount']);
        $this->assertSame('Estimated cost', $cost['label']);
    }

    #[Test]
    public function locations_can_be_added_edited_and_notes_and_attachments_are_supported(): void
    {
        $this->actingAs($this->admin)->post(route('maintenance.locations.store'), [
            'branch' => 'primary',
            'name' => 'AP21',
            'code' => 'ap21',
            'type' => 'unit',
            'sort_order' => 5,
            'is_active' => 1,
        ])->assertRedirect();
        $location = MaintenanceLocation::where('name', 'AP21')->firstOrFail();
        $this->assertSame('primary', $location->branch);

        $this->actingAs($this->admin)->put(route('maintenance.locations.update', $location), [
            'branch' => 'primary',
            'name' => 'AP21 Renamed',
            'code' => 'ap21',
            'type' => 'unit',
            'sort_order' => 6,
            'is_active' => 1,
        ])->assertRedirect();
        $this->assertSame('AP21 Renamed', $location->fresh()->name);

        $log = app(MaintenanceJobService::class)->create($this->jobData(['location_ids' => [$location->id]]), $this->admin);
        $this->actingAs($this->admin)->post(route('maintenance.notes.store', $log), ['body' => 'Vendor visited today'])->assertRedirect();
        $this->assertDatabaseHas('maintenance_log_notes', ['maintenance_log_id' => $log->id, 'user_id' => $this->admin->id, 'body' => 'Vendor visited today']);

        $file = UploadedFile::fake()->create('quotation.pdf', 100, 'application/pdf');
        $this->actingAs($this->admin)->post(route('maintenance.attachments.store', $log), ['type' => 'quotation', 'file' => $file])->assertRedirect();
        $attachment = $log->attachments()->firstOrFail();
        $this->assertSame('quotation', $attachment->type);
        $path = $attachment->path;
        Storage::disk('local')->assertExists($path);

        $log->delete();
        $this->assertDatabaseMissing('maintenance_log_notes', ['maintenance_log_id' => $log->id]);
        $this->assertDatabaseMissing('maintenance_log_attachments', ['maintenance_log_id' => $log->id]);
        $this->assertDatabaseMissing('maintenance_log_locations', ['maintenance_log_id' => $log->id]);
        Storage::disk('local')->assertMissing($path);
    }

    #[Test]
    public function urgency_definitions_use_editable_settings_with_defaults(): void
    {
        $this->assertSame('Must be dealt with immediately.', MaintenanceLog::urgencyDefinitions()['critical']);

        $this->setting('maintenance_urgency_critical_definition', 'Do it now custom');
        $this->assertSame('Do it now custom', MaintenanceLog::urgencyDefinitions()['critical']);
    }

    #[Test]
    public function dashboard_shows_pending_urgency_tiles_and_critical_room_issue_warns_frontdesk(): void
    {
        $location = $this->location();
        app(MaintenanceJobService::class)->create($this->jobData([
            'location_ids' => [$location->id],
            'urgency' => 'critical',
            'assigned_to' => $this->admin->id,
            'expected_completion_date' => now()->subDay()->toDateString(),
            'nature_of_complaint' => 'Critical room AC failure',
        ]), $this->admin);
        app(MaintenanceJobService::class)->create($this->jobData([
            'location_ids' => [$location->id],
            'urgency' => 'urgent',
            'assigned_to' => $this->admin->id,
            'expected_completion_date' => now()->addDays(2)->toDateString(),
            'nature_of_complaint' => 'Urgent wiring',
        ]), $this->admin);
        app(MaintenanceJobService::class)->create($this->jobData([
            'location_ids' => [$location->id],
            'urgency' => 'normal',
            'nature_of_complaint' => 'Normal painting',
        ]), $this->admin);

        $this->actingAs($this->admin)->get(route('maintenance.dashboard'))
            ->assertOk()
            ->assertViewHas('pendingCritical', 1)
            ->assertViewHas('pendingUrgent', 1)
            ->assertViewHas('pendingNormal', 1)
            ->assertViewHas('pendingOverdue', 1)
            ->assertSee('Critical pending')
            ->assertSee('Overdue pending');

        Permission::firstOrCreate(['name' => 'access_frontdesk_dashboard', 'guard_name' => 'web']);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $frontdesk = User::factory()->create(['type' => 'staff', 'status' => 'active']);
        $frontdesk->givePermissionTo('access_frontdesk_dashboard');

        $roomType = RoomType::create([
            'name' => 'Standard Room',
            'slug' => 'standard-room-'.uniqid(),
            'price' => 50000,
            'capacity' => 2,
            'is_active' => true,
        ]);
        $room = RoomUnit::create([
            'room_type_id' => $roomType->id,
            'room_number' => 'R-101-'.uniqid(),
            'floor' => '1st Floor',
            'status' => 'available',
            'housekeeping_status' => 'clean',
        ]);
        $criticalRoom = app(MaintenanceJobService::class)->create($this->jobData([
            'location_ids' => [$location->id],
            'urgency' => 'critical',
            'assigned_to' => $this->admin->id,
            'affects_room_availability' => true,
            'room_unit_id' => $room->id,
            'nature_of_complaint' => 'Bathroom leak into room',
        ]), $this->admin);

        $this->assertTrue($criticalRoom->fresh()->isCriticalRoomIssue());

        $this->actingAs($frontdesk)->get(route('frontdesk.housekeeping.index'))
            ->assertOk()
            ->assertSee('Critical maintenance room warnings')
            ->assertSee($room->room_number)
            ->assertSee('Mark out of order')
            ->assertSee('Reservations are not changed automatically');

        $this->assertSame('available', $room->fresh()->status);
        $this->assertSame('clean', $room->fresh()->housekeeping_status);
    }
}
