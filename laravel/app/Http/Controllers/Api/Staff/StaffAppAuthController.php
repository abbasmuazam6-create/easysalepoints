<?php

namespace App\Http\Controllers\Api\Staff;

use App\Http\Controllers\Controller;
use App\Models\Staff\StaffMember;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

/**
 * Login for the future staff / rider mobile app (username + password).
 * Separate from the web login: POST /api/login (email) is not changed.
 */
class StaffAppAuthController extends Controller
{
    public function login(Request $request)
    {
        $v = Validator::make($request->all(), [
            'username' => 'required|string|max:60',
            'password' => 'required|string|max:100',
            'device_name' => 'nullable|string|max:100',
        ]);
        if ($v->fails()) {
            return response()->json(['success' => false, 'errors' => $v->errors()], 422);
        }

        $user = User::where('username', strtolower($request->username))->first();
        if (!$user || !Hash::check($request->password, $user->password) || !$user->is_active) {
            return response()->json(['success' => false, 'message' => 'Invalid username or password'], 401);
        }

        $member = StaffMember::withoutGlobalScopes()->where('user_id', $user->id)->whereNull('deleted_at')->first();
        if (!$member || !$member->is_active) {
            return response()->json(['success' => false, 'message' => 'This staff account is not active'], 403);
        }

        $token = $user->createToken('staff-app:' . ($request->device_name ?: 'mobile'))->plainTextToken;
        $user->forceFill(['last_login_at' => now()])->save();

        return response()->json([
            'success' => true,
            'data' => ['token' => $token] + $this->profile($user, $member),
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user();
        $member = StaffMember::withoutGlobalScopes()->where('user_id', $user->id)->whereNull('deleted_at')->first();
        if (!$member) {
            return response()->json(['success' => false, 'message' => 'Not a staff account'], 403);
        }

        return response()->json(['success' => true, 'data' => $this->profile($user, $member)]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['success' => true, 'message' => 'Logged out']);
    }

    protected function profile(User $user, StaffMember $member): array
    {
        $member->loadMissing('type:id,name,slug');
        $shop = \App\Models\Shop::find($member->shop_id);

        return [
            'staff' => [
                'id' => $member->id,
                'name' => $member->name,
                'phone' => $member->phone,
                'type' => $member->type?->name,
                'type_slug' => $member->type?->slug,
            ],
            'user' => ['id' => $user->id, 'username' => $user->username, 'name' => $user->name],
            'shop' => $shop ? ['id' => $shop->id, 'name' => $shop->name] : null,
            'permissions' => $user->getShopRole($member->shop_id)?->permissions()->where('is_active', true)->pluck('slug')->all() ?? [],
        ];
    }
}
