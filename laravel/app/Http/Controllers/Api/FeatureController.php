<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Feature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FeatureController extends Controller
{
    /**
     * Display a listing of all features.
     */
    public function index(Request $request)
    {
        $query = Feature::query();

        if ($request->active_only) {
            $query->where('is_active', true);
        }

        if ($request->search) {
            $query->where('name', 'LIKE', "%{$request->search}%")
                  ->orWhere('slug', 'LIKE', "%{$request->search}%");
        }

        $features = $query->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => $features,
        ]);
    }

    /**
     * Store a newly created feature.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'slug' => 'required|string|unique:features,slug|max:255',
            'description' => 'nullable|string',
            'icon' => 'nullable|string',
            'config' => 'nullable|json',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $feature = Feature::create([
            'name' => $request->name,
            'slug' => $request->slug,
            'description' => $request->description,
            'icon' => $request->icon,
            'config' => $request->config ? json_decode($request->config, true) : null,
            'is_active' => $request->is_active ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Feature created successfully',
            'data' => $feature,
        ], 201);
    }

    /**
     * Display the specified feature.
     */
    public function show($id)
    {
        $feature = Feature::with('shops')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $feature,
        ]);
    }

    /**
     * Update the specified feature.
     */
    public function update(Request $request, $id)
    {
        $feature = Feature::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'slug' => 'sometimes|string|unique:features,slug,' . $id . '|max:255',
            'description' => 'nullable|string',
            'icon' => 'nullable|string',
            'config' => 'nullable|json',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = [];
        if ($request->has('name')) $data['name'] = $request->name;
        if ($request->has('slug')) $data['slug'] = $request->slug;
        if ($request->has('description')) $data['description'] = $request->description;
        if ($request->has('icon')) $data['icon'] = $request->icon;
        if ($request->has('config')) {
            $data['config'] = $request->config ? json_decode($request->config, true) : null;
        }
        if ($request->has('is_active')) $data['is_active'] = $request->is_active;

        $feature->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Feature updated successfully',
            'data' => $feature,
        ]);
    }

    /**
     * Remove the specified feature.
     */
    public function destroy($id)
    {
        $feature = Feature::findOrFail($id);

        // Check if feature is in use
        if ($feature->shops()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete feature that is assigned to shops',
            ], 422);
        }

        $feature->delete();

        return response()->json([
            'success' => true,
            'message' => 'Feature deleted successfully',
        ]);
    }

    /**
     * Get features for a specific shop.
     */
    public function shopFeatures(Request $request)
    {
        $shop = $request->user()->shop;

        $features = Feature::whereHas('shops', function ($query) use ($shop) {
            $query->where('shop_id', $shop->id)
                  ->where('shop_features.is_enabled', true);
        })->orWhere('is_active', true)->get();

        return response()->json([
            'success' => true,
            'data' => $features,
        ]);
    }

    /**
     * Assign features to a shop.
     */
    public function assignToShop(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'shop_id' => 'required|exists:shops,id',
            'features' => 'required|array',
            'features.*.id' => 'required|exists:features,id',
            'features.*.enabled' => 'boolean',
            'features.*.config' => 'nullable|json',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $shop = \App\Models\Shop::findOrFail($request->shop_id);

        $assigned = [];
        foreach ($request->features as $featureData) {
            $shop->features()->syncWithoutDetaching([
                $featureData['id'] => [
                    'is_enabled' => $featureData['enabled'] ?? true,
                    'config' => $featureData['config'] ?? null,
                ]
            ]);
            $assigned[] = $featureData['id'];
        }

        return response()->json([
            'success' => true,
            'message' => 'Features assigned to shop successfully',
            'data' => $shop->features,
        ]);
    }
}