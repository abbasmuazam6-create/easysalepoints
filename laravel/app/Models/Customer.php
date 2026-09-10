<?php

namespace App\Models;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes, BelongsToShop;

    protected $fillable = [
        'shop_id',
        'name',
        'email',
        'phone',
        'address',
        'total_purchases',
        'balance',
        'metadata',
        'is_active',
        'customer_type',
        'opening_balance',
        'credit_limit',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'total_purchases' => 'decimal:2',
        'balance' => 'decimal:2',
        'opening_balance' => 'decimal:2',
        'credit_limit' => 'decimal:2',
        'metadata' => 'array',
    ];

    // ============================================================
    // RELATIONSHIPS
    // ============================================================
    
    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    /**
     * Polymorphic payments relationship
     * payments.payable_type = 'App\Models\Customer'
     * payments.payable_id = customer.id
     */
    public function payments()
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    // ============================================================
    // ACCESSORS
    // ============================================================
    
    public function getFullAddressAttribute()
    {
        return $this->address ?? '-';
    }

    public function getStatusLabelAttribute()
    {
        return $this->is_active ? 'Active' : 'Inactive';
    }

    public function getStatusClassAttribute()
    {
        return $this->is_active ? 'active' : 'inactive';
    }

    /**
     * Calculate customer balance from sales and payments
     */
    public function getCalculatedBalanceAttribute()
    {
        $totalSales = $this->sales()
            ->where('status', 'completed')
            ->sum('balance');
        
        $totalPayments = $this->payments()
            ->where('status', 'completed')
            ->sum('amount');
        
        return ($this->opening_balance ?? 0) + $totalSales - $totalPayments;
    }

    // ============================================================
    // MUTATORS
    // ============================================================
    
    public function updateBalance()
    {
        $this->balance = $this->calculated_balance;
        $this->save();
    }

    // ============================================================
    // SCOPES
    // ============================================================
    
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeInactive($query)
    {
        return $query->where('is_active', false);
    }

// In Customer model
public function scopeSearch($query, $search)
{
    return $query->where(function ($q) use ($search) {
        $q->where('name', 'ILIKE', "%{$search}%")
          ->orWhere('phone', 'ILIKE', "%{$search}%")
          ->orWhere('email', 'ILIKE', "%{$search}%")
          ->orWhere('address', 'ILIKE', "%{$search}%");
    });
}
}