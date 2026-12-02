<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ShopController extends Controller
{
    public function userShops(Request $request)
    {
        try {
            $user = $request->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated'
                ], 401);
            }

            Log::info('User shops request', [
                'user_id' => $user->id,
                'has_super_admin_role' => $user->hasRole('super_admin'),
                'is_executive' => $user->hasRole('executive'),
                'shop_id' => $user->shop_id,
                'assigned_shop_ids' => $user->getAssignedShopIds(),
            ]);

            // ✅ Super Admin: All shops
            if ($user->hasRole('super_admin')) {
                $shops = Shop::with('shopType')
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get()
                    ->map(function ($shop) {
                        return [
                            'id' => $shop->id,
                            'name' => $shop->name,
                            'slug' => $shop->slug,
                            'email' => $shop->email,
                            'phone' => $shop->phone,
                            'address' => $shop->address,
                            'logo' => $shop->logo,
                            'shop_type_id' => $shop->shop_type_id,
                            'is_active' => $shop->is_active,
                            'business_type' => $shop->business_type,
                            'use_locations' => (bool) $shop->use_locations,
                            'shop_type' => $shop->shopType ? [
                                'id' => $shop->shopType->id,
                                'name' => $shop->shopType->name,
                                'slug' => $shop->shopType->slug,
                            ] : null,
                        ];
                    });
            } 
            // ✅ Executive OR Regular: Assigned shops only
            else if ($user->hasRole('executive') || $user->hasRole('regular')) {
                $assignedShopIds = $user->getAssignedShopIds();
                
                Log::info('Executive/Regular user assigned shops', [
                    'assigned_shop_ids' => $assignedShopIds,
                    'count' => count($assignedShopIds),
                ]);

                if (empty($assignedShopIds)) {
                    $shops = collect();
                } else {
                    $shops = Shop::with('shopType')
                        ->whereIn('id', $assignedShopIds)
                        ->where('is_active', true)
                        ->orderBy('name')
                        ->get()
                        ->map(function ($shop) {
                            return [
                                'id' => $shop->id,
                                'name' => $shop->name,
                                'slug' => $shop->slug,
                                'email' => $shop->email,
                                'phone' => $shop->phone,
                                'address' => $shop->address,
                                'logo' => $shop->logo,
                                'shop_type_id' => $shop->shop_type_id,
                                'is_active' => $shop->is_active,
                                'business_type' => $shop->business_type,
                                'use_locations' => (bool) $shop->use_locations,
                                'shop_type' => $shop->shopType ? [
                                    'id' => $shop->shopType->id,
                                    'name' => $shop->shopType->name,
                                    'slug' => $shop->shopType->slug,
                                ] : null,
                            ];
                        });
                }
            } 
            // ✅ Fallback for users with shop_id (legacy)
            else if ($user->shop_id) {
                $shops = Shop::with('shopType')
                    ->where('id', $user->shop_id)
                    ->where('is_active', true)
                    ->get()
                    ->map(function ($shop) {
                        return [
                            'id' => $shop->id,
                            'name' => $shop->name,
                            'slug' => $shop->slug,
                            'email' => $shop->email,
                            'phone' => $shop->phone,
                            'address' => $shop->address,
                            'logo' => $shop->logo,
                            'shop_type_id' => $shop->shop_type_id,
                            'is_active' => $shop->is_active,
                            'business_type' => $shop->business_type,
                            'use_locations' => (bool) $shop->use_locations,
                            'shop_type' => $shop->shopType ? [
                                'id' => $shop->shopType->id,
                                'name' => $shop->shopType->name,
                                'slug' => $shop->shopType->slug,
                            ] : null,
                        ];
                    });
            } 
            else {
                $shops = collect();
            }

            Log::info('Shops found', ['count' => $shops->count()]);

            return response()->json([
                'success' => true,
                'data' => $shops,
            ]);

        } catch (\Exception $e) {
            Log::error('User shops error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
    public function currentShop(Request $request)
{
    try {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $shop->load('shopType'),
        ]);
    } catch (\Exception $e) {
        return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    }
}
}