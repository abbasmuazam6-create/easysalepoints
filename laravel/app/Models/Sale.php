<?php

namespace App\Models;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sale extends Model
{
    use SoftDeletes, BelongsToShop;

    protected $fillable = [
        'shop_id',
        'customer_id',
        'user_id',
        'sale_date',
        'invoice_number',
        'subtotal',
        'expense_total',
        'expenses',
        'apply_expense_to_price',
        'discount',
        'discount_type',
        'discount_value',
        'total',
        'paid',
        'balance',
        'payment_method',
        'notes',
        'status',
        'hold_reference',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'sale_date' => 'date',
        'expenses' => 'array',
        'apply_expense_to_price' => 'boolean',
        'subtotal' => 'decimal:2',
        'expense_total' => 'decimal:2',
        'discount_value' => 'decimal:2',
        'total' => 'decimal:2',
        'paid' => 'decimal:2',
        'balance' => 'decimal:2',
    ];

    // ============================================================
    // RELATIONSHIPS
    // ============================================================
    
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    // ============================================================
    // ACCESSORS
    // ============================================================
    
    public function getStatusLabelAttribute()
    {
        if ($this->trashed()) {
            return 'Deleted';
        }
        if ($this->balance > 0) {
            return 'Partial';
        }
        return 'Paid';
    }

    public function getBalanceAttribute()
    {
        return max(0, ($this->total ?? 0) - ($this->paid ?? 0));
    }

    public function getGrandTotalAttribute()
    {
        return $this->total ?? 0;
    }

    public function getAmountPaidAttribute()
    {
        return $this->paid ?? 0;
    }

    // ============================================================
    // SCOPES
    // ============================================================
    
    public function scopeStatus($query, $status)
    {
        if ($status) {
            return $query->where('status', $status);
        }
        return $query;
    }

    public function scopeDateRange($query, $from, $to)
    {
        if ($from) {
            $query->whereDate('sale_date', '>=', $from);
        }
        if ($to) {
            $query->whereDate('sale_date', '<=', $to);
        }
        return $query;
    }

    public function scopeCustomer($query, $customerId)
    {
        if ($customerId) {
            return $query->where('customer_id', $customerId);
        }
        return $query;
    }

    // ============================================================
    // BOOT - Invoice Number Generation with Shop ID
    // ============================================================
    
    protected static function booted()
    {
        static::creating(function ($sale) {
            if (!$sale->invoice_number) {
                // ✅ Get the last invoice number for this shop
                $lastSale = static::where('shop_id', $sale->shop_id)
                    ->withTrashed()
                    ->orderBy('id', 'desc')
                    ->first();
                
                if ($lastSale && $lastSale->invoice_number) {
                    // Extract number from SAL-SHOPID-XXXX format
                    $parts = explode('-', $lastSale->invoice_number);
                    $lastNumber = (int) end($parts);
                    $nextNumber = $lastNumber + 1;
                } else {
                    $nextNumber = 1001;
                }
                
                // ✅ Include shop_id in invoice number
                $shopPrefix = str_pad($sale->shop_id, 2, '0', STR_PAD_LEFT);
                $sale->invoice_number = 'SAL-' . $shopPrefix . '-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
            }
        });
    }
}