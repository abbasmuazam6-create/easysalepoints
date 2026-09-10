<?php

namespace App\Models;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Model;

class PurchaseItem extends Model
{
    use BelongsToShop;

    protected $fillable = [
        'purchase_id',
        'product_id',
        'shop_id',
        'location_id',      // ✅ Must be here
        'quantity',
        'quantity_1',    // ✅ ADD
    'quantity_2',    // ✅ ADD
    'unit_1',        // ✅ ADD
    'unit_2',        // ✅ ADD
        'cost_price',
        'unit_price',
        'total',
    ];

    protected $casts = [
'quantity' => 'integer',
         'quantity_1' => 'decimal:2',  // ✅ ADD
    'quantity_2' => 'decimal:2',  // ✅ ADD
        'cost_price' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    // ✅ ADD THIS RELATIONSHIP
    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    // ✅ Accessor for backward compatibility
    public function getSalePriceAttribute()
    {
        return $this->unit_price ?? 0;
    }

    // ✅ Mutator for backward compatibility
    public function setSalePriceAttribute($value)
    {
        $this->attributes['unit_price'] = $value ?? 0;
    }
}