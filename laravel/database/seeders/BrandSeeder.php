<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Brand;
use App\Models\Shop;

class BrandSeeder extends Seeder
{
    public function run()
    {
        // Get the first shop
        $shop = Shop::first();
        
        if (!$shop) {
            $shop = Shop::create([
                'name' => 'Main Store',
                'shop_type_id' => 1,
                'is_active' => true,
            ]);
        }

        $brands = [
            ['name' => 'Samsung', 'slug' => 'samsung', 'is_active' => true],
            ['name' => 'Apple', 'slug' => 'apple', 'is_active' => true],
            ['name' => 'Nike', 'slug' => 'nike', 'is_active' => true],
            ['name' => 'Adidas', 'slug' => 'adidas', 'is_active' => true],
            ['name' => 'Sony', 'slug' => 'sony', 'is_active' => true],
            ['name' => 'LG', 'slug' => 'lg', 'is_active' => true],
            ['name' => 'Bosch', 'slug' => 'bosch', 'is_active' => true],
            ['name' => 'Toyota', 'slug' => 'toyota', 'is_active' => true],
        ];

        foreach ($brands as $brand) {
            Brand::create([
                'shop_id' => $shop->id,
                'name' => $brand['name'],
                'slug' => $brand['slug'],
                'is_active' => $brand['is_active'],
            ]);
        }

        $this->command->info('Brands seeded successfully!');
    }
}