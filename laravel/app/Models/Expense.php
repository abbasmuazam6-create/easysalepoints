<?php

namespace App\Models;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
    use HasFactory, SoftDeletes, BelongsToShop;

    protected $fillable = [
        'shop_id',
        'user_id',
        'name',
        'category',
        'expense_category_id',
        'description',
        'amount',
        'expense_date',
        'payment_method',
        'receipt',
        'status',
        'metadata',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'expense_date' => 'date',
        'metadata' => 'array',
    ];

    // ✅ Boot method
    protected static function booted()
    {
        static::creating(function ($expense) {
            if (empty($expense->name) && !empty($expense->category)) {
                $expense->name = $expense->category;
            }
            // ✅ Set default status if not provided
            if (empty($expense->status)) {
                $expense->status = 'pending';
            }
        });

        static::updating(function ($expense) {
            if (empty($expense->name) && !empty($expense->category)) {
                $expense->name = $expense->category;
            }
        });
    }

    // Relationships
    public function category()
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('name', 'LIKE', "%{$search}%")
              ->orWhere('category', 'LIKE', "%{$search}%")
              ->orWhere('description', 'LIKE', "%{$search}%");
        });
    }
}