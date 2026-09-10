<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class ShopScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (!auth()->check()) {
            return;
        }

        $user = auth()->user();

        if ($user->hasRole('super_admin')) {
            $actingShopId = request()->attributes->get('acting_shop_id');
            if ($actingShopId) {
                $builder->where($model->getTable() . '.shop_id', $actingShopId);
            }
            return;
        }

        // Every other role (executive, shop_admin, manager, cashier, viewer,
        // regular, or any future role) is scoped the same way: via their
        // shop_user_assignments rows. No role-name enumeration needed here.
        $actingShopId = request()->attributes->get('acting_shop_id');
        $assignedShopIds = $user->getAssignedShopIds();

        if ($actingShopId) {
            if (in_array((int) $actingShopId, $assignedShopIds, true)) {
                $builder->where($model->getTable() . '.shop_id', (int) $actingShopId);
            } else {
                $builder->whereRaw('1 = 0');
            }
        } elseif (!empty($assignedShopIds)) {
            $builder->whereIn($model->getTable() . '.shop_id', $assignedShopIds);
        } else {
            $builder->whereRaw('1 = 0');
        }
    }
}