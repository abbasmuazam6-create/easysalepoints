<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Shop;
use App\Models\Product;
use App\Models\Brand;
use App\Models\Location;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Str;

class AutoPartsDemoDataSeeder extends Seeder
{
    public function run()
    {
        // ✅ Target Auto Parts shop (ID: 1)
        $shop = Shop::find(1);
        
        if (!$shop) {
            $this->command->error('❌ Shop not found!');
            return;
        }

        $this->command->info('🚗 Seeding Auto Parts demo data for shop: ' . $shop->name);
        $shopId = $shop->id;

        // ✅ Get user
        $user = User::first();
        if (!$user) {
            $this->command->error('❌ No user found!');
            return;
        }
        $userId = $user->id;

        // ✅ Step 1: Create Brands
        $this->command->info('📦 Creating brands...');
        $brands = ['Toyota', 'Honda', 'Suzuki', 'Bosch', 'NGK', 'Mobil', 'Castrol', 'Denso'];
        $brandIds = [];
        
        foreach ($brands as $brandName) {
            $brand = Brand::firstOrCreate(
                ['name' => $brandName, 'shop_id' => $shopId],
                ['slug' => Str::slug($brandName) . '-' . $shopId, 'is_active' => true]
            );
            $brandIds[$brandName] = $brand->id;
            $this->command->info("   ✅ Brand: {$brandName}");
        }

        // ✅ Step 2: Create Location
        $this->command->info('📍 Creating location...');
        $location = Location::firstOrCreate(
            ['shop_id' => $shopId, 'name' => 'Main Warehouse'],
            ['address' => '123 Warehouse Street', 'is_active' => true]
        );
        $this->command->info("   ✅ Location: {$location->name}");

        // ✅ Step 3: Clear existing products
        $this->command->info('🗑️ Clearing existing products...');
        Product::where('shop_id', $shopId)->delete();
        StockMovement::where('shop_id', $shopId)->delete();
        $this->command->info('   ✅ Products cleared');

        // ✅ Step 4: Products data
        $products = [
            ['name' => 'Brake Pads Set', 'vehicle' => 'Toyota Corolla 2020', 'brand' => 'Bosch', 'selling_price' => 2500, 'purchase_price' => 1800, 'stock' => 50, 'min_stock' => 10, 'description' => 'Premium ceramic brake pads'],
            ['name' => 'Engine Oil 5W-30', 'vehicle' => 'Universal', 'brand' => 'Mobil', 'selling_price' => 1200, 'purchase_price' => 800, 'stock' => 100, 'min_stock' => 20, 'description' => 'Synthetic engine oil'],
            ['name' => 'Oil Filter', 'vehicle' => 'Honda Civic 2019', 'brand' => 'Denso', 'selling_price' => 450, 'purchase_price' => 300, 'stock' => 75, 'min_stock' => 15, 'description' => 'High quality oil filter'],
            ['name' => 'Air Filter', 'vehicle' => 'Suzuki Alto 2021', 'brand' => 'NGK', 'selling_price' => 350, 'purchase_price' => 220, 'stock' => 60, 'min_stock' => 10, 'description' => 'Premium air filter'],
            ['name' => 'Spark Plugs Set', 'vehicle' => 'Toyota Yaris', 'brand' => 'NGK', 'selling_price' => 1800, 'purchase_price' => 1200, 'stock' => 30, 'min_stock' => 5, 'description' => 'Iridium spark plugs'],
            ['name' => 'Battery 12V', 'vehicle' => 'Honda City', 'brand' => 'Bosch', 'selling_price' => 8500, 'purchase_price' => 6500, 'stock' => 20, 'min_stock' => 5, 'description' => 'Maintenance-free battery'],
            ['name' => 'Brake Fluid', 'vehicle' => 'Universal', 'brand' => 'Castrol', 'selling_price' => 600, 'purchase_price' => 400, 'stock' => 40, 'min_stock' => 8, 'description' => 'High performance brake fluid'],
            ['name' => 'Timing Belt Kit', 'vehicle' => 'Toyota Fortuner', 'brand' => 'Toyota', 'selling_price' => 3500, 'purchase_price' => 2500, 'stock' => 15, 'min_stock' => 3, 'description' => 'OEM timing belt kit'],
            ['name' => 'Clutch Plate', 'vehicle' => 'Suzuki Swift', 'brand' => 'Bosch', 'selling_price' => 4200, 'purchase_price' => 3200, 'stock' => 10, 'min_stock' => 2, 'description' => 'Heavy duty clutch plate'],
            ['name' => 'Headlight Bulb LED', 'vehicle' => 'Universal', 'brand' => 'Bosch', 'selling_price' => 1200, 'purchase_price' => 850, 'stock' => 25, 'min_stock' => 5, 'description' => 'Bright LED headlight bulb'],
        ];

        // ✅ Step 5: Create Products
        $this->command->info('📦 Creating products...');
        $created = 0;
        
        foreach ($products as $index => $p) {
            $brandId = $brandIds[$p['brand']] ?? null;
            if (!$brandId) {
                $this->command->warn("   ⚠️ Brand '{$p['brand']}' not found, skipping...");
                continue;
            }

            // ✅ Generate unique SKU
            $sku = 'AP-' . time() . '-' . str_pad($index + 1, 4, '0', STR_PAD_LEFT);

            // ✅ Create product
            $product = Product::create([
                'shop_id' => $shopId,
                'name' => $p['name'],
                'sku' => $sku,
                'vehicle' => $p['vehicle'],
                'brand_id' => $brandId,
                'selling_price' => $p['selling_price'],
                'purchase_price' => $p['purchase_price'],
                'stock_quantity' => $p['stock'],
                'minimum_stock' => $p['min_stock'],
                'description' => $p['description'],
                'shop_type' => 'auto-parts',
                'is_active' => true,
            ]);

            // ✅ Create stock movement
            StockMovement::create([
                'shop_id' => $shopId,
                'product_id' => $product->id,
                'location_id' => $location->id,
                'user_id' => $userId,
                'quantity' => $p['stock'],
                'type' => 'purchase',
                'before_quantity' => 0,
                'after_quantity' => $p['stock'],
                'reference_type' => 'seeder',
                'reference_id' => $product->id,
                'notes' => 'Initial stock from seeder',
            ]);

            $created++;
            $this->command->info("   ✅ {$p['name']} (SKU: $sku, Stock: {$p['stock']})");
        }

        $this->command->info('🎉 Seeding complete!');
        $this->command->info("📊 Created $created products in {$shop->name}.");
    }
}