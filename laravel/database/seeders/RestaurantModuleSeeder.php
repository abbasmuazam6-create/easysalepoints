<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\ShopType;
use Illuminate\Database\Seeder;

/**
 * Restaurant module seeder - INSERT ONLY, safe to run many times.
 *
 *   php artisan db:seed --class=RestaurantModuleSeeder
 *
 * - Adds the "restaurant" shop type if it does not exist (never edits other types).
 * - Adds restaurant permissions if they do not exist (never edits existing ones).
 * - Gives the new permissions to super_admin and shop_admin only, WITHOUT removing
 *   anything those roles already have. Other roles get nothing until the owner
 *   switches them on in Admin > Roles.
 *
 * Do NOT run RolePermissionSeeder on live: it re-syncs every role.
 */
class RestaurantModuleSeeder extends Seeder
{
    public const PERMISSIONS = [
        'restaurant-pos' => ['view', 'create'],
        'restaurant-orders' => ['view', 'cancel', 'discount', 'delete'],
        'restaurant-kitchen' => ['view'],
        'restaurant-menu' => ['view', 'create', 'edit', 'delete'],
        'restaurant-reports' => ['view'],
        'restaurant-settings' => ['view', 'edit'],
        // Staff module (general)
        'staff' => ['view', 'create', 'edit', 'delete'],
        'staff-attendance' => ['view', 'edit'],
        'staff-salaries' => ['view', 'create', 'pay'],
        'staff-settings' => ['edit'],
        // Inventory module (general)
        'inventory' => ['view', 'edit'],
        'inventory-stock-in' => ['create', 'delete'],
        'inventory-recipes' => ['edit'],
    ];

    /** New roles for restaurant staff (created only if missing; existing roles are never changed). */
    public const STAFF_ROLES = [
        'waiter' => ['Waiter', ['restaurant-pos.view', 'restaurant-pos.create', 'restaurant-orders.view']],
        'kitchen' => ['Kitchen', ['restaurant-kitchen.view', 'inventory.view', 'inventory.edit']],
        'rider' => ['Rider', ['restaurant-orders.view']],
    ];

    public function run(): void
    {
        ShopType::firstOrCreate(
            ['slug' => 'restaurant'],
            [
                'name' => 'Restaurant',
                'description' => 'Restaurant POS: menu, tokens, KOT, dine-in / takeaway / delivery',
                'icon' => '🍽️',
                'color' => '#DC2626',
                'config' => [
                    'features' => ['tokens', 'kot', 'tables'],
                    'modules' => ['restaurant-pos', 'restaurant-orders', 'restaurant-kitchen', 'restaurant-menu', 'restaurant-reports', 'expenses'],
                ],
                'is_active' => true,
            ]
        );
        $this->command?->info('✅ Shop type "restaurant" ready');

        $ids = [];
        foreach (self::PERMISSIONS as $module => $actions) {
            foreach ($actions as $action) {
                $perm = Permission::firstOrCreate(
                    ['slug' => "{$module}.{$action}"],
                    [
                        'name' => ucfirst($action) . ' ' . ucwords(str_replace('-', ' ', $module)),
                        'module' => $module,
                        'action' => $action,
                        'group' => str_starts_with($module, 'staff') ? 'staff' : (str_starts_with($module, 'inventory') ? 'inventory' : 'restaurant'),
                        'is_active' => true,
                    ]
                );
                $ids[] = $perm->id;
            }
        }
        $this->command?->info('✅ ' . count($ids) . ' restaurant permissions ready');

        foreach (self::STAFF_ROLES as $slug => [$name, $perms]) {
            $role = Role::where('slug', $slug)->first();
            if (!$role) {
                $role = Role::create(['slug' => $slug, 'name' => $name, 'is_system' => false, 'is_active' => true]);
                $role->permissions()->syncWithoutDetaching(Permission::whereIn('slug', $perms)->pluck('id')->all());
                $this->command?->info("✅ Role {$slug} created");
            }
        }

        foreach (['super_admin', 'shop_admin'] as $slug) {
            $role = Role::where('slug', $slug)->first();
            if ($role) {
                $role->permissions()->syncWithoutDetaching($ids);
                $this->command?->info("✅ Role {$slug}: restaurant permissions added (nothing removed)");
            }
        }
    }
}
