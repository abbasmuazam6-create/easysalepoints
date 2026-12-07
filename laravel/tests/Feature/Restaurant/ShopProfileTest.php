<?php

namespace Tests\Feature\Restaurant;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\MysqlFeatureTestCase;

/**
 * General Settings: a shop admin can change their own shop's details (not only the super admin),
 * and only for the shop they are assigned to.
 */
class ShopProfileTest extends MysqlFeatureTestCase
{
    private function shopUser(int $shopId, array $permissions): User
    {
        $now = now();
        $roleId = DB::table('roles')->insertGetId(['slug' => 'test_role_' . uniqid(), 'name' => 'Test role', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        foreach ($permissions as $slug) {
            $pid = DB::table('permissions')->where('slug', $slug)->value('id')
                ?? DB::table('permissions')->insertGetId(['slug' => $slug, 'name' => $slug, 'module' => explode('.', $slug)[0], 'action' => explode('.', $slug)[1] ?? 'view', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
            DB::table('role_permission')->insert(['role_id' => $roleId, 'permission_id' => $pid, 'created_at' => $now, 'updated_at' => $now]);
        }
        $user = User::create(['name' => 'Shop Admin', 'email' => uniqid() . '@test.local', 'password' => Hash::make('secret123')]);
        DB::table('shop_user_assignments')->insert(['user_id' => $user->id, 'shop_id' => $shopId, 'role_id' => $roleId, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        Sanctum::actingAs($user, ['*']);
        $this->withHeaders(['X-Shop-Id' => (string) $shopId]);
        return $user;
    }

    public function test_shop_admin_can_update_own_shop_details(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->shopUser($shopId, ['shop-settings.view', 'shop-settings.edit']);

        $this->putJson('/api/shop/profile', ['name' => 'Jan Kabab Branch 2', 'phone' => '0300-1112223', 'address' => 'Shahkas, Khyber'])
            ->assertOk()->assertJsonPath('data.name', 'Jan Kabab Branch 2');
        $this->assertDatabaseHas('shops', ['id' => $shopId, 'name' => 'Jan Kabab Branch 2', 'phone' => '0300-1112223']);

        // admin endpoints stay closed for shop admins
        $this->putJson("/api/admin/shops/{$shopId}", ['name' => 'X'])->assertStatus(403);
    }

    public function test_user_without_edit_permission_cannot_change_shop(): void
    {
        $shopId = $this->makeShop('feed-fodder');
        $this->shopUser($shopId, ['shop-settings.view']);
        $this->putJson('/api/shop/profile', ['name' => 'Hacked'])->assertStatus(403);
        $this->assertDatabaseMissing('shops', ['id' => $shopId, 'name' => 'Hacked']);
    }
}
