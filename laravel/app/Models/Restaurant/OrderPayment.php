<?php

namespace App\Models\Restaurant;

use Illuminate\Database\Eloquent\Model;

/** One payment method used on a bill (split / partial payments). */
class OrderPayment extends Model
{
    protected $table = 'restaurant_order_payments';

    protected $guarded = ['id'];

    protected $casts = [
        'amount' => 'decimal:2',
        'received' => 'decimal:2',
    ];
}
