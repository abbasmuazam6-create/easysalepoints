<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeedType extends Model
{
    protected $fillable = [
        'shop_id',
        'name',
        'description',
        'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // Relationships
    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'feed_type_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByShop($query, $shopId)
    {
        return $query->where('shop_id', $shopId);
    }

    // Accessor
    public function getDisplayNameAttribute()
    {
        return $this->name . ($this->description ? ' (' . $this->description . ')' : '');
    }
}