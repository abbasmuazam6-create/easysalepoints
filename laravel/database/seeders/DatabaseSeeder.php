<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Shop;
use App\Models\ShopType;
use App\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call([
            RolePermissionSeeder::class,
        ]);

        $shopTypes = [
            ['name' => 'Auto Parts', 'slug' => 'auto-parts', 'config' => [
                'barcode' => true, 'variants' => false, 'batch' => false,
                'expiry' => false, 'serial' => false, 'warranty' => false,
                'multi_price' => true, 'tags' => true, 'decimal_stock' => false,
                'part_number' => true, 'compatibility' => true,
            ]],
            ['name' => 'Feed & Fodder', 'slug' => 'feed-fodder', 'config' => [
                'barcode' => true, 'variants' => false, 'batch' => false,
                'expiry' => false, 'serial' => false, 'warranty' => false,
                'multi_price' => true, 'tags' => true, 'decimal_stock' => true,
            ]],
        ];

        foreach ($shopTypes as $type) {
            ShopType::updateOrCreate(['slug' => $type['slug']], $type);
        }

        $autoPartsType = ShopType::where('slug', 'auto-parts')->first();

        $shop = Shop::updateOrCreate(
            ['slug' => 'main-store'],
            [
                'name' => 'Main Store',
                'shop_type_id' => $autoPartsType->id,
                'address' => '123 Main Street, City',
                'phone' => '03001234567',
                'email' => 'info@easyshop.com',
                'is_active' => true,
            ]
        );

        $superAdmin = User::updateOrCreate(
            ['email' => 'admin@easyshop.com'],
            [
                'name' => 'Super Admin',
                'phone' => '03001234567',
                'password' => 'password123',
                'shop_id' => null,
                'is_active' => true,
            ]
        );
        $superAdmin->roles()->syncWithoutDetaching([Role::where('slug', 'super_admin')->first()->id]);

        $shopAdmin = User::updateOrCreate(
            ['email' => 'shopadmin@easyshop.com'],
            [
                'name' => 'Shop Admin',
                'phone' => '03007654321',
                'password' => 'password123',
                'shop_id' => $shop->id,
                'is_active' => true,
            ]
        );
        $shopAdmin->roles()->syncWithoutDetaching([Role::where('slug', 'shop_admin')->first()->id]);

        $this->command->info('Done. Super Admin: admin@easyshop.com / password123');
        $this->command->info('Shop Admin: shopadmin@easyshop.com / password123');
    }
}