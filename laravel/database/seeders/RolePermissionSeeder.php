<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * ✅ Complete Module List with Actions
     */
    protected array $modules = [
        'dashboard' => ['view'],
        'products' => ['view', 'create', 'edit', 'delete'],
        'categories' => ['view', 'create', 'edit', 'delete'],
        'brands' => ['view', 'create', 'edit', 'delete'],
        'locations' => ['view', 'create', 'edit', 'delete'],
        'feed-types' => ['view', 'create', 'edit', 'delete'],
        'stock-movements' => ['view', 'create'],
        'damaged-items' => ['view', 'create', 'edit', 'delete'],
        'purchases' => ['view', 'create', 'edit', 'delete'],
        'suppliers' => ['view', 'create', 'edit', 'delete'],
        'sales' => ['view', 'create', 'edit', 'delete'],
        'customers' => ['view', 'create', 'edit', 'delete'],
        'customer-receipts' => ['view'],
        'expenses' => ['view', 'create', 'edit', 'delete'],
        'expense-categories' => ['view', 'create', 'edit', 'delete'],
        'payments' => ['view', 'create'],
        'reports' => ['view'],
        'settings' => ['view', 'edit'],
        'shop-settings' => ['view', 'edit'],
    ];

    /**
     * ✅ Delete-restricted modules for Manager role
     */
    protected array $deleteRestrictedModules = [
        'products',
        'categories',
        'brands',
        'locations',
        'damaged-items',
        'customers',
        'expense-categories',
    ];

    public function run(): void
    {
        // Step 1: Seed all permissions
        $this->seedPermissions();

        // Step 2: Seed roles
        $this->seedRoles();

        // Step 3: Assign permissions to ALL roles
        $this->assignAllRolePermissions();

        // Step 4: Display verification counts
        $this->displayCounts();
    }

    /**
     * Seed permissions from module matrix
     */
    protected function seedPermissions(): void
    {
        foreach ($this->modules as $module => $actions) {
            foreach ($actions as $action) {
                Permission::updateOrCreate(
                    ['slug' => "{$module}.{$action}"],
                    [
                        'name' => ucfirst($action) . ' ' . ucfirst(str_replace('-', ' ', $module)),
                        'module' => $module,
                        'action' => $action,
                        'group' => $module,
                        'is_active' => true,
                    ]
                );
            }
        }

        $this->command->info('✅ Seeded ' . Permission::count() . ' permissions');
    }

    /**
     * Seed roles
     */
    protected function seedRoles(): void
    {
        $roles = [
            ['slug' => 'super_admin', 'name' => 'Super Admin', 'is_system' => true, 'is_active' => true],
            ['slug' => 'executive', 'name' => 'Executive', 'is_system' => true, 'is_active' => true],
            ['slug' => 'regular', 'name' => 'Regular', 'is_system' => true, 'is_active' => true],
            ['slug' => 'shop_admin', 'name' => 'Shop Admin', 'is_system' => true, 'is_active' => true],
            ['slug' => 'manager', 'name' => 'Manager', 'is_system' => true, 'is_active' => true],
            ['slug' => 'cashier', 'name' => 'Cashier', 'is_system' => true, 'is_active' => true],
            ['slug' => 'viewer', 'name' => 'Viewer', 'is_system' => true, 'is_active' => true],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['slug' => $role['slug']],
                [
                    'name' => $role['name'],
                    'is_system' => $role['is_system'],
                    'is_active' => $role['is_active'],
                ]
            );
        }

        $this->command->info('✅ Seeded ' . count($roles) . ' roles');
    }

    /**
     * Assign permissions to ALL roles
     */
    protected function assignAllRolePermissions(): void
    {
        // ✅ SUPER ADMIN: All permissions
        $this->assignRolePermissions('super_admin', Permission::pluck('id')->toArray());

        // ✅ SHOP ADMIN: All permissions
        $this->assignRolePermissions('shop_admin', Permission::pluck('id')->toArray());

        // ✅ MANAGER: All except delete on restricted modules
        $managerPermissions = Permission::whereNotIn('action', ['delete'])
            ->orWhere(function ($q) {
                $q->where('action', 'delete')
                  ->whereNotIn('module', $this->deleteRestrictedModules);
            })
            ->pluck('id')
            ->toArray();
        $this->assignRolePermissions('manager', $managerPermissions);

        // ✅ CASHIER: Sales + Customer view + Dashboard view + Customer Receipts view
        $cashierPermissions = Permission::where(function ($q) {
            $q->where('module', 'sales')
              ->orWhere(function ($q2) {
                  $q2->where('module', 'customers')->where('action', 'view');
              })
              ->orWhere(function ($q2) {
                  $q2->where('module', 'customer-receipts')->where('action', 'view');
              })
              ->orWhere(function ($q2) {
                  $q2->where('module', 'dashboard')->where('action', 'view');
              });
        })->pluck('id')->toArray();
        $this->assignRolePermissions('cashier', $cashierPermissions);

        // ✅ VIEWER: All view permissions
        $viewerPermissions = Permission::where('action', 'view')->pluck('id')->toArray();
        $this->assignRolePermissions('viewer', $viewerPermissions);

        // ✅ EXECUTIVE: No direct permissions (uses access tier)
        $this->assignRolePermissions('executive', []);

        // ✅ REGULAR: No direct permissions (uses access tier)
        $this->assignRolePermissions('regular', []);
    }

    /**
     * Helper to assign permissions to a role
     */
    protected function assignRolePermissions(string $roleSlug, array $permissionIds): void
    {
        $role = Role::where('slug', $roleSlug)->first();
        if ($role) {
            $role->permissions()->sync($permissionIds);
            
            $count = count($permissionIds);
            $this->command->info("✅ Role {$roleSlug}: {$count} permissions");
        } else {
            $this->command->warn("⚠️ Role {$roleSlug} not found");
        }
    }

    /**
     * Display verification counts
     */
    protected function displayCounts(): void
    {
        $this->command->info("\n📊 === PERMISSION COUNTS ===");
        $this->command->info("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
        
        $roles = ['shop_admin', 'manager', 'cashier', 'viewer'];
        $expected = [
            'shop_admin' => 59,
            'manager' => 52,
            'cashier' => 9,
            'viewer' => 19,
        ];

        foreach ($roles as $slug) {
            $role = Role::where('slug', $slug)->first();
            if ($role) {
                $count = $role->permissions()->count();
                $status = $count === $expected[$slug] ? '✅' : '⚠️';
                $this->command->info("  {$status} {$slug}: {$count} / {$expected[$slug]}");
            }
        }

        $total = Permission::count();
        $this->command->info("\n📌 Total Permissions: {$total}");
    }
}