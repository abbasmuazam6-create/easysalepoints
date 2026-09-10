<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentAllocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'payment_id',
        'invoice_type',
        'invoice_id',
        'allocated_amount'
    ];

    protected $casts = [
        'allocated_amount' => 'decimal:2'
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    // Dynamic relationship to get the actual invoice
    public function invoice()
    {
        if ($this->invoice_type === 'sale') {
            return $this->belongsTo(Sale::class, 'invoice_id');
        }
        return $this->belongsTo(Purchase::class, 'invoice_id');
    }
}