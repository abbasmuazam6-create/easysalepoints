<?php

namespace App\Models;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DamagedItem extends Model
{
    use SoftDeletes, BelongsToShop;

    protected $fillable = [
        'shop_id',
        'product_id',
        'purchase_id',
        'supplier_id',
        'quantity',
        'cost',              // ✅ Added
        'reason',
        'notes',             // ✅ Added
        'status',
        'claimed_at',        // ✅ Added
        'refunded_at',       // ✅ Added
        'reverted_at',       // ✅ Added
    ];

    protected $casts = [
        'quantity' => 'integer',
        'cost' => 'decimal:2',
        'claimed_at' => 'datetime',
        'refunded_at' => 'datetime',
        'reverted_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}