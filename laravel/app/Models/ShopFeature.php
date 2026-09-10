<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopFeature extends Model
{
    use HasFactory;

    protected $fillable = [
        'shop_id',
        'feature_pack_id',
        'is_enabled',
        'settings'
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'settings' => 'array'
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function featurePack(): BelongsTo
    {
        return $this->belongsTo(FeaturePack::class);
    }

    public function scopeEnabled($query)
    {
        return $query->where('is_enabled', true);
    }
}