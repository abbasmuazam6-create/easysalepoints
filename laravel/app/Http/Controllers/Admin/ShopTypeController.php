<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShopType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ShopTypeController extends Controller
{
public function index(Request $request)
{
    try {
        $shopTypes = ShopType::when($request->search, function ($query, $search) {
                return $query->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('slug', 'LIKE', "%{$search}%");
            })
            ->when($request->is_active !== null, function ($query) use ($request) {
                return $query->where('is_active', $request->is_active);
            })
            ->orderBy('name')
            ->get();  // ✅ Use get() not paginate() if no pagination needed

        return response()->json([
            'success' => true,
            'data' => $shopTypes,
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ], 500);
    }
}
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:shop_types,name',
            'description' => 'nullable|string',
            'config' => 'nullable|array',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $shopType = ShopType::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
            'config' => $request->config ?? [],
            'is_active' => $request->is_active ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Shop type created successfully',
            'data' => $shopType,
        ], 201);
    }

    public function show(Request $request, $id)
    {
        $shopType = ShopType::with('shops')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $shopType,
        ]);
    }

    public function update(Request $request, $id)
    {
        $shopType = ShopType::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255|unique:shop_types,name,' . $id,
            'description' => 'nullable|string',
            'config' => 'nullable|array',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $request->only(['name', 'description', 'config', 'is_active']);
        // The slug is set once at creation and never changes: shops and modules are matched by it
        // (e.g. "restaurant", "feed-fodder"), so renaming a type must not break them.
        // Config is merged, so saving the form never wipes keys it does not show.
        if (array_key_exists('config', $data)) {
            $data['config'] = array_replace((array) ($shopType->config ?? []), (array) ($data['config'] ?? []));
        }

        $shopType->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Shop type updated successfully',
            'data' => $shopType,
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $shopType = ShopType::findOrFail($id);

        // Check if shop type is in use
        if ($shopType->shops()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete shop type that is assigned to shops',
            ], 422);
        }

        $shopType->delete();

        return response()->json([
            'success' => true,
            'message' => 'Shop type deleted successfully',
        ]);
    }

    public function assignFeatures(Request $request, $id)
    {
        $shopType = ShopType::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'features' => 'required|array',
            'features.*' => 'required|exists:features,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        // Update config with features
        $config = $shopType->config ?? [];
        $config['features'] = $request->features;
        $shopType->update(['config' => $config]);

        return response()->json([
            'success' => true,
            'message' => 'Features assigned to shop type successfully',
            'data' => $shopType,
        ]);
    }

    public function configure(Request $request, $id)
    {
        $shopType = ShopType::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'config' => 'required|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $shopType->update(['config' => $request->config]);

        return response()->json([
            'success' => true,
            'message' => 'Shop type configured successfully',
            'data' => $shopType,
        ]);
    }
}