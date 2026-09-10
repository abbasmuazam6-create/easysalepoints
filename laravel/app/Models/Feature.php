<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Feature extends Model
{
    use HasFactory;

    protected $fillable = [
        'feature_pack_id', 'name', 'slug', 'icon', 'description', 'config', 'is_active',
    ];

    protected $casts = [
        'config' => 'array',
        'is_active' => 'boolean',
    ];

    public function featurePack(): BelongsTo
    {
        return $this->belongsTo(FeaturePack::class);
    }

    // Whether this individual capability is currently available to a shop
    // (its parent pack must be enabled — features have no independent toggle).
    public function isEnabledForShop(int $shopId): bool
    {
        if (!$this->feature_pack_id) {
            return false; // orphaned feature, not usable until assigned to a pack
        }

        return ShopFeature::where('shop_id', $shopId)
            ->where('feature_pack_id', $this->feature_pack_id)
            ->where('is_enabled', true)
            ->exists();
    }
}