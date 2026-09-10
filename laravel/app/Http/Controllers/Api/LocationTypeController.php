<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LocationType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LocationTypeController extends Controller
{
    /**
     * Display a listing of location types.
     */
    public function index(Request $request)
    {
        $query = LocationType::query();

        if ($request->active_only) {
            $query->where('is_active', true);
        }

        $types = $query->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => $types,
        ]);
    }

    /**
     * Store a newly created location type.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'slug' => 'required|string|unique:location_types,slug|max:255',
            'icon' => 'nullable|string',
            'color' => 'nullable|string',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $type = LocationType::create([
            'name' => $request->name,
            'slug' => $request->slug,
            'icon' => $request->icon,
            'color' => $request->color,
            'description' => $request->description,
            'is_active' => $request->is_active ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Location type created successfully',
            'data' => $type,
        ], 201);
    }

    /**
     * Display the specified location type.
     */
    public function show($id)
    {
        $type = LocationType::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $type,
        ]);
    }

    /**
     * Update the specified location type.
     */
    public function update(Request $request, $id)
    {
        $type = LocationType::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'slug' => 'sometimes|string|unique:location_types,slug,' . $id . '|max:255',
            'icon' => 'nullable|string',
            'color' => 'nullable|string',
            'description' => 'nullable|string',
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
        if ($request->has('icon')) $data['icon'] = $request->icon;
        if ($request->has('color')) $data['color'] = $request->color;
        if ($request->has('description')) $data['description'] = $request->description;
        if ($request->has('is_active')) $data['is_active'] = $request->is_active;

        $type->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Location type updated successfully',
            'data' => $type,
        ]);
    }

    /**
     * Remove the specified location type.
     */
    public function destroy($id)
    {
        $type = LocationType::findOrFail($id);

        // Check if location type is in use
        if ($type->locations()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete location type that is in use',
            ], 422);
        }

        $type->delete();

        return response()->json([
            'success' => true,
            'message' => 'Location type deleted successfully',
        ]);
    }
}