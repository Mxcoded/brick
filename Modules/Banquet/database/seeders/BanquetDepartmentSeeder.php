<?php

namespace Modules\Banquet\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Banquet\Models\BanquetDepartment;

class BanquetDepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['code' => 'gm', 'name' => 'General Manager', 'sort_order' => 10, 'is_block' => false, 'default_instructions' => []],
            ['code' => 'fnb_operation', 'name' => 'F&B Operation', 'sort_order' => 15, 'is_block' => true, 'default_instructions' => ['Prepare the Mise-En-Place and Mise-En-Sense a day before.']],
            ['code' => 'fnb_outsource', 'name' => 'F&B Outsource', 'sort_order' => 20, 'is_block' => false, 'default_instructions' => ['Prepare the Mise-En-Place and Mise-En-Sense a day before.']],
            ['code' => 'finance', 'name' => 'Finance', 'sort_order' => 30, 'is_block' => true, 'default_instructions' => ['Facilitate the activity and play your role in purchasing.', 'Assist with billing.', 'Create the guest account.']],
            ['code' => 'kitchen', 'name' => 'Kitchen', 'sort_order' => 35, 'is_block' => true, 'default_instructions' => ['Prepare tea break and lunch.']],
            ['code' => 'executive_chef', 'name' => 'Executive Chef', 'sort_order' => 40, 'is_block' => false, 'default_instructions' => ['Prepare the menu as agreed with the client.']],
            ['code' => 'housekeeping', 'name' => 'Housekeeping', 'sort_order' => 50, 'is_block' => true, 'default_instructions' => ['Clean the meeting hall, coffee break area and toilets.', 'Prepare well-pressed linen as required by F&B.']],
            ['code' => 'fb_supervisor', 'name' => 'F&B Supervisor', 'sort_order' => 60, 'is_block' => false, 'default_instructions' => ['Supervise service and the coffee break setup.']],
            ['code' => 'it', 'name' => 'IT', 'sort_order' => 70, 'is_block' => true, 'default_instructions' => ['Prepare and print internet passwords.', 'Check that the LCD projector and sound system are functional.']],
            ['code' => 'engineering', 'name' => 'Engineering and Maintenance', 'sort_order' => 80, 'is_block' => true, 'default_instructions' => ['Make sure all bulbs, plugs, LCD projector, sound system and AC are functional.', 'Prepare the stage.']],
            ['code' => 'front_office', 'name' => 'Front Office', 'sort_order' => 90, 'is_block' => true, 'default_instructions' => ['Assist guests to the meeting room.']],
            ['code' => 'security', 'name' => 'Security', 'sort_order' => 100, 'is_block' => true, 'default_instructions' => ['Arrange your team members.', 'Assign one team member for lunch time.', 'Assist with parking.']],
        ];

        foreach ($departments as $department) {
            BanquetDepartment::updateOrCreate(
                ['code' => $department['code']],
                $department + ['is_active' => true]
            );
        }
    }
}
