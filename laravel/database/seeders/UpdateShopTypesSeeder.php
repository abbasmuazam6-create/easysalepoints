<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ShopType;

class UpdateShopTypesSeeder extends Seeder
{
    public function run()
    {
        // Update Auto Parts shop type
        $autoParts = ShopType::where('slug', 'auto-parts')->first();
        if ($autoParts) {
            $autoParts->update([
                'icon' => '🔧',
                'color' => '#3B82F6',
                'config' => [
                    'features' => ['barcode', 'location-tracking', 'multi-price'],
                    'fields' => ['vehicle_compatibility'],
                    'dashboard_widgets' => ['sales', 'stock', 'top_products', 'low_stock'],
                    'reports' => ['sales_report', 'stock_report', 'product_report'],
                    'product_list_columns' => ['name', 'sku', 'category', 'brand', 'selling_price', 'stock_quantity', 'location', 'status'],
                ],
            ]);
            $this->command->info('✅ Auto Parts shop type updated!');
        }

        // Update Feed & Fodder shop type
        $feedFodder = ShopType::where('slug', 'feed-fodder')->first();
        if ($feedFodder) {
            $feedFodder->update([
                'icon' => '🌾',
                'color' => '#10B981',
                'config' => [
                    'features' => ['barcode', 'location-tracking', 'weight-based', 'delivery'],
                    'fields' => ['feed_type_id', 'storage_location'],
                    'dashboard_widgets' => ['sales', 'stock', 'top_feeds', 'low_stock'],
                    'reports' => ['sales_report', 'stock_report', 'feed_report'],
                    'product_list_columns' => ['name', 'sku', 'feed_type', 'selling_price', 'stock_quantity', 'location', 'status'],
                ],
            ]);
            $this->command->info('✅ Feed & Fodder shop type updated!');
        }

        // Update Retail shop type (add location tracking)
        $retail = ShopType::where('slug', 'retail')->first();
        if ($retail) {
            $retail->update([
                'icon' => '🏪',
                'color' => '#6B7280',
                'config' => [
                    'features' => ['barcode', 'location-tracking'],
                    'fields' => [],
                    'dashboard_widgets' => ['sales', 'stock', 'top_products'],
                    'reports' => ['sales_report', 'stock_report'],
                    'product_list_columns' => ['name', 'sku', 'category', 'selling_price', 'stock_quantity', 'status'],
                ],
            ]);
            $this->command->info('✅ Retail shop type updated!');
        }

        $this->command->info('🎉 All shop types updated with configurations!');
    }
}