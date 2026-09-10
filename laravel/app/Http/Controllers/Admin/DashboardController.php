<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Models\User;
use App\Models\ShopType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        try {
            // ============================================================
            // SUMMARY STATS - For Super Admin
            // ============================================================
            $stats = [
                'total_shops' => Shop::count(),
                'active_shops' => Shop::where('is_active', true)->count(),
                'total_users' => User::count(),
                'total_shop_types' => ShopType::count(),
                
                // ✅ Recent Shops with relationships
                'recent_shops' => Shop::with('shopType')
                    ->latest()
                    ->limit(5)
                    ->get()
                    ->map(function($shop) {
                        return [
                            'id' => $shop->id,
                            'name' => $shop->name,
                            'shop_type' => $shop->shopType ? [
                                'id' => $shop->shopType->id,
                                'name' => $shop->shopType->name,
                            ] : null,
                            'is_active' => $shop->is_active,
                            'created_at' => $shop->created_at ? $shop->created_at->format('Y-m-d H:i:s') : null,
                        ];
                    }),
                
                // ✅ Recent Users with relationships
                'recent_users' => User::with('shop')
                    ->latest()
                    ->limit(5)
                    ->get()
                    ->map(function($user) {
                        return [
                            'id' => $user->id,
                            'name' => $user->name,
                            'email' => $user->email,
                            'role' => $user->role,
                            'shop' => $user->shop ? [
                                'id' => $user->shop->id,
                                'name' => $user->shop->name,
                            ] : null,
                            'is_active' => $user->is_active,
                            'created_at' => $user->created_at ? $user->created_at->format('Y-m-d H:i:s') : null,
                        ];
                    }),
            ];

            return response()->json([
                'success' => true,
                'data' => $stats,
            ]);

        } catch (\Exception $e) {
            Log::error('Admin Dashboard error: ' . $e->getMessage());
            Log::error('Admin Dashboard trace: ' . $e->getTraceAsString());

            return response()->json([
                'success' => true,
                'data' => [
                    'total_shops' => 0,
                    'active_shops' => 0,
                    'total_users' => 0,
                    'total_shop_types' => 0,
                    'recent_shops' => [],
                    'recent_users' => [],
                ],
            ], 200);
        }
    }
}