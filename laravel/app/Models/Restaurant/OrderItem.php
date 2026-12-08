<?php

namespace App\Models\Restaurant;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $table = 'restaurant_order_items';

    protected $guarded = ['id'];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'quantity' => 'decimal:3',
        'done_quantity' => 'decimal:3',
        'line_total' => 'decimal:2',
        'amount_entered' => 'decimal:2',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
