<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Maintenance\Database\Seeders\MaintenanceLocationSeeder as ModuleMaintenanceLocationSeeder;

class MaintenanceLocationSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ModuleMaintenanceLocationSeeder::class);
    }
}
