<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

/**
 * General Settings for the shop the user is working in (name, phone, address, email, logo).
 * Used by shop admins (permission shop-settings.edit); always limited to their own shop.
 * Super admins keep using the admin endpoints, which work for any shop.
 */
class ShopProfileController extends Controller
{
    public function update(Request $request)
    {
        $shop = $this->resolveShop($request);
        if (!$shop) return response()->json(['success' => false, 'message' => 'No shop selected'], 400);

        $v = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'email' => 'nullable|email|max:255|unique:shops,email,' . $shop->id,
        ]);
        if ($v->fails()) return response()->json(['success' => false, 'message' => $v->errors()->first(), 'errors' => $v->errors()], 422);

        // Only these fields: shop type, status and modules stay with the super admin
        $shop->fill([
            'name' => trim($request->name),
            'phone' => $request->phone ?: null,
            'address' => $request->address ?: null,
        ]);
        $shop->email = $request->email ?: null; // not mass-assignable on the model
        $shop->save();

        return response()->json(['success' => true, 'message' => 'Shop details saved', 'data' => $shop->fresh()]);
    }

    public function uploadLogo(Request $request)
    {
        $shop = $this->resolveShop($request);
        if (!$shop) return response()->json(['success' => false, 'message' => 'No shop selected'], 400);

        $v = Validator::make($request->all(), ['logo' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048']);
        if ($v->fails()) return response()->json(['success' => false, 'message' => $v->errors()->first(), 'errors' => $v->errors()], 422);

        if ($shop->logo && Storage::disk('public')->exists($shop->logo)) {
            Storage::disk('public')->delete($shop->logo);
        }
        $file = $request->file('logo');
        $path = $file->storeAs('shops/logos', 'shop-' . $shop->id . '-' . time() . '.' . $file->getClientOriginalExtension(), 'public');
        $shop->update(['logo' => $path]);

        return response()->json(['success' => true, 'message' => 'Logo uploaded', 'data' => ['logo' => $path, 'logo_url' => asset('storage/' . $path)]]);
    }

    public function removeLogo(Request $request)
    {
        $shop = $this->resolveShop($request);
        if (!$shop) return response()->json(['success' => false, 'message' => 'No shop selected'], 400);

        if ($shop->logo && Storage::disk('public')->exists($shop->logo)) {
            Storage::disk('public')->delete($shop->logo);
        }
        $shop->update(['logo' => null]);

        return response()->json(['success' => true, 'message' => 'Logo removed']);
    }
}
