<?php

namespace App\Http\Controllers\Api\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use Illuminate\Http\Request;

/**
 * Shared helpers for every restaurant endpoint.
 * All restaurant endpoints refuse to work unless the acting shop's type is "restaurant",
 * so these routes can never read or write data of a fodder / auto-parts shop.
 */
abstract class RestaurantBaseController extends Controller
{
    public const SHOP_TYPE_SLUG = 'restaurant';

    protected function restaurantShop(Request $request): ?Shop
    {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return null;
        }
        $shop->loadMissing('shopType');

        return ($shop->shopType && $shop->shopType->slug === self::SHOP_TYPE_SLUG) ? $shop : null;
    }

    protected function notRestaurant()
    {
        return response()->json([
            'success' => false,
            'message' => 'The selected shop is not a restaurant shop.',
        ], 422);
    }

    protected function ok($data = null, string $message = 'OK', int $status = 200)
    {
        return response()->json(['success' => true, 'message' => $message, 'data' => $data], $status);
    }

    protected function fail(string $message, int $status = 422, $errors = null)
    {
        $body = ['success' => false, 'message' => $message];
        if ($errors) {
            $body['errors'] = $errors;
        }
        return response()->json($body, $status);
    }
}
