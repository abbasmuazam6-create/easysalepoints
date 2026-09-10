<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

    if (!Auth::attempt($request->only('email', 'password'))) {
        return response()->json([
            'success' => false,
            'message' => 'Invalid credentials',
        ], 401);
    }

    $user = Auth::user();
    
    $user->load('shop', 'roles', 'assignedShops', 'shopAssignments.role.permissions');
    
    $token = $user->createToken('auth_token')->plainTextToken;

    return response()->json([
        'success' => true,
        'data' => [
            'token' => $token,
            'user' => $this->formatUserResponse($user),
        ],
    ]);
}

    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'phone' => 'nullable|string|max:50',
        ]);

        if ($validator->fails()) {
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
            'is_active' => true,
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $token,
                'user' => $this->formatUserResponse($user),
            ],
        ]);
    }

public function user(Request $request)
{
    $user = $request->user()->load('shop', 'roles', 'assignedShops', 'shopAssignments.role.permissions');

    return response()->json([
        'success' => true,
        'data' => $this->formatUserResponse($user),
    ]);
}

public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully',
        ]);
    }

    /**
     * Format user response with all required fields
     */
protected function formatUserResponse(User $user): array
{
    // Get permissions from shop assignments
    $shopAssignmentsWithPermissions = $user->shopAssignments->map(function ($assignment) {
        return [
            'id' => $assignment->id,
            'shop_id' => $assignment->shop_id,
            'role_id' => $assignment->role_id,
            'is_active' => $assignment->is_active,
            'role' => $assignment->role ? [
                'id' => $assignment->role->id,
                'name' => $assignment->role->name,
                'slug' => $assignment->role->slug,
                'permissions' => $assignment->role->permissions->map(function ($permission) {
                    return [
                        'id' => $permission->id,
                        'name' => $permission->name,
                        'slug' => $permission->slug,
                        'module' => $permission->module,
                        'action' => $permission->action,
                    ];
                }),
            ] : null,
        ];
    });

    return [
        'id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'phone' => $user->phone,
        'is_active' => $user->is_active,
        'shop_id' => $user->shop_id,
        'roles' => $user->roles->pluck('slug'),
        'assigned_shop_ids' => $user->getAssignedShopIds(),
        'assigned_shops' => $user->assignedShops->map(function ($shop) {
            return [
                'id' => $shop->id,
                'name' => $shop->name,
            ];
        }),
        'shop_assignments' => $shopAssignmentsWithPermissions,
        'shop' => $user->shop ? [
            'id' => $user->shop->id,
            'name' => $user->shop->name,
            'slug' => $user->shop->slug,
        ] : null,
        'created_at' => $user->created_at,
        'updated_at' => $user->updated_at,
    ];
}
}