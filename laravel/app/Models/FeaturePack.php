<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeaturePack extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'description', 'icon', 'is_active', 'is_core',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_core' => 'boolean',
    ];

    public function features(): HasMany
    {
        return $this->hasMany(Feature::class);
    }

    public function shopFeatures(): HasMany
    {
        return $this->hasMany(ShopFeature::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeCore($query)
    {
        return $query->where('is_core', true);
    }
}