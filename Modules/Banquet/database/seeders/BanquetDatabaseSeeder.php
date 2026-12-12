<?php

namespace Modules\Banquet\Database\Seeders;

use Illuminate\Database\Seeder;

class BanquetDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call([
            BanquetDepartmentSeeder::class,
            BanquetVenueSeeder::class,
            BanquetSetupStyleSeeder::class,
            EventLeadPageSeeder::class,
            BanquetEventSeeder::class,
        ]);
    }
}
