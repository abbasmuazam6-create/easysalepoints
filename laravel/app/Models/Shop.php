<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Shop extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 
        'slug', 
        'use_locations',
        'phone', 
        'address',
        'logo', 
        
        'tax_number', 
        'currency', 
        'shop_type_id',
        'is_active', 
        'city', 
        'country', 
        'timezone',
        'license_type', 
        'license_start', 
        'license_expiry',
        'business_type',
        'owner_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'use_locations' => 'boolean',
        'license_start' => 'datetime',
        'license_expiry' => 'datetime',

    ];

    // ✅ Relationship to ShopType
    public function shopType(): BelongsTo
    {
        return $this->belongsTo(ShopType::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function features(): BelongsToMany
    {
        try {
            return $this->belongsToMany(Feature::class, 'shop_features')
                        ->withPivot('is_enabled', 'config')
                        ->withTimestamps();
        } catch (\Exception $e) {
            return $this->belongsToMany(Feature::class, 'shop_features')
                        ->whereRaw('1 = 0');
        }
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
    // Add this relationship
public function shopAssignments()
{
    return $this->hasMany(ShopUserAssignment::class);
}

public function assignedUsers()
{
    return $this->belongsToMany(User::class, 'shop_user_assignments')
        ->withPivot('role_id', 'is_active')
        ->withTimestamps();
}

    // ✅ Helper: Get shop type slug
    public function getShopTypeSlugAttribute()
    {
        return $this->shopType?->slug ?? 'retail';
    }

    // ✅ Helper: Get shop type name
    public function getShopTypeNameAttribute()
    {
        return $this->shopType?->name ?? 'Retail';
    }
}