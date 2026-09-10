<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Feature;

class FeaturesSeeder extends Seeder
{
    public function run()
    {
        $features = [
            [
                'name' => 'Barcode',
                'slug' => 'barcode',
                'icon' => '📱',
                'description' => 'Barcode scanning and management',
                'config' => ['supports_generation' => true, 'supports_printing' => true],
                'is_active' => true,
            ],
            [
                'name' => 'Serial Numbers',
                'slug' => 'serial-numbers',
                'icon' => '🔢',
                'description' => 'Track individual units with serial numbers',
                'config' => ['unique_per_product' => true],
                'is_active' => true,
            ],
            [
                'name' => 'Warranty',
                'slug' => 'warranty',
                'icon' => '🛡️',
                'description' => 'Warranty tracking for products',
                'config' => ['default_period_days' => 365],
                'is_active' => true,
            ],
            [
                'name' => 'Installments',
                'slug' => 'installments',
                'icon' => '💰',
                'description' => 'Installment payment plans',
                'config' => ['max_installments' => 12],
                'is_active' => true,
            ],
            [
                'name' => 'Multi-Price',
                'slug' => 'multi-price',
                'icon' => '💲',
                'description' => 'Multiple pricing tiers (wholesale, dealer, etc.)',
                'config' => ['tiers' => ['wholesale', 'dealer', 'retail']],
                'is_active' => true,
            ],
            [
                'name' => 'Batch Tracking',
                'slug' => 'batch-tracking',
                'icon' => '📋',
                'description' => 'Track products by batch numbers',
                'config' => ['supports_expiry' => true],
                'is_active' => true,
            ],
            [
                'name' => 'Expiry Tracking',
                'slug' => 'expiry-tracking',
                'icon' => '⏰',
                'description' => 'Track product expiry dates',
                'config' => ['warning_days' => 90],
                'is_active' => true,
            ],
            [
                'name' => 'Location Tracking',
                'slug' => 'location-tracking',
                'icon' => '📍',
                'description' => 'Track product locations (warehouse, garage, etc.)',
                'config' => ['multiple_locations' => true],
                'is_active' => true,
            ],
            [
                'name' => 'Variants',
                'slug' => 'variants',
                'icon' => '🎨',
                'description' => 'Product variants (size, color, etc.)',
                'config' => ['attributes' => ['size', 'color', 'style']],
                'is_active' => true,
            ],
            [
                'name' => 'Weight-Based',
                'slug' => 'weight-based',
                'icon' => '⚖️',
                'description' => 'Weight-based products with decimal quantities',
                'config' => ['decimal_precision' => 3],
                'is_active' => true,
            ],
            [
                'name' => 'Delivery',
                'slug' => 'delivery',
                'icon' => '🚚',
                'description' => 'Delivery management for orders',
                'config' => ['tracking' => true],
                'is_active' => true,
            ],
        ];

        foreach ($features as $feature) {
            Feature::updateOrCreate(
                ['slug' => $feature['slug']],
                $feature
            );
        }

        $this->command->info('✅ ' . count($features) . ' features seeded!');
    }
}