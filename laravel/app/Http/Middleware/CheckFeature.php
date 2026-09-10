<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckFeature
{
    public function handle(Request $request, Closure $next, string $featureSlug)
    {
        $user = $request->user();

        // Super admin bypasses feature gating entirely — they manage the
        // features themselves and need unrestricted access to configure them.
        if ($user->hasRole('super_admin')) {
            return $next($request);
        }

        if (!$user->shop || !$user->shop->hasFeature($featureSlug)) {
            return response()->json([
                'success' => false,
                'message' => "This feature ('{$featureSlug}') is not enabled for your shop.",
            ], 403);
        }

        return $next($request);
    }
}