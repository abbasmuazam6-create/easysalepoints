<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Shop;
use App\Models\Product;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Location;
use App\Models\StockMovement;
use Illuminate\Support\Str;

class ProductTestDataSeeder extends Seeder
{
    public function run(): void
    {
        // ✅ Get Shop 1
        $shop = Shop::find(1);
        if (!$shop) {
            $this->command->error('❌ Shop 1 not found! Please create a shop first.');
            return;
        }

        $this->command->info('📦 Seeding test data for Shop: ' . $shop->name);

        // ============================================================
        // 1. CREATE CATEGORIES
        // ============================================================
        $categories = [
            ['name' => 'Engine Parts', 'slug' => 'engine-parts'],
            ['name' => 'Brake System', 'slug' => 'brake-system'],
            ['name' => 'Suspension', 'slug' => 'suspension'],
            ['name' => 'Electrical', 'slug' => 'electrical'],
            ['name' => 'Body Parts', 'slug' => 'body-parts'],
            ['name' => 'Interior', 'slug' => 'interior'],
            ['name' => 'Exhaust System', 'slug' => 'exhaust-system'],
            ['name' => 'Transmission', 'slug' => 'transmission'],
            ['name' => 'Cooling System', 'slug' => 'cooling-system'],
            ['name' => 'Fuel System', 'slug' => 'fuel-system'],
        ];

        $categoryIds = [];
        foreach ($categories as $cat) {
            $category = Category::updateOrCreate(
                ['shop_id' => $shop->id, 'slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'slug' => $cat['slug'],
                    'is_active' => true,
                ]
            );
            $categoryIds[] = $category->id;
            $this->command->info('  ✅ Category: ' . $cat['name']);
        }

        // ============================================================
        // 2. CREATE BRANDS
        // ============================================================
        $brands = [
            ['name' => 'Toyota', 'slug' => 'toyota'],
            ['name' => 'Honda', 'slug' => 'honda'],
            ['name' => 'Suzuki', 'slug' => 'suzuki'],
            ['name' => 'Hyundai', 'slug' => 'hyundai'],
            ['name' => 'Kia', 'slug' => 'kia'],
            ['name' => 'Nissan', 'slug' => 'nissan'],
            ['name' => 'Ford', 'slug' => 'ford'],
            ['name' => 'Chevrolet', 'slug' => 'chevrolet'],
            ['name' => 'BMW', 'slug' => 'bmw'],
            ['name' => 'Mercedes', 'slug' => 'mercedes'],
        ];

        $brandIds = [];
        foreach ($brands as $brand) {
            $brandModel = Brand::updateOrCreate(
                ['shop_id' => $shop->id, 'slug' => $brand['slug']],
                [
                    'name' => $brand['name'],
                    'slug' => $brand['slug'],
                    'is_active' => true,
                ]
            );
            $brandIds[] = $brandModel->id;
            $this->command->info('  ✅ Brand: ' . $brand['name']);
        }

        // ============================================================
        // 3. CREATE LOCATIONS
        // ============================================================
        $locations = [
            ['name' => 'Main Warehouse', 'address' => '123 Main St, City'],
            ['name' => 'Branch Store', 'address' => '456 Branch Rd, City'],
            ['name' => 'Central Warehouse', 'address' => '789 Central Ave, City'],
            ['name' => 'Downtown Store', 'address' => '321 Downtown Blvd, City'],
            ['name' => 'Service Center', 'address' => '555 Service Ln, City'],
        ];

        $locationIds = [];
        foreach ($locations as $loc) {
            $location = Location::updateOrCreate(
                ['shop_id' => $shop->id, 'name' => $loc['name']],
                [
                    'name' => $loc['name'],
                    'address' => $loc['address'],
                    'is_active' => true,
                ]
            );
            $locationIds[] = $location->id;
            $this->command->info('  ✅ Location: ' . $loc['name']);
        }

        // ============================================================
        // 4. CREATE PRODUCTS
        // ============================================================
        $products = [
            // Engine Parts
            [
                'name' => 'Engine Oil Filter',
                'sku' => 'AP-ENG-001',
                'category' => 'Engine Parts',
                'brand' => 'Toyota',
                'sale_price' => 1500.00,
                'cost_price' => 900.00,
                'stock' => 50,
                'min_stock' => 10,
                'vehicle' => 'Toyota Corolla',
                'unit' => 'piece',
            ],
            [
                'name' => 'Timing Belt',
                'sku' => 'AP-ENG-002',
                'category' => 'Engine Parts',
                'brand' => 'Honda',
                'sale_price' => 2500.00,
                'cost_price' => 1500.00,
                'stock' => 30,
                'min_stock' => 5,
                'vehicle' => 'Honda Civic',
                'unit' => 'piece',
            ],
            [
                'name' => 'Spark Plug Set',
                'sku' => 'AP-ENG-003',
                'category' => 'Engine Parts',
                'brand' => 'Suzuki',
                'sale_price' => 800.00,
                'cost_price' => 400.00,
                'stock' => 100,
                'min_stock' => 20,
                'vehicle' => 'Suzuki Alto',
                'unit' => 'set',
            ],
            // Brake System
            [
                'name' => 'Brake Pads (Front)',
                'sku' => 'AP-BRK-001',
                'category' => 'Brake System',
                'brand' => 'Hyundai',
                'sale_price' => 3500.00,
                'cost_price' => 2000.00,
                'stock' => 40,
                'min_stock' => 8,
                'vehicle' => 'Hyundai Tucson',
                'unit' => 'set',
            ],
            [
                'name' => 'Brake Disc Rotor',
                'sku' => 'AP-BRK-002',
                'category' => 'Brake System',
                'brand' => 'Kia',
                'sale_price' => 4500.00,
                'cost_price' => 2800.00,
                'stock' => 25,
                'min_stock' => 5,
                'vehicle' => 'Kia Sportage',
                'unit' => 'piece',
            ],
            // Suspension
            [
                'name' => 'Shock Absorber (Front)',
                'sku' => 'AP-SUS-001',
                'category' => 'Suspension',
                'brand' => 'Nissan',
                'sale_price' => 5500.00,
                'cost_price' => 3500.00,
                'stock' => 20,
                'min_stock' => 4,
                'vehicle' => 'Nissan Juke',
                'unit' => 'piece',
            ],
            // Electrical
            [
                'name' => 'Car Battery 12V 60Ah',
                'sku' => 'AP-ELE-001',
                'category' => 'Electrical',
                'brand' => 'Ford',
                'sale_price' => 8500.00,
                'cost_price' => 5000.00,
                'stock' => 15,
                'min_stock' => 3,
                'vehicle' => 'Ford Ranger',
                'unit' => 'piece',
            ],
            // Body Parts
            [
                'name' => 'Headlight Assembly (Right)',
                'sku' => 'AP-BDY-001',
                'category' => 'Body Parts',
                'brand' => 'BMW',
                'sale_price' => 12000.00,
                'cost_price' => 7500.00,
                'stock' => 10,
                'min_stock' => 2,
                'vehicle' => 'BMW 3 Series',
                'unit' => 'piece',
            ],
            // Transmission
            [
                'name' => 'Gear Oil 75W-90',
                'sku' => 'AP-TRN-001',
                'category' => 'Transmission',
                'brand' => 'Mercedes',
                'sale_price' => 1200.00,
                'cost_price' => 700.00,
                'stock' => 60,
                'min_stock' => 12,
                'vehicle' => 'Mercedes C-Class',
                'unit' => 'liter',
            ],
            // Cooling System
            [
                'name' => 'Engine Coolant (5L)',
                'sku' => 'AP-CLN-001',
                'category' => 'Cooling System',
                'brand' => 'Chevrolet',
                'sale_price' => 1800.00,
                'cost_price' => 1000.00,
                'stock' => 35,
                'min_stock' => 7,
                'vehicle' => 'Chevrolet Camaro',
                'unit' => 'container',
            ],
            // Fuel System
            [
                'name' => 'Fuel Injector',
                'sku' => 'AP-FUL-001',
                'category' => 'Fuel System',
                'brand' => 'Toyota',
                'sale_price' => 6800.00,
                'cost_price' => 4200.00,
                'stock' => 18,
                'min_stock' => 4,
                'vehicle' => 'Toyota Camry',
                'unit' => 'piece',
            ],
            // More Engine Parts
            [
                'name' => 'Air Filter',
                'sku' => 'AP-ENG-004',
                'category' => 'Engine Parts',
                'brand' => 'Honda',
                'sale_price' => 900.00,
                'cost_price' => 500.00,
                'stock' => 80,
                'min_stock' => 15,
                'vehicle' => 'Honda Accord',
                'unit' => 'piece',
            ],
            [
                'name' => 'Alternator',
                'sku' => 'AP-ENG-005',
                'category' => 'Engine Parts',
                'brand' => 'Suzuki',
                'sale_price' => 9500.00,
                'cost_price' => 6000.00,
                'stock' => 12,
                'min_stock' => 2,
                'vehicle' => 'Suzuki Swift',
                'unit' => 'piece',
            ],
            // Exhaust System
            [
                'name' => 'Exhaust Muffler',
                'sku' => 'AP-EXH-001',
                'category' => 'Exhaust System',
                'brand' => 'Hyundai',
                'sale_price' => 3200.00,
                'cost_price' => 1900.00,
                'stock' => 22,
                'min_stock' => 4,
                'vehicle' => 'Hyundai Elantra',
                'unit' => 'piece',
            ],
            // Interior
            [
                'name' => 'Steering Wheel Cover',
                'sku' => 'AP-INT-001',
                'category' => 'Interior',
                'brand' => 'Kia',
                'sale_price' => 600.00,
                'cost_price' => 300.00,
                'stock' => 120,
                'min_stock' => 25,
                'vehicle' => 'Kia Picanto',
                'unit' => 'piece',
            ],
        ];

        $productIds = [];
        foreach ($products as $data) {
            $category = Category::where('shop_id', $shop->id)->where('name', $data['category'])->first();
            $brand = Brand::where('shop_id', $shop->id)->where('name', $data['brand'])->first();

            // Check if product exists
            $product = Product::where('shop_id', $shop->id)
                ->where('sku', $data['sku'])
                ->first();

            if ($product) {
                $this->command->info('  ⏳ Updating: ' . $data['name']);
                $product->update([
                    'name' => $data['name'],
                    'category_id' => $category?->id,
                    'brand_id' => $brand?->id,
                    'selling_price' => $data['sale_price'],
                    'purchase_price' => $data['cost_price'],
                    'stock_quantity' => $data['stock'],
                    'minimum_stock' => $data['min_stock'],
                    'vehicle' => $data['vehicle'],
                    'unit' => $data['unit'],
                    'is_active' => true,
                ]);
            } else {
                $product = Product::create([
                    'shop_id' => $shop->id,
                    'name' => $data['name'],
                    'sku' => $data['sku'],
                    'category_id' => $category?->id,
                    'brand_id' => $brand?->id,
                    'selling_price' => $data['sale_price'],
                    'purchase_price' => $data['cost_price'],
                    'stock_quantity' => $data['stock'],
                    'minimum_stock' => $data['min_stock'],
                    'vehicle' => $data['vehicle'],
                    'unit' => $data['unit'],
                    'shop_type' => 'auto-parts',
                    'is_active' => true,
                ]);
                $this->command->info('  ✅ Created: ' . $data['name']);
            }

            $productIds[] = $product->id;

            // ✅ Create stock movements for each location
            $locationId = $locationIds[array_rand($locationIds)];
            $stockPerLocation = floor($data['stock'] / count($locationIds));

            StockMovement::updateOrCreate(
                [
                    'shop_id' => $shop->id,
                    'product_id' => $product->id,
                    'location_id' => $locationId,
                    'type' => 'purchase',
                ],
                [
                    'quantity' => $stockPerLocation > 0 ? $stockPerLocation : $data['stock'],
                    'before_quantity' => 0,
                    'after_quantity' => $stockPerLocation > 0 ? $stockPerLocation : $data['stock'],
                    'notes' => 'Initial stock seeding',
                    'created_by' => 1,
                ]
            );
        }

        // ============================================================
        // 5. SUMMARY
        // ============================================================
        $this->command->info('');
        $this->command->info('========================================');
        $this->command->info('✅ SEEDING COMPLETE!');
        $this->command->info('========================================');
        $this->command->info('📊 Summary:');
        $this->command->info('  - Categories: ' . count($categories));
        $this->command->info('  - Brands: ' . count($brands));
        $this->command->info('  - Locations: ' . count($locations));
        $this->command->info('  - Products: ' . count($products));
        $this->command->info('========================================');
    }
}