<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TenantMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated'
            ], 401);
        }

        // Super Admin has access to all shops
        if ($user->hasRole('super_admin')) {
            return $next($request);
        }

        // For shop users, ensure they can only access their shop's data
        $shopId = $user->shop_id;
        
        if (!$shopId) {
            return response()->json([
                'success' => false,
                'message' => 'No shop assigned'
            ], 403);
        }

        // Check if shop is active
        if ($user->shop && !$user->shop->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Shop is deactivated'
            ], 403);
        }

        // Add shop_id to request for use in controllers
        $request->merge(['shop_id' => $shopId]);
        
        return $next($request);
    }
}