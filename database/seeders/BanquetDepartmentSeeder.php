<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Banquet\Database\Seeders\BanquetDepartmentSeeder as ModuleBanquetDepartmentSeeder;

class BanquetDepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ModuleBanquetDepartmentSeeder::class);
    }
}
