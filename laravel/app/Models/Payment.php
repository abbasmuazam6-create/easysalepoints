<?php

namespace App\Models;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class Payment extends Model
{
    use HasFactory, BelongsToShop;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'shop_id',
        'customer_id',
        'supplier_id', // Added: Fixes mass-assignment bug for supplier payments
        'user_id',
        'payment_type',
        'payable_type',
        'payable_id',
        'amount',
        'payment_method',
        'reference_number', // Added: Allows saving reference numbers directly
        'payment_date',
        'status',
        'notes',
        'metadata',
        'transaction_id',
        'created_at', 
        'updated_at', 
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'datetime',
        'metadata' => 'array',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        // No sensitive data to hide
    ];

    // ============================================================
    // BOOT METHOD - Auto-generate transaction_id
    // ============================================================

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($payment) {
            if (empty($payment->transaction_id)) {
                $payment->transaction_id = $payment->generateTransactionId();
            }
        });
    }

    // ============================================================
    // TRANSACTION ID GENERATOR
    // ============================================================

    /**
     * Generate a unique transaction ID with shop isolation.
     * Format: PAY-{shop_id}-{timestamp}-{random}
     * Example: PAY-3-20260826135323-aBcDeF
     */
    public function generateTransactionId(): string
    {
        $shopId = $this->shop_id ?? '000';
        
        $timestamp = $this->payment_date 
            ? \Carbon\Carbon::parse($this->payment_date)->format('YmdHis')
            : now()->format('YmdHis');

        $random = Str::random(6);
        
        return "PAY-{$shopId}-{$timestamp}-{$random}";
    }

    // ============================================================
    // RELATIONSHIPS
    // ============================================================

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class); // Added: Allows relationship querying
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    // ============================================================
    // SCOPES - All shop-isolated
    // ============================================================

    public function scopeForCustomer($query, $customerId)
    {
        return $query->where('customer_id', $customerId);
    }

    public function scopeForSupplier($query, $supplierId)
    {
        return $query->where('supplier_id', $supplierId); // Added: Scope for suppliers
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    public function scopeCustomerReceipts($query)
    {
        return $query->where('payment_type', 'customer_receipt');
    }

    public function scopeSupplierPayments($query)
    {
        return $query->where('payment_type', 'supplier_payment');
    }

    public function scopeAdvancePayments($query)
    {
        return $query->where('payment_type', 'advance_payment');
    }

    public function scopeByDateRange($query, $start, $end)
    {
        return $query->whereBetween('payment_date', [$start, $end]);
    }

    public function scopeByTransactionId($query, $transactionId)
    {
        return $query->where('transaction_id', $transactionId);
    }

    // ============================================================
    // HELPER METHODS
    // ============================================================

    public function isAdvance(): bool
    {
        return $this->payment_type === 'advance_payment';
    }

    public function isSupplierPayment(): bool
    {
        return $this->payment_type === 'supplier_payment';
    }

    public function isCustomerReceipt(): bool
    {
        return $this->payment_type === 'customer_receipt';
    }

    public function getAllocatedTotal(): float
    {
        return (float) $this->allocations()->sum('allocated_amount');
    }

    public function getUnallocatedAmount(): float
    {
        return (float) ($this->amount - $this->getAllocatedTotal());
    }

    public function isFullyAllocated(): bool
    {
        return $this->getUnallocatedAmount() <= 0;
    }

    public function markAsCompleted(): self
    {
        $this->status = 'completed';
        $this->save();
        
        return $this;
    }

    public function markAsFailed(): self
    {
        $this->status = 'failed';
        $this->save();
        
        return $this;
    }

    public function getFormattedTransactionId(): string
    {
        return $this->transaction_id ?? 'N/A';
    }

    public function getFormattedAmount(): string
    {
        return 'Rs ' . number_format($this->amount, 0);
    }

    public function getFormattedDate(): string
    {
        return $this->payment_date ? $this->payment_date->format('d M Y, h:i A') : 'N/A';
    }
}