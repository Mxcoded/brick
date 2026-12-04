<?php

namespace Modules\Banquet\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Modules\Banquet\Models\BanquetEnquiry;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RebuildEnquiriesFromAuditsTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function command_is_dry_run_by_default_and_can_recover_a_missing_enquiry(): void
    {
        DB::table('audits')->insert([
            'event' => 'created',
            'auditable_type' => BanquetEnquiry::class,
            'auditable_id' => 999999,
            'old_values' => json_encode([]),
            'new_values' => json_encode([
                'name' => 'Audit Recovery Guest',
                'email' => 'audit-recovery@example.com',
                'phone' => '08012345678',
                'event_type' => 'Meeting',
                'event_date' => now()->addDays(7)->format('Y-m-d'),
                'event_end_date' => now()->addDays(8)->format('Y-m-d'),
                'guest_count' => 12,
                'catering_option' => 'Full Catering',
                'status' => 'Pending',
            ]),
            'url' => 'http://localhost/meeting-enquiry',
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->artisan('banquet:rebuild-enquiries-from-audits')
            ->expectsOutputToContain('Dry run only')
            ->assertSuccessful();

        $this->assertDatabaseMissing('banquet_enquiries', [
            'email' => 'audit-recovery@example.com',
        ]);

        $this->artisan('banquet:rebuild-enquiries-from-audits', ['--apply' => true])
            ->assertSuccessful();

        $this->assertDatabaseHas('banquet_enquiries', [
            'email' => 'audit-recovery@example.com',
            'name' => 'Audit Recovery Guest',
        ]);
    }
}
