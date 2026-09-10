<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShopSetting extends Model
{
    protected $fillable = [
        'shop_id',
        'key',
        'value',
        'type'
    ];

    protected $casts = [
        'value' => 'string',
    ];

    // Relationships
    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    // Accessors
    public function getTypedValueAttribute()
    {
        return match ($this->type) {
            'boolean' => filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $this->value,
            'json' => json_decode($this->value, true),
            default => $this->value,
        };
    }

    // Scopes
    public function scopeByKey($query, $key)
    {
        return $query->where('key', $key);
    }

    public function scopeByShop($query, $shopId)
    {
        return $query->where('shop_id', $shopId);
    }

    // Helper to get setting value
    public static function getValue($shopId, $key, $default = null)
    {
        $setting = self::where('shop_id', $shopId)
                       ->where('key', $key)
                       ->first();

        if (!$setting) {
            return $default;
        }

        return $setting->typed_value;
    }

    // Helper to set setting value
    public static function setValue($shopId, $key, $value, $type = 'string')
    {
        return self::updateOrCreate(
            ['shop_id' => $shopId, 'key' => $key],
            [
                'value' => $type === 'json' ? json_encode($value) : (string) $value,
                'type' => $type,
            ]
        );
    }
}