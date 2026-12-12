<?php

namespace Modules\Banquet\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Modules\Banquet\Database\Seeders\BanquetDepartmentSeeder;
use Modules\Banquet\Jobs\SendBanquetBeoEmail;
use Modules\Banquet\Models\BanquetBeoRevision;
use Modules\Banquet\Models\BanquetDepartment;
use Modules\Banquet\Models\BanquetOrder;
use Modules\Banquet\Models\BanquetOrderDay;
use Modules\Banquet\Models\BanquetOrderMenuItem;
use Modules\Banquet\Models\BanquetSetupStyle;
use Modules\Banquet\Models\BanquetVenue;
use Modules\Banquet\Models\Customer;
use Modules\Banquet\Services\BanquetBeoData;
use Modules\Banquet\Services\BanquetBeoService;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;
use ZipArchive;

class BanquetBeoTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Queue::fake();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::firstOrCreate(['name' => 'access_banquet_dashboard', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'banquet.update', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'banquet.beo.generate', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'banquet.beo.share', 'guard_name' => 'web']);

        (new BanquetDepartmentSeeder)->run();
    }

    private function order(): BanquetOrder
    {
        $customer = Customer::create([
            'name' => 'BEO Guest',
            'email' => 'beo'.uniqid().'@example.com',
            'phone' => '080'.rand(10000000, 99999999),
            'organization' => 'BEO Company',
        ]);

        $venue = BanquetVenue::firstOrCreate(['name' => 'BEO Hall'], ['capacity' => 200, 'is_active' => true]);
        $style = BanquetSetupStyle::firstOrCreate(['name' => 'Theater']);

        $order = BanquetOrder::create([
            'order_id' => 'BEO-'.uniqid(),
            'preparation_date' => now()->toDateString(),
            'customer_id' => $customer->id,
            'contact_person_name' => 'BEO Guest',
            'contact_person_phone' => '08012345678',
            'contact_person_email' => $customer->email,
            'status' => 'Confirmed',
            'hall_rental_fees' => 100000,
            'total_revenue' => 100000,
        ]);

        $day = BanquetOrderDay::create([
            'banquet_order_id' => $order->id,
            'event_date' => now()->addDays(5)->toDateString(),
            'event_description' => 'Corporate celebration',
            'guest_count' => 80,
            'event_status' => 'Confirmed',
            'event_type' => 'Conference',
            'banquet_venue_id' => $venue->id,
            'banquet_setup_style_id' => $style->id,
            'room' => $venue->name,
            'setup_style' => $style->name,
            'start_time' => '09:00',
            'end_time' => '17:00',
            'duration_minutes' => 480,
        ]);

        BanquetOrderMenuItem::create([
            'banquet_order_day_id' => $day->id,
            'meal_type' => 'Lunch',
            'menu_items' => ['Jollof Rice', 'Grilled Chicken'],
            'quantity' => 80,
            'unit_price' => 5000,
            'total_price' => 400000,
            'dietary_restrictions' => [],
            'vat_applicable' => true,
        ]);

        return $order->fresh();
    }

    private function admin(): User
    {
        $user = User::factory()->create(['type' => 'staff', 'status' => 'active']);
        $user->givePermissionTo(['access_banquet_dashboard', 'banquet.update', 'banquet.beo.generate', 'banquet.beo.share']);

        return $user;
    }

    #[Test]
    public function beo_data_contains_template_sections_and_renders_menu_arrays(): void
    {
        $document = app(BanquetBeoData::class)->build($this->order());

        $this->assertSame('BANQUET EVENT ORDER', $document['title']);
        $this->assertSame('6-BP-SM03', $document['form_code']);
        $this->assertSame('BEO Company', $document['top']['company']);
        $this->assertNotEmpty($document['agenda']);
        $this->assertArrayHasKey('finance', $document['departments']);
        $this->assertArrayHasKey('kitchen', $document['departments']);
        $this->assertStringContainsString('Jollof Rice', implode(' ', $document['departments']['kitchen']['instructions']));
        $this->assertStringNotContainsString('["', implode(' ', $document['departments']['kitchen']['instructions']));
    }

    #[Test]
    public function generating_a_beo_creates_pdf_and_word_files_and_a_revision(): void
    {
        $order = $this->order();
        $revision = app(BanquetBeoService::class)->generate($order, [], $this->admin());

        $this->assertSame(1, $revision->revision_no);
        $this->assertSame('current', $revision->status);
        Storage::disk('local')->assertExists($revision->pdf_path);
        Storage::disk('local')->assertExists($revision->docx_path);
        $this->assertStringStartsWith('%PDF', Storage::disk('local')->get($revision->pdf_path));

        $zip = new ZipArchive;
        $this->assertTrue($zip->open(Storage::disk('local')->path($revision->docx_path)) === true);
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        $this->assertStringContainsString('BANQUET EVENT ORDER', $xml);
        $this->assertStringContainsString('Jollof Rice', $xml);
        $this->assertStringContainsString('REQUEST & NOTE TO DEPARTMENTS', $xml);
    }

    #[Test]
    public function regenerating_unchanged_content_reuses_the_revision(): void
    {
        $order = $this->order();
        $service = app(BanquetBeoService::class);

        $first = $service->generate($order, [], $this->admin());
        $second = $service->generate($order->fresh(), [], $this->admin());

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, BanquetBeoRevision::where('banquet_order_id', $order->id)->count());
    }

    #[Test]
    public function changing_the_agenda_increments_the_revision_and_supersedes_the_previous(): void
    {
        $order = $this->order();
        $service = app(BanquetBeoService::class);

        $first = $service->generate($order, [], $this->admin());
        $second = $service->generate($order->fresh(), ['agenda' => 'Day one: welcome and lunch'], $this->admin());

        $this->assertSame(2, $second->revision_no);
        $this->assertSame('superseded', $first->fresh()->status);
        $this->assertSame('current', $second->status);
        $this->assertStringContainsString('agenda', $second->change_summary);
    }

    #[Test]
    public function sharing_queues_department_emails_and_records_shares(): void
    {
        $order = $this->order();
        $revision = app(BanquetBeoService::class)->generate($order, [], $this->admin());
        $department = BanquetDepartment::where('code', 'finance')->firstOrFail();
        $department->update(['email' => 'finance@example.com']);

        $shares = app(BanquetBeoService::class)->share($revision, ['finance'], $this->admin());

        $this->assertCount(1, $shares);
        $this->assertSame('finance@example.com', $shares[0]->email);
        Queue::assertPushed(SendBanquetBeoEmail::class);
        $this->assertDatabaseHas('banquet_beo_shares', [
            'banquet_beo_revision_id' => $revision->id,
            'department_code' => 'finance',
        ]);
    }

    #[Test]
    public function department_acknowledgement_records_name_and_time(): void
    {
        $order = $this->order();
        $revision = app(BanquetBeoService::class)->generate($order, [], $this->admin());
        $department = BanquetDepartment::where('code', 'finance')->firstOrFail();
        $department->update(['email' => 'finance@example.com']);
        $share = app(BanquetBeoService::class)->share($revision, ['finance'], $this->admin())[0];

        $this->get(route('banquet.beo.acknowledge.show', $share->acknowledgement_token))
            ->assertOk()
            ->assertSee('Acknowledge receipt');

        $this->post(route('banquet.beo.acknowledge', $share->acknowledgement_token), ['name' => 'Finance Manager'])
            ->assertRedirect();

        $this->assertSame('Finance Manager', $share->fresh()->acknowledged_name);
        $this->assertNotNull($share->fresh()->acknowledged_at);
    }

    #[Test]
    public function manager_can_open_the_beo_form_and_share_view(): void
    {
        $order = $this->order();

        $this->actingAs($this->admin())
            ->get(route('banquet.orders.beo.form', $order->order_id))
            ->assertOk()
            ->assertSee('Banquet Event Order');

        $this->actingAs($this->admin())
            ->get(route('banquet.beo.departments'))
            ->assertOk()
            ->assertSee('BEO Department Contacts');
    }
}
