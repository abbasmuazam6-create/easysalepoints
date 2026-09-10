<?php

namespace App\Models;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Purchase extends Model
{
    use HasFactory, SoftDeletes, BelongsToShop;

    protected $fillable = [
        'shop_id',
        'supplier_id',
        'user_id',
        'purchase_date',
        'purchase_order_number',
        'subtotal',
        'expense_total',
        'expenses',
        'discount_type',
        'discount_value',
        'total',
        'paid',
        'balance',
        'payment_method',
        'notes',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'subtotal' => 'decimal:2',
        'expense_total' => 'decimal:2',
        'expenses' => 'array',
        'discount_value' => 'decimal:2',
        'total' => 'decimal:2',
        'paid' => 'decimal:2',
        'balance' => 'decimal:2',
    ];

    // ============================================================
    // RELATIONSHIPS
    // ============================================================
    public function supplier()
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function items()
    {
        return $this->hasMany(PurchaseItem::class);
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

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get locations through purchase items (distinct)
     */
    public function locations()
    {
        return $this->hasManyThrough(
            Location::class,
            PurchaseItem::class,
            'purchase_id',
            'id',
            'id',
            'location_id'
        )->distinct();
    }

    /**
     * Get sale items for products in this purchase
     * (to check if products have been sold)
     */
    public function saleItems()
    {
        return $this->hasManyThrough(
            SaleItem::class,
            PurchaseItem::class,
            'purchase_id',
            'product_id',
            'id',
            'product_id'
        );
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
            $query->whereDate('purchase_date', '>=', $from);
        }
        if ($to) {
            $query->whereDate('purchase_date', '<=', $to);
        }
        return $query;
    }

    // ============================================================
    // ACCESSORS
    // ============================================================
    public function getBalanceAttribute()
    {
        return max(0, ($this->total ?? 0) - ($this->paid ?? 0));
    }

    public function getStatusLabelAttribute()
    {
        if ($this->trashed()) {
            return 'Deleted';
        }
        if (($this->paid ?? 0) <= 0) {
            return 'Unpaid';
        }
        if (($this->paid ?? 0) >= ($this->total ?? 0)) {
            return 'Paid';
        }
        return 'Partial';
    }

    public function getGrandTotalAttribute()
    {
        return $this->total ?? 0;
    }

    public function getAmountPaidAttribute()
    {
        return $this->paid ?? 0;
    }

    public function getInvoiceNumberAttribute()
    {
        return $this->purchase_order_number;
    }

    /**
     * Get total items count
     */
    public function getTotalItemsAttribute()
    {
        return $this->items()->count();
    }

    /**
     * Check if any products from this purchase have been sold
     */
    public function getHasSoldProductsAttribute()
    {
        return $this->saleItems()->exists();
    }

    // ============================================================
    // MUTATORS
    // ============================================================
    public function setGrandTotalAttribute($value)
    {
        $this->attributes['total'] = $value;
    }

    public function setAmountPaidAttribute($value)
    {
        $this->attributes['paid'] = $value;
    }

    public function setInvoiceNumberAttribute($value)
    {
        $this->attributes['purchase_order_number'] = $value;
    }

    // ============================================================
    // BOOT
    // ============================================================
protected static function booted()
{
    static::creating(function ($purchase) {
        // Only generate if not already set
        if (!$purchase->purchase_order_number) {
            $last = static::where('shop_id', $purchase->shop_id)
                ->withTrashed()
                ->orderBy('id', 'desc')
                ->first();
            
            if ($last) {
                $lastNumber = (int) substr($last->purchase_order_number, 4);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1001;
            }
            
            $purchase->purchase_order_number = 'PUR-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
        }
    });
}
}