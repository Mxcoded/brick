<?php

namespace Modules\Maintenance\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Maintenance\Models\MaintenanceLocation;

class MaintenanceLocationSeeder extends Seeder
{
    public function run(): void
    {
        $common = ['Lobby entrance', 'Generator house', 'Laundry', 'Swimming pool', 'Building exterior'];

        $units = [];
        for ($i = 1; $i <= 19; $i++) {
            $units[] = 'AP'.$i;
        }
        $units[] = 'T1';
        $units[] = 'Penthouse';

        $sort = 10;
        foreach (array_merge($units, $common) as $name) {
            $location = MaintenanceLocation::withTrashed()->firstOrNew([
                'branch' => 'primary',
                'name' => $name,
            ]);
            $location->fill([
                'code' => preg_replace('/\s+/', '_', strtolower($name)),
                'type' => in_array($name, $common, true) ? 'common_area' : 'unit',
                'is_active' => true,
                'sort_order' => $sort,
            ]);
            $location->deleted_at = null;
            $location->save();
            $sort += 10;
        }
    }
}
