<?php

namespace App\Models;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerDemand extends Model
{
    use BelongsToShop;

    protected $fillable = [
        'shop_id',
        'product_name',
        'category_id',
        'customer_name',
        'notes',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}