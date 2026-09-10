<?php

namespace App\Models;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockMovement extends Model
{
    use HasFactory, SoftDeletes, BelongsToShop;

    protected $fillable = [
        'shop_id',
        'product_id',
        'user_id',
        'type',
        'quantity',
        'cost_price', // ✅ ADDED
        'previous_stock',
        'new_stock',
        'reference_type',
        'reference_id',
        'location_id',
        'notes',
        'before_quantity',
        'after_quantity',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'cost_price' => 'decimal:2', // ✅ ADDED
        'previous_stock' => 'integer',
        'new_stock' => 'integer',
        'before_quantity' => 'integer',
        'after_quantity' => 'integer',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}