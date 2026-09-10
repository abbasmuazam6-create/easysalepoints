<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class PermissionController extends Controller
{
public function index(Request $request)
{
    try {
        $permissions = Permission::query()
            ->when($request->has('active') && $request->active == 'true', function ($query) {
                return $query->where('is_active', true);
            })
            ->when($request->group, function ($query, $group) {
                return $query->where('group', $group);
            })
            ->when($request->search, function ($query, $search) {
                return $query->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('slug', 'LIKE', "%{$search}%");
            })
            ->orderByRaw("CASE WHEN \"group\" IS NULL THEN 1 ELSE 0 END, \"group\" ASC, \"name\" ASC")
            ->get();

        return response()->json([
            'success' => true,
            'data' => $permissions,
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 500);
    }
}
    public function groups(Request $request)
    {
        try {
            $groups = Permission::select('group')
                ->distinct()
                ->whereNotNull('group')
                ->orderBy('group')
                ->pluck('group');

            return response()->json([
                'success' => true,
                'data' => $groups,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            $permission = Permission::findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $permission,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:permissions',
                'slug' => 'nullable|string|unique:permissions,slug',
                'group' => 'nullable|string|max:100',
                'icon' => 'nullable|string|max:50',
                'description' => 'nullable|string',
                'is_active' => 'boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors(),
                ], 422);
            }

            $slug = $request->slug ?? Str::slug($request->name, '.');

            $permission = Permission::create([
                'name' => $request->name,
                'slug' => $slug,
                'group' => $request->group,
                'icon' => $request->icon,
                'description' => $request->description,
                'is_active' => $request->is_active ?? true,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Permission created successfully',
                'data' => $permission,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $permission = Permission::findOrFail($id);

            $validator = Validator::make($request->all(), [
                'name' => 'sometimes|string|max:255|unique:permissions,name,' . $id,
                'slug' => 'sometimes|string|unique:permissions,slug,' . $id,
                'group' => 'nullable|string|max:100',
                'icon' => 'nullable|string|max:50',
                'description' => 'nullable|string',
                'is_active' => 'boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors(),
                ], 422);
            }

            $data = $request->only(['name', 'group', 'icon', 'description', 'is_active']);
            if ($request->has('slug')) {
                $data['slug'] = $request->slug;
            }

            $permission->update($data);

            return response()->json([
                'success' => true,
                'message' => 'Permission updated successfully',
                'data' => $permission,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $permission = Permission::findOrFail($id);

            // Check if permission is assigned to any role
            if ($permission->roles()->count() > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete permission assigned to roles',
                ], 422);
            }

            $permission->delete();

            return response()->json([
                'success' => true,
                'message' => 'Permission deleted successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}