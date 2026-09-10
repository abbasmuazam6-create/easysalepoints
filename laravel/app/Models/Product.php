<?php

namespace App\Models;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Log;

class Product extends Model
{
    use SoftDeletes, BelongsToShop;

    protected $fillable = [
        'shop_id',
        'name',
        'sku',
        'barcode',
        'description',
        'purchase_price',
        'selling_price',
        'wholesale_price',
        'stock_quantity',
        'minimum_stock',
        'stock_quantity_1',
        'stock_quantity_2',
    'conversion_rate',
        'unit',
         'unit_1',          // ✅ ADD
    'unit_2',          // ✅ ADD
    'unit_1_label',    // ✅ ADD
    'unit_2_label',    // ✅ ADD
        'vehicle',
        'shop_type',
        'brand_id',
        'category_id',
        'supplier_id',
        'is_active',
        'attributes',
        'metadata',
        'image',
    ];

    protected $casts = [
        'attributes' => 'array',
        'metadata' => 'array',
        'is_active' => 'boolean',
        'stock_quantity' => 'decimal:3',
        'stock_quantity_1' => 'decimal:3',
        'stock_quantity_2' => 'decimal:3',
        'purchase_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'wholesale_price' => 'decimal:2',
        'minimum_stock' => 'decimal:3',
    ];

    // ✅ Include accessors in JSON responses
    protected $appends = ['stock_by_location', 'stock_batches'];

    // ============================================================
    // RELATIONSHIPS
    // ============================================================
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    // ❌ REMOVED location() relationship - location_id doesn't exist in products table

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function damagedItems(): HasMany
    {
        return $this->hasMany(DamagedItem::class);
    }

    // ============================================================
    // SOFT DELETE SCOPES
    // ============================================================
    public function scopeActive($query)
    {
        return $query->whereNull('deleted_at');
    }

    public function scopeOnlyTrashed($query)
    {
        return $query->whereNotNull('deleted_at');
    }

    // ============================================================
    // HELPERS
    // ============================================================
    public function getTotalStockAttribute()
    {
        return $this->stockMovements()->sum('quantity') ?? 0;
    }

public function getStockByLocationAttribute()
{
    try {
        return $this->stockMovements()
            ->with('location')
            ->where('quantity', '>', 0)
            ->select('location_id', \DB::raw('SUM(quantity) as total'))
            ->groupBy('location_id')
            ->get()
            ->map(function ($item) {
                return [
                    'location_id' => $item->location_id,
                    'location_name' => $item->location?->name ?? 'Unknown',
                    'quantity' => (float) $item->total,
                ];
            })
            ->filter(fn($item) => $item['quantity'] > 0)
            ->values();
    } catch (\Exception $e) {
        Log::warning('Could not get stock by location: ' . $e->getMessage());
        return collect();
    }
}
    public function getStockBatchesAttribute()
    {
        try {
            return $this->stockMovements()
                ->with('location')
                ->where('quantity', '>', 0)
                ->orderBy('created_at', 'asc')
                ->get()
                ->map(function ($movement) {
                    // ✅ Get purchase number from reference
                    $purchaseRef = 'N/A';
                    if ($movement->reference_type === 'App\\Models\\Purchase' && $movement->reference_id) {
                        $purchase = \App\Models\Purchase::withTrashed()->find($movement->reference_id);
                        if ($purchase) {
                            $purchaseRef = $purchase->purchase_order_number ?? 'N/A';
                        }
                    }
                    
                    return [
                        'batch_id' => $movement->id,
                        'location_id' => $movement->location_id,
                        'quantity' => (float) $movement->quantity,
                        'cost_price' => (float) ($movement->cost_price ?? 0),
                        'purchase_reference' => $purchaseRef,
                        'purchase_date' => $movement->created_at->format('Y-m-d'),
                    ];
                })
                ->values();
        } catch (\Exception $e) {
            Log::warning('Could not get stock batches: ' . $e->getMessage());
            return collect();
        }
    }
}