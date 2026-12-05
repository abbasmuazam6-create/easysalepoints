<?php

namespace App\Models\Restaurant;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MenuCategory extends Model
{
    use SoftDeletes, BelongsToShop;

    protected $table = 'restaurant_menu_categories';

    protected $fillable = ['shop_id', 'name', 'name_ur', 'color', 'sort_order', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function items()
    {
        return $this->hasMany(MenuItem::class, 'category_id');
    }
}
