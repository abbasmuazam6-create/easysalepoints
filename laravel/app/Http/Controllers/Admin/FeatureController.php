<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Feature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class FeatureController extends Controller
{
    public function index(Request $request)
    {
        $features = Feature::when($request->search, function ($query, $search) {
                return $query->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('slug', 'LIKE', "%{$search}%");
            })
            ->when($request->is_active !== null, function ($query) use ($request) {
                return $query->where('is_active', $request->is_active);
            })
            ->orderBy('name')
            ->paginate($request->per_page ?? 20);

        return response()->json([
            'success' => true,
            'data' => $features,
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:features,name',
            'description' => 'nullable|string',
            'icon' => 'nullable|string|max:100',
            'config' => 'nullable|array',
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
            'slug' => Str::slug($request->slug ?: $request->name),
            'icon' => $request->icon,
            'description' => $request->description,
            'config' => $request->config ?? [],
            'is_active' => $request->is_active ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Feature created successfully',
            'data' => $feature,
        ], 201);
    }

    public function show(Request $request, $id)
    {
        $feature = Feature::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $feature,
        ]);
    }

    public function update(Request $request, $id)
    {
        $feature = Feature::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255|unique:features,name,' . $id,
            'description' => 'nullable|string',
            'icon' => 'nullable|string|max:100',
            'config' => 'nullable|array',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        // Slug stays as created: features are checked by slug, so a rename must not break them.
        $data = $request->only(['name', 'icon', 'description', 'config', 'is_active']);

        $feature->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Feature updated successfully',
            'data' => $feature,
        ]);
    }

    public function destroy(Request $request, $id)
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
}