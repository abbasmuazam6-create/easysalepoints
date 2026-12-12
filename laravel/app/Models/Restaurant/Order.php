<?php

namespace App\Models\Restaurant;

use App\Models\User;
use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use SoftDeletes, BelongsToShop;

    protected $table = 'restaurant_orders';

    // Money fields are only ever set by the server (RestaurantOrderController),
    // never mass-assigned from request input.
    protected $guarded = ['id'];

    protected $casts = [
        'business_date' => 'date:Y-m-d',
        'token_no' => 'integer',
        'kitchen_round' => 'integer',
        'station_tokens' => 'array',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'service_charge_percent' => 'decimal:2',
        'service_charge_amount' => 'decimal:2',
        'tax_percent' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'total' => 'decimal:2',
        'cost_total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'change_amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'ready_at' => 'datetime',
        'receipt_print_count' => 'integer',
        'kot_print_count' => 'integer',
    ];

    /** Payment lines (split / partial payments). */
    public function payments()
    {
        return $this->hasMany(OrderPayment::class, 'order_id');
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function customer()
    {
        return $this->belongsTo(\App\Models\Customer::class);
    }

    public function paidByUser()
    {
        return $this->belongsTo(User::class, 'paid_by');
    }
}
