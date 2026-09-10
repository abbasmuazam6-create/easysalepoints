<?php

namespace App\Http\Middleware;

use App\Models\Shop;
use App\Models\Role;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ResolveActingShop
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        // ✅ Allow Super Admin, Executive, and Regular users
        if ($user && ($user->hasRole('super_admin') || $user->hasRole('executive') || $user->hasRole('regular'))) {
            $shopId = $request->header('X-Shop-Id');

            // ✅ Log for debugging
            Log::info('🔍 ResolveActingShop Debug:', [
                'user_id' => $user->id,
                'user_roles' => $user->roles()->pluck('slug')->toArray(),
                'x_shop_id_header' => $shopId,
                'has_super_admin' => $user->hasRole('super_admin'),
                'has_executive' => $user->hasRole('executive'),
            ]);

            // ✅ If no shop header, try to find a default shop
            if (!$shopId) {
                // For Executive/Regular: Get first assigned shop
                if ($user->hasRole('executive') || $user->hasRole('regular')) {
                    $assignedIds = $user->getAssignedShopIds();
                    Log::info('🔍 Executive/Regular assigned shop IDs:', $assignedIds);
                    if (!empty($assignedIds)) {
                        $shopId = $assignedIds[0];
                        Log::info('🔍 Default shop set to: ' . $shopId);
                    }
                }
                
                // For Super Admin: Get first active shop
                if (!$shopId && $user->hasRole('super_admin')) {
                    $shop = Shop::where('is_active', true)->first();
                    if ($shop) {
                        $shopId = $shop->id;
                        Log::info('🔍 Super Admin default shop: ' . $shopId);
                    }
                }
            }

            if ($shopId) {
                $shop = Shop::where('id', $shopId)->where('is_active', true)->first();

                if (!$shop) {
                    Log::warning('⚠️ Invalid shop ID: ' . $shopId);
                    return response()->json([
                        'success' => false,
                        'message' => 'Selected shop is invalid or inactive',
                    ], 422);
                }

                // ✅ Super Admin: Can access ANY shop (bypass assignment check)
                if ($user->hasRole('super_admin')) {
                    $request->attributes->set('acting_shop_id', (int) $shopId);
                    Log::info('✅ Super Admin acting_shop_id set to: ' . $shopId);
                    return $next($request);
                }

                // ✅ Executive or Regular: Check if shop is assigned
                if ($user->hasRole('executive') || $user->hasRole('regular')) {
                    $assignedShopIds = $user->getAssignedShopIds();
                    Log::info('🔍 Checking assignment:', [
                        'shop_id' => $shopId,
                        'assigned_ids' => $assignedShopIds,
                        'is_assigned' => in_array((int)$shopId, $assignedShopIds),
                    ]);
                    
                    if (!in_array((int)$shopId, $assignedShopIds)) {
                        Log::warning('⚠️ User attempted to access unassigned shop: ' . $shopId);
                        return response()->json([
                            'success' => false,
                            'message' => 'You do not have access to this shop',
                        ], 403);
                    }

                    $request->attributes->set('acting_shop_id', (int) $shopId);
                    Log::info('✅ Executive/Regular acting_shop_id set to: ' . $shopId);
                }
            } else {
                Log::warning('⚠️ No shop ID could be resolved for user: ' . $user->id);
                // ✅ Don't return error here - let the controller handle it
            }
        }

        return $next($request);
    }
}