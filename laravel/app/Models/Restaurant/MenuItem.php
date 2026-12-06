<?php

namespace App\Models\Restaurant;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class MenuItem extends Model
{
    use SoftDeletes, BelongsToShop;

    protected $table = 'restaurant_menu_items';

    protected $fillable = [
        'shop_id', 'category_id', 'name', 'name_ur', 'description', 'price', 'cost_price',
        'unit', 'allow_decimal_qty', 'image', 'kitchen_station', 'is_available', 'sort_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'allow_decimal_qty' => 'boolean',
        'is_available' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected $appends = ['image_url'];

    public function category()
    {
        return $this->belongsTo(MenuCategory::class, 'category_id');
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }
}
