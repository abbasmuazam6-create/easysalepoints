<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Resolves the shop a request should operate on:
     * - Super Admin: whichever shop they've selected (X-Shop-Id header)
     * - Executive/Regular: assigned shops
     */
    protected function resolveShop(Request $request): ?Shop
    {
        $user = $request->user();

        if (!$user) {
            return null;
        }

        // ✅ Super Admin: Use acting_shop_id from middleware
        if ($user->hasRole('super_admin')) {
            $shopId = $request->attributes->get('acting_shop_id');
            
            // If no acting_shop_id, try to find a default shop
            if (!$shopId) {
                $shop = Shop::where('is_active', true)->first();
                if ($shop) {
                    $request->attributes->set('acting_shop_id', $shop->id);
                    return $shop;
                }
                return null;
            }
            
            return Shop::find($shopId);
        }

        // ✅ Executive: Use acting_shop_id from middleware
        if ($user->hasRole('executive') || $user->hasRole('regular')) {
            $shopId = $request->attributes->get('acting_shop_id');
            
            // If no acting_shop_id, try first assigned shop
            if (!$shopId) {
                $assignedIds = $user->getAssignedShopIds();
                if (!empty($assignedIds)) {
                    $shop = Shop::find($assignedIds[0]);
                    if ($shop) {
                        $request->attributes->set('acting_shop_id', $shop->id);
                    }
                    return $shop;
                }
                return null;
            }
            
            // Verify user has access to this shop
            $assignedIds = $user->getAssignedShopIds();
            if (!in_array((int)$shopId, $assignedIds)) {
                return null;
            }
            
            return Shop::find($shopId);
        }

        // ✅ Regular user with shop_id column (legacy)
        return $user->shop;
    }
}