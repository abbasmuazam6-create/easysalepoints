<?php

namespace App\Traits;

use App\Models\Scopes\ShopScope;

trait BelongsToShop
{
    protected static function bootBelongsToShop(): void
    {
        static::addGlobalScope(new ShopScope);

        static::creating(function ($model) {
            if (!$model->shop_id && auth()->check() && !auth()->user()->hasRole('super_admin')) {
                $model->shop_id = auth()->user()->shop_id;
            }
        });
    }

    public function scopeWithoutTenantScope($query)
    {
        return $query->withoutGlobalScope(ShopScope::class);
    }
}