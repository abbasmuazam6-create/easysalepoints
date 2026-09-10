<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 
        'slug', 
        'description', 
        'is_system', 
        'is_active',
        'visible_shop_ids',  // ✅ ADDED
    ];

    protected $casts = [
        'is_system' => 'boolean',
        'is_active' => 'boolean',
        'visible_shop_ids' => 'array',  // ✅ ADDED - auto converts JSON to array
    ];

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permission');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_role');
    }

    // ✅ NEW: Get visible shop IDs as array
    public function getVisibleShopIdsAttribute($value)
    {
        if (empty($value)) {
            return [];
        }
        
        $ids = is_array($value) ? $value : json_decode($value, true);
        return $ids ?? [];
    }

    // ✅ NEW: Set visible shop IDs
    public function setVisibleShopIdsAttribute($value)
    {
        if (empty($value)) {
            $this->attributes['visible_shop_ids'] = null;
            return;
        }
        
        $this->attributes['visible_shop_ids'] = is_array($value) 
            ? json_encode($value) 
            : $value;
    }

    // ✅ NEW: Check if a shop is visible to this role
    public function isShopVisible($shopId): bool
    {
        // If no visible_shop_ids set, show all shops
        $visibleIds = $this->visible_shop_ids;
        
        if (empty($visibleIds)) {
            return true;
        }
        
        return in_array((int)$shopId, $visibleIds);
    }

    // ✅ NEW: Get all visible shops (as Collection)
    public function visibleShops()
    {
        $ids = $this->visible_shop_ids;
        
        if (empty($ids)) {
            return Shop::where('is_active', true)->get();
        }
        
        return Shop::whereIn('id', $ids)->where('is_active', true)->get();
    }

    // ✅ NEW: Scope for active roles only
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // ✅ NEW: Scope for system roles only
    public function scopeSystem($query)
    {
        return $query->where('is_system', true);
    }
}