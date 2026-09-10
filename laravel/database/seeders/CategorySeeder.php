<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;
use App\Models\Shop;

class CategorySeeder extends Seeder
{
    public function run()
    {
        // Get the first shop (or create one if none exists)
        $shop = Shop::first();
        
        if (!$shop) {
            // If no shop exists, create a default one
            $shop = Shop::create([
                'name' => 'Main Store',
                'shop_type_id' => 1, // Adjust based on your shop_types table
                'is_active' => true,
            ]);
        }

        $categories = [
            ['name' => 'Electronics', 'slug' => 'electronics', 'is_active' => true],
            ['name' => 'Clothing', 'slug' => 'clothing', 'is_active' => true],
            ['name' => 'Footwear', 'slug' => 'footwear', 'is_active' => true],
            ['name' => 'Pharmacy', 'slug' => 'pharmacy', 'is_active' => true],
            ['name' => 'Grocery', 'slug' => 'grocery', 'is_active' => true],
            ['name' => 'Hardware', 'slug' => 'hardware', 'is_active' => true],
            ['name' => 'Auto Parts', 'slug' => 'auto-parts', 'is_active' => true],
            ['name' => 'Feed & Fodder', 'slug' => 'feed-fodder', 'is_active' => true],
        ];

        foreach ($categories as $category) {
            Category::create([
                'shop_id' => $shop->id,
                'name' => $category['name'],
                'slug' => $category['slug'],
                'is_active' => $category['is_active'],
            ]);
        }

        $this->command->info('Categories seeded successfully!');
    }
}