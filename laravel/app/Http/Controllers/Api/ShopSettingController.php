<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ShopSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ShopSettingController extends Controller
{
    /**
     * Get shop settings
     */
    public function index(Request $request)
    {
        try {
            // Resolve the shop from the request
            $shop = $this->resolveShop($request);
            
            if (!$shop) {
                return response()->json([
                    'success' => false,
                    'message' => 'No shop selected'
                ], 422);
            }

            // Get settings for this shop
            $settings = ShopSetting::where('shop_id', $shop->id)->first();

            return response()->json([
                'success' => true,
                'data' => $settings,
            ]);
        } catch (\Exception $e) {
            Log::error('ShopSetting index error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update shop settings
     */
    public function update(Request $request)
    {
        try {
            $shop = $this->resolveShop($request);
            
            if (!$shop) {
                return response()->json([
                    'success' => false,
                    'message' => 'No shop selected'
                ], 422);
            }

            $settings = ShopSetting::where('shop_id', $shop->id)->first();
            
            if (!$settings) {
                $settings = new ShopSetting();
                $settings->shop_id = $shop->id;
            }

            // Update fields
            $settings->fill($request->only([
                'name',
                'email',
                'phone',
                'address',
                'logo',
                'currency',
                'timezone',
                'invoice_prefix',
                'receipt_footer',
                'tax_rate',
                'default_payment_method',
            ]));
            
            $settings->save();

            return response()->json([
                'success' => true,
                'message' => 'Settings updated successfully',
                'data' => $settings,
            ]);
        } catch (\Exception $e) {
            Log::error('ShopSetting update error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}