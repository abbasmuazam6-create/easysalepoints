<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Models\ShopType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;

class ShopController extends Controller
{
    public function index(Request $request)
    {
        try {
            $shops = Shop::with(['shopType', 'owner'])
                ->withCount('users')
                ->when($request->search, function ($query, $search) {
                    return $query->where('name', 'LIKE', "%{$search}%")
                        ->orWhere('email', 'LIKE', "%{$search}%");
                })
                ->when($request->shop_type_id, function ($query, $typeId) {
                    return $query->where('shop_type_id', $typeId);
                })
                ->when($request->is_active !== null, function ($query) use ($request) {
                    return $query->where('is_active', $request->is_active);
                })
                ->orderBy('created_at', 'desc')
                ->paginate($request->per_page ?? 20);

            return response()->json([
                'success' => true,
                'data' => $shops,
            ]);
        } catch (\Exception $e) {
            Log::error('Shop index error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
 * Toggle a module for a shop
 */
public function toggleModule(Request $request)
{
    try {
        $shop = Shop::findOrFail($request->shop_id);
        $featureId = $request->feature_id;
        $enabled = $request->enabled;

        // ✅ Check if feature_pack_id exists in the table
        // If you have a default feature_pack_id, use it
        $featurePackId = $request->feature_pack_id ?? 1; // Default to 1 or get from feature

        if ($enabled) {
            // ✅ Check if relationship already exists to avoid duplicate
            $exists = \DB::table('shop_features')
                ->where('shop_id', $shop->id)
                ->where('feature_id', $featureId)
                ->exists();

            if (!$exists) {
                // ✅ Include feature_pack_id
                \DB::table('shop_features')->insert([
                    'shop_id' => $shop->id,
                    'feature_id' => $featureId,
                    'feature_pack_id' => $featurePackId,
                    'is_enabled' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                // ✅ Update existing
                \DB::table('shop_features')
                    ->where('shop_id', $shop->id)
                    ->where('feature_id', $featureId)
                    ->update([
                        'is_enabled' => true,
                        'updated_at' => now(),
                    ]);
            }
        } else {
            // ✅ Delete or disable
            \DB::table('shop_features')
                ->where('shop_id', $shop->id)
                ->where('feature_id', $featureId)
                ->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Module toggled successfully'
        ]);
    } catch (\Exception $e) {
        Log::error('Toggle module error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ], 500);
    }
}
/**
 * Update shop modules (enabled/disabled)
 */
public function updateModules(Request $request)
{
    try {
        $shop = Shop::findOrFail($request->shop_id);
        $modules = $request->modules ?? [];

        // ✅ Save modules to shop settings (you can use shop_settings table)
        // For now, just return success
        // Later you can save to a 'shop_modules' table or JSON field

        return response()->json([
            'success' => true,
            'message' => 'Modules updated successfully',
            'data' => [
                'shop_id' => $shop->id,
                'modules' => $modules,
            ],
        ]);
    } catch (\Exception $e) {
        Log::error('Update modules error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ], 500);
    }
}

    public function userShops(Request $request)
    {
        $user = $request->user();

        $query = Shop::with('shopType')->where('is_active', true);

        if (!$user->hasRole('super_admin')) {
            if ($user->hasRole('executive') || $user->hasRole('regular')) {
                $assignedIds = $user->getAssignedShopIds();
                if (!empty($assignedIds)) {
                    $query->whereIn('id', $assignedIds);
                } else {
                    return response()->json([
                        'success' => true,
                        'data' => [],
                    ]);
                }
            } else {
                $query->where('id', $user->shop_id);
            }
        }

        $shops = $query->get()->map(function ($shop) {
            return [
                'id' => $shop->id,
                'name' => $shop->name,
                'slug' => $shop->slug,
                'email' => $shop->email,
                'phone' => $shop->phone,
                'address' => $shop->address,
                'logo' => $shop->logo,
                'is_active' => $shop->is_active,
                'shop_type' => $shop->shopType ? [
                    'id' => $shop->shopType->id,
                    'name' => $shop->shopType->name,
                    'slug' => $shop->shopType->slug,
                ] : null,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $shops,
        ]);
    }

    public function store(Request $request)
    {
        try {
            Log::info('📤 Store shop request received:', $request->all());
            
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'shop_type_id' => 'required|exists:shop_types,id',
                'email' => 'nullable|email',
                'phone' => 'nullable|string|max:50',
                'address' => 'nullable|string',
                'owner_id' => 'nullable|exists:users,id',
                'is_active' => 'boolean',
                'business_type' => 'nullable|string|max:100',
                'currency' => 'nullable|string|max:10',
            ]);

            if ($validator->fails()) {
                Log::error('❌ Validation failed:', $validator->errors()->toArray());
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors(),
                ], 422);
            }

            $slug = Str::slug($request->name);
            $originalSlug = $slug;
            $counter = 1;
            while (Shop::where('slug', $slug)->exists()) {
                $slug = $originalSlug . '-' . $counter;
                $counter++;
            }

            $shopData = [
                'name' => $request->name,
                'slug' => $slug,
                'shop_type_id' => $request->shop_type_id,
                'email' => $request->email ?? null,
                'phone' => $request->phone ?? null,
                'address' => $request->address ?? null,
                'owner_id' => $request->owner_id ?? null,
                'is_active' => $request->is_active ?? true,
                'business_type' => $request->business_type ?? 'retail',
                'currency' => $request->currency ?? 'PKR',
                'timezone' => 'Asia/Karachi',
                'city' => $request->city ?? null,
                'country' => $request->country ?? null,
                'tax_number' => $request->tax_number ?? null,
            ];

            Log::info('📝 Creating shop with data:', $shopData);

            $shop = Shop::create($shopData);

            Log::info('✅ Shop created successfully:', ['id' => $shop->id, 'slug' => $shop->slug]);

            return response()->json([
                'success' => true,
                'message' => 'Shop created successfully',
                'data' => $shop->load(['shopType', 'owner']),
            ], 201);

        } catch (QueryException $e) {
            Log::error('❌ Database error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ], 500);
        } catch (\Exception $e) {
            Log::error('❌ Shop store error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error creating shop: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * ✅ FIXED: Display the specified shop with all relationships
     */
    public function show(Request $request, $id)
    {
        try {
            $shop = Shop::with([
                'shopType', 
                'owner', 
                'users',
                'features',
                'shopAssignments',           // ✅ Added
                'shopAssignments.user',      // ✅ Added - loads user data
                'shopAssignments.role',      // ✅ Added - loads role data
            ])
            ->withCount('users')
            ->find($id);

            if (!$shop) {
                return response()->json([
                    'success' => false,
                    'message' => 'Shop not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $shop,
            ]);
        } catch (\Exception $e) {
            Log::error('Shop show error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $shop = Shop::findOrFail($id);

            $validator = Validator::make($request->all(), [
                'name' => 'sometimes|string|max:255',
                'shop_type_id' => 'sometimes|exists:shop_types,id',
                'email' => 'nullable|email|unique:shops,email,' . $id,
                'phone' => 'nullable|string|max:50',
                'address' => 'nullable|string',
                'owner_id' => 'nullable|exists:users,id',
                'is_active' => 'boolean',
                'business_type' => 'nullable|string|max:100',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors(),
                ], 422);
            }

            $data = $request->only(['name', 'shop_type_id', 'email', 'phone', 'address', 'owner_id', 'is_active', 'business_type']);
            
            if (isset($data['name'])) {
                $data['slug'] = Str::slug($data['name']);
                $originalSlug = $data['slug'];
                $counter = 1;
                while (Shop::where('slug', $data['slug'])->where('id', '!=', $id)->exists()) {
                    $data['slug'] = $originalSlug . '-' . $counter;
                    $counter++;
                }
            }

            $shop->update($data);

            return response()->json([
                'success' => true,
                'message' => 'Shop updated successfully',
                'data' => $shop->load(['shopType', 'owner']),
            ]);
        } catch (\Exception $e) {
            Log::error('Shop update error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy(Request $request, $id)
    {
        try {
            $shop = Shop::findOrFail($id);

            if ($shop->users()->count() > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete shop with users. Reassign or delete users first.',
                ], 422);
            }

            // ✅ Detach shop assignments before deleting
            $shop->shopAssignments()->delete();

            $shop->delete();

            return response()->json([
                'success' => true,
                'message' => 'Shop deleted successfully',
            ]);
        } catch (\Exception $e) {
            Log::error('Shop delete error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function toggleStatus(Request $request, $id)
    {
        try {
            $shop = Shop::findOrFail($id);
            $shop->update(['is_active' => !$shop->is_active]);

            return response()->json([
                'success' => true,
                'message' => 'Shop status toggled successfully',
                'data' => $shop,
            ]);
        } catch (\Exception $e) {
            Log::error('Shop toggle status error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // ============================================================
    // LOGO UPLOAD METHODS
    // ============================================================

    public function uploadLogo(Request $request, $id)
    {
        try {
            $shop = Shop::findOrFail($id);
            
            $validator = Validator::make($request->all(), [
                'logo' => 'required|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors(),
                ], 422);
            }

            $file = $request->file('logo');
            
            if ($shop->logo && Storage::disk('public')->exists($shop->logo)) {
                Storage::disk('public')->delete($shop->logo);
            }

            $filename = 'shop-' . $shop->id . '-' . time() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('shops/logos', $filename, 'public');

            $shop->update(['logo' => $path]);

            return response()->json([
                'success' => true,
                'message' => 'Logo uploaded successfully',
                'data' => [
                    'logo' => $path,
                    'logo_url' => asset('storage/' . $path),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Logo upload error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function removeLogo(Request $request, $id)
    {
        try {
            $shop = Shop::findOrFail($id);
            
            if ($shop->logo && Storage::disk('public')->exists($shop->logo)) {
                Storage::disk('public')->delete($shop->logo);
            }
            
            $shop->update(['logo' => null]);

            return response()->json([
                'success' => true,
                'message' => 'Logo removed successfully',
            ]);
        } catch (\Exception $e) {
            Log::error('Logo remove error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}