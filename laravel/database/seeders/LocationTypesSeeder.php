<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\LocationType;

class LocationTypesSeeder extends Seeder
{
    public function run()
    {
        $types = [
            [
                'name' => 'Warehouse',
                'slug' => 'warehouse',
                'icon' => '🏠',
                'color' => '#3B82F6',
                'description' => 'Main storage warehouse',
                'is_active' => true,
            ],
            [
                'name' => 'Garage',
                'slug' => 'garage',
                'icon' => '🔧',
                'color' => '#F59E0B',
                'description' => 'Workshop or garage location',
                'is_active' => true,
            ],
            [
                'name' => 'Showroom',
                'slug' => 'showroom',
                'icon' => '🏪',
                'color' => '#10B981',
                'description' => 'Store display area',
                'is_active' => true,
            ],
            [
                'name' => 'Storage',
                'slug' => 'storage',
                'icon' => '📦',
                'color' => '#8B5CF6',
                'description' => 'Storage room or area',
                'is_active' => true,
            ],
            [
                'name' => 'Silo',
                'slug' => 'silo',
                'icon' => '🏗️',
                'color' => '#F472B6',
                'description' => 'Feed storage silo',
                'is_active' => true,
            ],
        ];

        foreach ($types as $type) {
            LocationType::updateOrCreate(
                ['slug' => $type['slug']],
                $type
            );
        }

        $this->command->info('✅ ' . count($types) . ' location types seeded!');
    }
}