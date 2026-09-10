<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'is_active', 'last_login_at', 'shop_id',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'is_active' => 'boolean',
        'password' => 'hashed',
    ];

    protected ?array $roleSlugsCache = null;
    protected array $shopPermissionSlugsCache = [];
    protected ?array $assignedShopIdsCache = null;

    // ============================================================
    // RELATIONSHIPS
    // ============================================================

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_role');
    }

    public function shopAssignments(): HasMany
    {
        return $this->hasMany(ShopUserAssignment::class);
    }

    public function assignedShops(): BelongsToMany
    {
        return $this->belongsToMany(Shop::class, 'shop_user_assignments')
            ->withPivot('role_id', 'is_active')
            ->withTimestamps();
    }

    public function assignedRoles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'shop_user_assignments', 'user_id', 'role_id')
            ->withPivot('shop_id', 'is_active')
            ->withTimestamps();
    }

    // ============================================================
    // BASE ROLE CHECKS — access-tier only (admin panel gate, shop-list scope).
    // Does NOT determine CRUD permissions — see hasPermission() below.
    // ============================================================

    public function hasRole(string $slug): bool
    {
        return in_array($slug, $this->roleSlugs(), true);
    }

    public function hasAnyRole(array $slugs): bool
    {
        return count(array_intersect($slugs, $this->roleSlugs())) > 0;
    }

    public function isExecutive(): bool
    {
        return $this->hasRole('executive');
    }

    public function isRegular(): bool
    {
        return $this->hasRole('regular');
    }

    // ============================================================
    // PERMISSION CHECKS — gated by the user's PER-SHOP role
    // (shop_admin/manager/cashier/viewer, assigned via Shop Detail),
    // not the base role. Resolves against the current acting shop
    // unless a specific $shopId is passed.
    // ============================================================

public function hasPermission(string $slug, ?int $shopId = null): bool
{
    if ($this->hasRole('super_admin')) {
        return true;
    }

    // Try to get shop_id from request, user, or active assignment
    $shopId = $shopId ?? request()->attributes->get('acting_shop_id') ?? $this->shop_id;

    // ✅ If still null, get from first active assignment
    if (!$shopId) {
        $assignment = $this->shopAssignments()
            ->where('is_active', true)
            ->first();
        
        if ($assignment) {
            $shopId = $assignment->shop_id;
            // Auto-set shop_id on user for future requests
            $this->shop_id = $shopId;
            $this->save();
        }
    }

    if (!$shopId) {
        return false;
    }

    return in_array($slug, $this->shopPermissionSlugs((int) $shopId), true);
}
    protected function shopPermissionSlugs(int $shopId): array
    {
        if (!isset($this->shopPermissionSlugsCache[$shopId])) {
            $role = $this->getShopRole($shopId);

            $this->shopPermissionSlugsCache[$shopId] = $role
                ? $role->permissions()->where('is_active', true)->pluck('slug')->all()
                : [];
        }

        return $this->shopPermissionSlugsCache[$shopId];
    }

    // ============================================================
    // SHOP ACCESS METHODS
    // ============================================================

    public function getAssignedShopIds(): array
    {
        if ($this->assignedShopIdsCache === null) {
            $this->assignedShopIdsCache = $this->assignedShops()
                ->wherePivot('is_active', true)
                ->pluck('shops.id')
                ->toArray();
        }
        return $this->assignedShopIdsCache;
    }

    public function clearShopCache(): void
    {
        $this->assignedShopIdsCache = null;
        $this->shopPermissionSlugsCache = [];
    }

    public function getVisibleShopIds(): array
    {
        if ($this->hasRole('super_admin')) {
            return Shop::where('is_active', true)->pluck('id')->toArray();
        }

        return $this->getAssignedShopIds();
    }

    public function canSeeAllShops(): bool
    {
        return $this->hasRole('super_admin');
    }

    public function canSeeAdminPanel(): bool
    {
        return $this->hasRole('super_admin');
    }

    public function canAccessShop(int $shopId): bool
    {
        if ($this->hasRole('super_admin')) {
            return true;
        }

        return in_array($shopId, $this->getAssignedShopIds());
    }

    public function getShopRole(int $shopId): ?Role
    {
        $assignment = $this->shopAssignments()
            ->where('shop_id', $shopId)
            ->where('is_active', true)
            ->first();

        if ($assignment) {
            return Role::find($assignment->role_id);
        }

        return null;
    }

    public function hasShopRole(int $shopId, string $roleSlug): bool
    {
        $role = $this->getShopRole($shopId);
        return $role && $role->slug === $roleSlug;
    }

    // ============================================================
    // HELPERS
    // ============================================================

    protected function roleSlugs(): array
    {
        if ($this->roleSlugsCache === null) {
            $this->roleSlugsCache = $this->roles()
                ->where('is_active', true)
                ->pluck('slug')
                ->all();
        }
        return $this->roleSlugsCache;
    }
}