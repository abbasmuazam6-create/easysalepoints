<?php

namespace App\Models;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SaleItem extends Model
{
    use SoftDeletes, BelongsToShop;

    protected $fillable = [
        'sale_id',
        'product_id',
        'shop_id',
        'location_id',
        'stock_movement_id',
        'quantity',
        'quantity_1',
        'quantity_2',
        'unit_1',
        'unit_2',
        'selected_unit',
        'unit_price',
        'cost_price',
        'discount',
        'total',
        'line_total',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'quantity_1' => 'decimal:2',
        'quantity_2' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'total' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function stockMovement()
    {
        return $this->belongsTo(StockMovement::class);
    }
}