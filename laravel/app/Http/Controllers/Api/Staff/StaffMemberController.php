<?php

namespace App\Http\Controllers\Api\Staff;

use App\Models\Role;
use App\Models\ShopUserAssignment;
use App\Models\Staff\StaffMember;
use App\Models\Staff\StaffType;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Staff list + staff types. Works for any shop type (general module).
 * A staff member may get a login account (username + password) for the future staff / rider app.
 */
class StaffMemberController extends StaffBaseController
{
    /** Default staff types, inserted once per shop the first time the list is opened. */
    public const DEFAULT_TYPES = [
        ['Manager', 'manager'],
        ['Cashier', 'cashier'],
        ['Waiter', 'waiter'],
        ['Rider', 'rider'],
        ['Cook / Kitchen', 'kitchen'],
        ['Helper / Cleaner', null],
    ];

    // ============================================================
    // STAFF TYPES
    // ============================================================
    public function types(Request $request)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        if (!StaffType::where('shop_id', $shop->id)->exists()) {
            foreach (self::DEFAULT_TYPES as $i => [$name, $roleSlug]) {
                StaffType::create([
                    'shop_id' => $shop->id,
                    'name' => $name,
                    'slug' => Str::slug($name),
                    'role_id' => $roleSlug ? Role::where('slug', $roleSlug)->value('id') : null,
                    'sort_order' => $i,
                    'is_active' => true,
                ]);
            }
        }

        $types = StaffType::where('shop_id', $shop->id)->with('role:id,name,slug')
            ->orderBy('sort_order')->orderBy('name')->get();

