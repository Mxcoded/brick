<?php

namespace Modules\Frontdeskcrm\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Modules\Frontdeskcrm\Models\Guest;
use Modules\Frontdeskcrm\Models\IdentityDocument;
use Modules\Frontdeskcrm\Models\Registration;
use Modules\Website\Models\RoomType;
use Modules\Website\Models\Settings;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class IdentityDocumentRetentionTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        Settings::updateOrCreate(
            ['key' => 'id_retention_days', 'domain' => null],
            ['value' => '90', 'type' => 'string']
        );
        flush_site_settings();
    }

    private function document(int $daysAgo): IdentityDocument
    {
        $roomType = RoomType::create([
            'name' => 'Retention Room '.uniqid(),
            'slug' => 'retention-room-'.uniqid(),
            'price' => 20000,
            'capacity' => 2,
            'is_active' => true,
        ]);
        $guest = Guest::create([
            'full_name' => 'Retention Guest',
            'contact_number' => '080'.rand(10000000, 99999999),
            'email' => 'retention'.uniqid().'@example.com',
            'nationality' => 'Nigerian',
            'gender' => 'male',
        ]);
        $registration = Registration::create([
            'guest_id' => $guest->id,
            'full_name' => $guest->full_name,
            'contact_number' => $guest->contact_number,
            'email' => $guest->email,
            'room_type_id' => $roomType->id,
            'room_rate' => 20000,
            'check_in' => now()->subDays($daysAgo + 2),
            'check_out' => now()->subDays($daysAgo),
            'actual_checkout_at' => now()->subDays($daysAgo),
            'stay_status' => 'checked_out',
            'no_of_nights' => 2,
            'total_amount' => 40000,
        ]);

        $path = 'guest-ids/'.$registration->id.'/scan.pdf';
        Storage::disk('local')->put($path, 'fake-pdf-content');

        return IdentityDocument::create([
            'registration_id' => $registration->id,
            'guest_id' => $guest->id,
            'disk' => 'local',
            'path' => $path,
            'original_name' => 'scan.pdf',
            'mime_type' => 'application/pdf',
            'size' => 16,
            'uploaded_at' => now()->subDays($daysAgo + 2),
        ]);
    }

    #[Test]
    public function dry_run_reports_without_deleting_anything(): void
    {
        $document = $this->document(120);

        $this->artisan('identity:purge-documents', ['--dry-run' => true])
            ->expectsOutputToContain('Would delete')
            ->assertSuccessful();

        Storage::disk('local')->assertExists($document->path);
        $this->assertNull($document->fresh()->deleted_at);
    }

    #[Test]
    public function documents_after_the_retention_period_are_deleted(): void
    {
        $old = $this->document(120);
        $recent = $this->document(10);

        $this->artisan('identity:purge-documents')->assertSuccessful();

        Storage::disk('local')->assertMissing($old->path);
        Storage::disk('local')->assertExists($recent->path);

        $this->assertNotNull($old->fresh()->deleted_at);
        $this->assertNull($recent->fresh()->deleted_at);
    }
}
