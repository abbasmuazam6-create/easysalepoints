<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $users = DB::table('users')->whereNotNull('shop_id')->get();

        foreach ($users as $user) {
            $exists = DB::table('shop_user_assignments')
                ->where('user_id', $user->id)
                ->where('shop_id', $user->shop_id)
                ->exists();

            if ($exists) {
                continue;
            }

            $roleId = DB::table('user_role')
                ->join('roles', 'roles.id', '=', 'user_role.role_id')
                ->where('user_role.user_id', $user->id)
                ->where('roles.slug', '!=', 'super_admin')
                ->value('roles.id');

            if (!$roleId) {
                continue;
            }

            DB::table('shop_user_assignments')->insert([
                'user_id' => $user->id,
                'shop_id' => $user->shop_id,
                'role_id' => $roleId,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Data migration — not reversible.
    }
};