        return $this->ok($types);
    }

    public function roles()
    {
        // Roles a staff login may get (never super_admin / executive)
        $roles = Role::where('is_active', true)
            ->whereNotIn('slug', ['super_admin', 'executive', 'regular'])
            ->orderBy('name')->get(['id', 'name', 'slug']);

        return $this->ok($roles);
    }

    public function storeType(Request $request)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $v = Validator::make($request->all(), [
            'name' => 'required|string|max:60',
            'role_id' => 'nullable|integer|exists:roles,id',
            'is_active' => 'nullable|boolean',
        ]);
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());

        $slug = Str::slug($request->name);
        if (StaffType::where('shop_id', $shop->id)->where('slug', $slug)->exists()) {
            return $this->fail('This staff type already exists.');
        }
        if ($request->role_id && !$this->isAllowedRole((int) $request->role_id)) {
            return $this->fail('This role cannot be given to staff.');
        }

        $type = StaffType::create([
            'shop_id' => $shop->id,
            'name' => $request->name,
            'slug' => $slug,
            'role_id' => $request->role_id,
            'sort_order' => StaffType::where('shop_id', $shop->id)->count(),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return $this->ok($type->load('role:id,name,slug'), 'Staff type added', 201);
    }

    public function updateType(Request $request, $id)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $type = StaffType::where('shop_id', $shop->id)->findOrFail($id);
        $v = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:60',
            'role_id' => 'nullable|integer|exists:roles,id',
            'is_active' => 'nullable|boolean',
        ]);
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());
        if ($request->role_id && !$this->isAllowedRole((int) $request->role_id)) {
            return $this->fail('This role cannot be given to staff.');
        }

        $data = $request->only(['name', 'role_id']);
        if ($request->has('is_active')) $data['is_active'] = $request->boolean('is_active');
        $type->update($data); // slug is kept stable on rename

        return $this->ok($type->fresh()->load('role:id,name,slug'), 'Staff type updated');
    }

    public function destroyType(Request $request, $id)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $type = StaffType::where('shop_id', $shop->id)->findOrFail($id);
        if (StaffMember::where('shop_id', $shop->id)->where('staff_type_id', $type->id)->exists()) {
            return $this->fail('Staff members use this type. Change their type first, or mark the type inactive.');
        }
        $type->delete();
        return $this->ok(null, 'Staff type deleted');
    }

    // ============================================================
    // STAFF MEMBERS
    // ============================================================
    public function index(Request $request)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $q = StaffMember::where('shop_id', $shop->id)->with(['type:id,name,slug', 'user:id,username,is_active']);
        if ($request->filled('staff_type_id')) $q->where('staff_type_id', $request->staff_type_id);
        if ($request->filled('active')) $q->where('is_active', $request->boolean('active'));
        if ($request->filled('search')) {
            $s = $request->search;
            $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")->orWhere('cnic', 'like', "%{$s}%"));
        }

        $rows = $q->orderBy('name')->get()->map(fn ($m) => $this->present($m));
        return $this->ok($rows);
    }

    public function store(Request $request)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $v = Validator::make($request->all(), $this->rules($shop->id, null));
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());

        $member = DB::transaction(function () use ($request, $shop) {
            $member = StaffMember::create(array_merge($this->memberData($request), ['shop_id' => $shop->id]));
            $this->syncLogin($member, $request, $shop->id);
            return $member;
        });

        return $this->ok($this->present($member->fresh(['type', 'user'])), 'Staff member added', 201);
    }

    public function update(Request $request, $id)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $member = StaffMember::where('shop_id', $shop->id)->findOrFail($id);
        $v = Validator::make($request->all(), $this->rules($shop->id, $member));
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());

        DB::transaction(function () use ($request, $member, $shop) {
            $member->update($this->memberData($request));
            $this->syncLogin($member, $request, $shop->id);
        });

        return $this->ok($this->present($member->fresh(['type', 'user'])), 'Staff member updated');
    }

    public function destroy(Request $request, $id)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $member = StaffMember::where('shop_id', $shop->id)->findOrFail($id);
        DB::transaction(function () use ($member) {
            if ($member->user_id) {
                User::where('id', $member->user_id)->update(['is_active' => false]); // login disabled, history kept
            }
            $member->update(['is_active' => false]);
            $member->delete(); // soft delete: payslips and attendance history stay
        });

        return $this->ok(null, 'Staff member removed');
    }

    public function uploadPhoto(Request $request, $id)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $member = StaffMember::where('shop_id', $shop->id)->findOrFail($id);
        $v = Validator::make($request->all(), ['photo' => 'required|file|mimes:jpg,jpeg,png,webp|max:3072']);
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());

        $path = $request->file('photo')->store("staff/{$shop->id}", 'public');
        if ($member->photo && Storage::disk('public')->exists($member->photo)) {
            Storage::disk('public')->delete($member->photo);
        }
        $member->update(['photo' => $path]);

        return $this->ok($this->present($member->fresh(['type', 'user'])), 'Photo uploaded');
    }

    // ============================================================
    // HELPERS
    // ============================================================
    protected function rules(int $shopId, ?StaffMember $member): array
    {
        $userId = $member?->user_id;

        return [
            'name' => ($member ? 'sometimes|' : '') . 'required|string|max:150',
            'father_name' => 'nullable|string|max:150',
            'staff_type_id' => ['nullable', 'integer', Rule::exists('staff_types', 'id')->where('shop_id', $shopId)],
            'phone' => 'nullable|string|max:30',
            'cnic' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'joining_date' => 'nullable|date',
            'monthly_salary' => 'nullable|numeric|min:0|max:99999999',
            'is_active' => 'nullable|boolean',
            'notes' => 'nullable|string|max:1000',
            // Login for the staff app
            'app_login' => 'nullable|boolean',
            'username' => ['nullable', 'required_if:app_login,true,1', 'string', 'min:3', 'max:60', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($userId)],
            'password' => [$userId ? 'nullable' : 'required_if:app_login,true,1', 'nullable', 'string', 'min:6', 'max:100'],
        ];
    }

    protected function memberData(Request $request): array
    {
        $data = $request->only(['name', 'father_name', 'staff_type_id', 'phone', 'cnic', 'address', 'joining_date', 'monthly_salary', 'notes']);
        if ($request->has('is_active')) $data['is_active'] = $request->boolean('is_active');
        if (array_key_exists('monthly_salary', $data) && $data['monthly_salary'] === null) unset($data['monthly_salary']);
        return $data;
    }

    /**
     * Create / update / disable the login account of a staff member.
     * The account is a normal user (base role "regular") assigned ONLY to this shop,
     * with the role of the staff type. It never gets admin rights.
     */
    protected function syncLogin(StaffMember $member, Request $request, int $shopId): void
    {
        if (!$request->has('app_login')) {
            if ($member->user_id) {
                User::where('id', $member->user_id)->update(['is_active' => (bool) $member->is_active]);
            }
            return;
        }

        $wantsLogin = $request->boolean('app_login');
        $user = $member->user_id ? User::find($member->user_id) : null;

        if (!$wantsLogin) {
            if ($user) $user->update(['is_active' => false]);
            return;
        }

        $type = $member->staff_type_id ? StaffType::find($member->staff_type_id) : null;
        $roleId = ($type && $type->role_id && $this->isAllowedRole($type->role_id))
            ? $type->role_id
            : Role::where('slug', 'viewer')->value('id');

        if (!$user) {
            $username = strtolower($request->username);
            $user = User::create([
                'name' => $member->name,
                // email is required by the users table; staff log in with username, so use an internal address
                'email' => $username . '.' . $shopId . '@staff.easysalepoints.local',
                'password' => Hash::make($request->password),
                'phone' => $member->phone,
                'shop_id' => $shopId,
                'is_active' => (bool) $member->is_active,
            ]);
            $user->forceFill(['username' => $username])->save();

            $regular = Role::where('slug', 'regular')->value('id');
            if ($regular) $user->roles()->syncWithoutDetaching([$regular]);

            $member->update(['user_id' => $user->id]);
        } else {
            $updates = ['name' => $member->name, 'phone' => $member->phone, 'is_active' => (bool) $member->is_active];
            if ($request->filled('password')) $updates['password'] = Hash::make($request->password);
            $user->update($updates);
            if ($request->filled('username')) $user->forceFill(['username' => strtolower($request->username)])->save();
        }

        if ($roleId) {
            ShopUserAssignment::updateOrCreate(
                ['user_id' => $user->id, 'shop_id' => $shopId],
                ['role_id' => $roleId, 'is_active' => (bool) $member->is_active]
            );
        }
    }

    protected function isAllowedRole(int $roleId): bool
    {
        $slug = Role::where('id', $roleId)->value('slug');
        return $slug && !in_array($slug, ['super_admin', 'executive', 'regular'], true);
    }

    protected function present(StaffMember $m): array
    {
        $arr = $m->toArray();
        $arr['photo_url'] = $m->photo ? Storage::disk('public')->url($m->photo) : null;
        $arr['username'] = $m->user?->username;
        $arr['app_login'] = (bool) ($m->user && $m->user->is_active);
        unset($arr['user']);
        return $arr;
    }
}
