<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Role;
use App\Models\ShopUserAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(Request $request)
    {
        try {
            $query = User::withoutGlobalScope('shop')
                ->with('shop', 'roles', 'assignedShops')
                ->select('users.*');

            if ($request->search) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('users.name', 'LIKE', "%{$search}%")
                        ->orWhere('users.email', 'LIKE', "%{$search}%");
                });
            }

            if ($request->role) {
                $query->whereHas('roles', function ($q) use ($request) {
                    $q->where('slug', $request->role);
                });
            }

            if ($request->shop_id) {
                $query->whereHas('assignedShops', function ($q) use ($request) {
                    $q->where('shop_id', $request->shop_id);
                });
            }

            if ($request->has('is_active')) {
                $query->where('is_active', $request->is_active);
            }

            $users = $query->orderBy('created_at', 'desc')
                ->paginate($request->per_page ?? 20);

            return response()->json([
                'success' => true,
                'data' => $users,
            ]);
        } catch (\Exception $e) {
            \Log::error('User index error:', ['message' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            \Log::info('📝 Creating user:', $request->all());

            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'password' => 'required|string|min:6',
                'phone' => 'nullable|string|max:50',
                'role' => 'required|in:super_admin,executive,regular',
                'is_active' => 'boolean',
            ]);

            if ($validator->fails()) {
                \Log::error('❌ Validation failed:', $validator->errors()->toArray());
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors(),
                ], 422);
            }

            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'phone' => $request->phone,
                'shop_id' => null,
                'is_active' => $request->is_active ?? true,
            ]);

            $role = Role::where('slug', $request->role)->first();
            if ($role) {
                $user->roles()->attach($role->id);
                \Log::info('✅ Base role assigned:', ['role' => $role->slug]);
            }

            \Log::info('✅ User created:', ['id' => $user->id, 'email' => $user->email]);

            return response()->json([
                'success' => true,
                'message' => 'User created successfully. Assign shops from the Shop Detail page.',
                'data' => $user->load('shop', 'roles', 'assignedShops'),
            ], 201);
        } catch (\Exception $e) {
            \Log::error('❌ User creation error:', ['message' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function show(Request $request, $id)
    {
        try {
            $user = User::withoutGlobalScope('shop')
                ->with('shop', 'roles', 'assignedShops', 'shopAssignments.role')
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $user,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 404);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $user = User::withoutGlobalScope('shop')->findOrFail($id);

            $validator = Validator::make($request->all(), [
                'name' => 'sometimes|string|max:255',
                'email' => 'sometimes|email|unique:users,email,' . $id,
                'password' => 'nullable|string|min:6',
                'phone' => 'nullable|string|max:50',
                'role' => 'sometimes|in:super_admin,executive,regular',
                'is_active' => 'boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors(),
                ], 422);
            }

            $currentRole = $user->roles()->first()?->slug;

            $data = $request->only(['name', 'email', 'phone', 'is_active']);

            if ($request->filled('password')) {
                $data['password'] = Hash::make($request->password);
            }
            $user->update($data);

            if ($request->has('role') && $request->role !== $currentRole) {
                $role = Role::where('slug', $request->role)->first();
                if ($role) {
                    $user->roles()->sync([$role->id]);
                    \Log::info('✅ Role updated:', ['role' => $role->slug]);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'User updated successfully',
                'data' => $user->load('shop', 'roles', 'assignedShops'),
            ]);
        } catch (\Exception $e) {
            \Log::error('❌ User update error:', ['message' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy(Request $request, $id)
    {
        try {
            $user = User::withoutGlobalScope('shop')->findOrFail($id);

            if ($user->hasRole('super_admin')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete Super Admin user',
                ], 422);
            }

            $user->roles()->detach();
            $user->shopAssignments()->delete();
            $user->delete();

            return response()->json([
                'success' => true,
                'message' => 'User deleted successfully',
            ]);
        } catch (\Exception $e) {
            \Log::error('❌ User delete error:', ['message' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all roles for dropdown
     */
    public function roles(Request $request)
    {
        try {
            $roles = Role::where('is_active', true)
                ->whereIn('slug', ['super_admin', 'executive', 'regular'])
                ->orderBy('name')
                ->get(['id', 'slug', 'name']);

            return response()->json([
                'success' => true,
                'data' => $roles,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get shop-specific roles for dropdown
     */
    public function shopRoles(Request $request)
    {
        try {
            $roles = Role::where('is_active', true)
                ->whereNotIn('slug', ['super_admin', 'executive', 'regular'])
                ->orderBy('name')
                ->get(['id', 'slug', 'name']);

            return response()->json([
                'success' => true,
                'data' => $roles,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * ✅ ASSIGN SHOP - FIXED: Sets shop_id on user
     */
    public function assignShop(Request $request, $id)
    {
        try {
            $user = User::findOrFail($id);

            $validator = Validator::make($request->all(), [
                'shop_id' => 'required|exists:shops,id',
                'role_id' => 'required|exists:roles,id',
                'is_active' => 'boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors(),
                ], 422);
            }

            $isActive = $request->is_active ?? true;

            // ✅ Check if assignment already exists
            $existing = ShopUserAssignment::where('user_id', $user->id)
                ->where('shop_id', $request->shop_id)
                ->first();

            if ($existing) {
                $existing->update([
                    'role_id' => $request->role_id,
                    'is_active' => $isActive,
                ]);
                $message = 'Shop assignment updated';
            } else {
                $assignment = ShopUserAssignment::create([
                    'user_id' => $user->id,
                    'shop_id' => $request->shop_id,
                    'role_id' => $request->role_id,
                    'is_active' => $isActive,
                ]);
                $message = 'Shop assigned successfully';
            }

            // ✅ FIX: Set shop_id on the user
            if ($isActive) {
                $user->shop_id = $request->shop_id;
            } else {
                // If inactive, find another active assignment
                $otherActive = ShopUserAssignment::where('user_id', $user->id)
                    ->where('shop_id', '!=', $request->shop_id)
                    ->where('is_active', true)
                    ->first();
                $user->shop_id = $otherActive ? $otherActive->shop_id : null;
            }
            $user->save();

            // ✅ Clear cache
            $user->assignedShopIdsCache = null;

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $user->load('assignedShops', 'shopAssignments.role'),
            ]);
        } catch (\Exception $e) {
            \Log::error('❌ Assign shop error:', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * ✅ REMOVE SHOP - FIXED: Clears shop_id
     */
    public function removeShop(Request $request, $id, $shopId)
    {
        try {
            $user = User::findOrFail($id);

            $assignment = ShopUserAssignment::where('user_id', $user->id)
                ->where('shop_id', $shopId)
                ->first();

            if (!$assignment) {
                return response()->json([
                    'success' => false,
                    'message' => 'Assignment not found',
                ], 404);
            }

            $assignment->delete();

            // ✅ FIX: Clear shop_id if it matches
            if ($user->shop_id == $shopId) {
                $otherActive = ShopUserAssignment::where('user_id', $user->id)
                    ->where('shop_id', '!=', $shopId)
                    ->where('is_active', true)
                    ->first();
                $user->shop_id = $otherActive ? $otherActive->shop_id : null;
                $user->save();
            }

            return response()->json([
                'success' => true,
                'message' => 'Shop assignment removed',
                'data' => $user->load('assignedShops', 'shopAssignments.role'),
            ]);
        } catch (\Exception $e) {
            \Log::error('❌ Remove shop error:', ['message' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * ✅ TOGGLE SHOP - FIXED: Updates shop_id
     */
    public function toggleShop(Request $request, $id, $shopId)
    {
        try {
            $user = User::findOrFail($id);

            $assignment = ShopUserAssignment::where('user_id', $user->id)
                ->where('shop_id', $shopId)
                ->first();

            if (!$assignment) {
                return response()->json([
                    'success' => false,
                    'message' => 'Assignment not found',
                ], 404);
            }

            $assignment->is_active = !$assignment->is_active;
            $assignment->save();

            // ✅ FIX: Update user's shop_id
            if ($assignment->is_active) {
                $user->shop_id = $shopId;
            } else {
                if ($user->shop_id == $shopId) {
                    $otherActive = ShopUserAssignment::where('user_id', $user->id)
                        ->where('shop_id', '!=', $shopId)
                        ->where('is_active', true)
                        ->first();
                    $user->shop_id = $otherActive ? $otherActive->shop_id : null;
                }
            }
            $user->save();

            return response()->json([
                'success' => true,
                'message' => 'Assignment status toggled',
                'data' => $user->load('assignedShops', 'shopAssignments.role'),
            ]);
        } catch (\Exception $e) {
            \Log::error('❌ Toggle shop error:', ['message' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}