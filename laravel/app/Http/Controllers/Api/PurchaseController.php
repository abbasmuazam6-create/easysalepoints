<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\SaleItem;
use App\Models\Supplier;
use App\Models\Shop;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    /**
     * Get all purchases with pagination
     */
    public function index(Request $request)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $query = Purchase::where('shop_id', $shop->id)
                ->with(['supplier', 'items.product'])
                ->withCount('items');

            if ($request->search) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->whereLike('purchase_order_number', "%{$search}%")
                        ->orWhereHas('supplier', function ($sq) use ($search) {
                            $sq->whereLike('name', "%{$search}%");
                        });
                });
            }

            if ($request->status) {
                $statuses = explode(',', $request->status);
                $query->where(function ($q) use ($statuses) {
                    foreach ($statuses as $status) {
                        if ($status === 'paid') {
                            $q->orWhereColumn('paid', '>=', 'total');
                        } elseif ($status === 'unpaid') {
                            $q->orWhere('paid', '<=', 0);
                        } elseif ($status === 'partial') {
                            $q->orWhere('paid', '>', 0)
                              ->whereColumn('paid', '<', 'total');
                        }
                    }
                });
            }

            if ($request->date_range) {
                switch ($request->date_range) {
                    case 'today':
                        $query->whereDate('purchase_date', today());
                        break;
                    case '3days':
                        $query->whereDate('purchase_date', '>=', today()->subDays(3));
                        break;
                    case 'week':
                        $query->whereDate('purchase_date', '>=', today()->subDays(7));
                        break;
                    case 'month':
                        $query->whereDate('purchase_date', '>=', today()->subDays(30));
                        break;
                }
            }

            if ($request->from_date) {
                $query->whereDate('purchase_date', '>=', $request->from_date);
            }
            if ($request->to_date) {
                $query->whereDate('purchase_date', '<=', $request->to_date);
            }

            if ($request->supplier_id) {
                $query->where('supplier_id', $request->supplier_id);
            }

            $purchases = $query->orderByDesc('purchase_date')->paginate($request->per_page ?? 20);

            $summary = [
                'total_purchases' => $query->count(),
                'total_amount' => $query->sum('total'),
                'paid_amount' => $query->sum('paid'),
                'unpaid_amount' => $query->sum(DB::raw('total - paid')),
            ];

            return response()->json([
                'success' => true,
                'data' => $purchases,
                'summary' => $summary,
            ]);
        } catch (\Exception $e) {
            Log::error('Purchase index error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to load purchases'], 500);
        }
    }

    /**
     * Get all purchases with trashed (soft deleted)
     */
    public function getWithTrashed(Request $request)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $purchases = Purchase::where('shop_id', $shop->id)
                ->withTrashed()
                ->with(['supplier', 'items.product'])
                ->orderByDesc('purchase_date')
                ->paginate($request->per_page ?? 20);

            return response()->json([
                'success' => true,
                'data' => $purchases,
            ]);
        } catch (\Exception $e) {
            Log::error('Purchase with trashed error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to load purchases'], 500);
        }
    }

    /**
     * Generate purchase order number
     */
    private function generatePurchaseOrderNumber($shopId)
    {
        $lastPurchase = Purchase::where('shop_id', $shopId)
            ->withTrashed()
            ->orderBy('id', 'desc')
            ->first();
        
        if (!$lastPurchase) {
            return 'PUR-1001';
        }
        
        $lastNumber = (int) substr($lastPurchase->purchase_order_number, 4);
        $nextNumber = $lastNumber + 1;
        
        return 'PUR-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Create stock movement for a purchase item
     */
    private function createStockMovement($shop, $product, $quantity, $oldStock, $newStock, $purchase, $type, $notes, $userId, $locationId = null, $costPrice = null)
    {
        StockMovement::create([
            'shop_id' => $shop->id,
            'product_id' => $product->id,
            'user_id' => $userId,
            'type' => $type,
            'quantity' => (int) $quantity,
            'cost_price' => $costPrice,
            'previous_stock' => (int) $oldStock,
            'new_stock' => (int) $newStock,
            'reference_type' => Purchase::class,
            'reference_id' => $purchase->id,
            'location_id' => $locationId,
            'notes' => $notes,
        ]);
    }

    /**
     * Update product stock and create stock movement.
     *
     * FIX: now shop-type aware. Previously this only ever touched
     * stock_quantity, so editing or restoring a Feed/Fodder purchase
     * never updated stock_quantity_1 (Bags) / stock_quantity_2 (KG) —
     * only store() had that logic, inline. This mirrors store()'s
     * behavior so update()/restore() apply fodder stock correctly too.
     */
    private function updateProductStockAndCreateMovement($shop, $product, $quantity, $quantity1, $quantity2, $purchase, $type, $notes, $userId, $locationId = null, $costPrice = null, $salePrice = null)
    {
        if ($costPrice !== null) {
            $product->purchase_price = $costPrice;
        }
        if ($salePrice !== null && $salePrice > 0) {
            $product->selling_price = $salePrice;
        }

        $oldStock = $product->stock_quantity ?? 0;
        $newStock = $oldStock + $quantity;
        $product->stock_quantity = $newStock;

        $isFeedFodder = !empty($product->unit_1) && !empty($product->unit_2);
        if ($isFeedFodder) {
            if ($quantity1 > 0) {
                $product->stock_quantity_1 = ($product->stock_quantity_1 ?? 0) + $quantity1;
            } else {
                $product->stock_quantity_1 = ($product->stock_quantity_1 ?? 0) + $quantity;
            }

            if ($quantity2 > 0) {
                $product->stock_quantity_2 = ($product->stock_quantity_2 ?? 0) + $quantity2;
            } elseif ($quantity1 > 0) {
                $conversionRate = $product->conversion_rate ?? 40;
                $product->stock_quantity_2 = ($product->stock_quantity_2 ?? 0) + ($quantity1 * $conversionRate);
            } else {
                $conversionRate = $product->conversion_rate ?? 40;
                $product->stock_quantity_2 = ($product->stock_quantity_2 ?? 0) + ($quantity * $conversionRate);
            }
        }

        $product->save();

        $this->createStockMovement(
            $shop,
            $product,
            $quantity,
            $oldStock,
            $newStock,
            $purchase,
            $type,
            $notes,
            $userId,
            $locationId,
            $costPrice
        );
    }

/**
 * Reverse product stock and create stock movement.
 *
 * FIX: previously this only ever reversed stock_quantity_2 (KG) for
 * Feed/Fodder and NEVER reversed stock_quantity_1 (Bags) — deleting a
 * fodder purchase left Bags stock permanently inflated. It also
 * re-queried $purchase->items()->first() to guess the quantity, which
 * silently broke once a single purchase line could be split into
 * multiple PurchaseItem rows across locations (only the first row's
 * share was ever reversed).
 *
 * Now the caller passes the specific item's own quantity/quantity_1/
 * quantity_2 directly, so every row (and every location split) is
 * reversed correctly and independently.
 */
private function reverseProductStockAndCreateMovement($shop, $product, $quantity, $quantity1, $quantity2, $purchase, $type, $notes, $userId, $locationId = null)
{
    $oldStock = $product->stock_quantity ?? 0;
    $newStock = max(0, $oldStock - $quantity);
    $product->stock_quantity = $newStock;

    $isFeedFodder = !empty($product->unit_1) && !empty($product->unit_2);
    if ($isFeedFodder) {
        // Reverse Bags (Unit 1)
        if ($quantity1 > 0) {
            $product->stock_quantity_1 = max(0, ($product->stock_quantity_1 ?? 0) - $quantity1);
        } else {
            $product->stock_quantity_1 = max(0, ($product->stock_quantity_1 ?? 0) - $quantity);
        }

        // Reverse KG (Unit 2)
        if ($quantity2 > 0) {
            $product->stock_quantity_2 = max(0, ($product->stock_quantity_2 ?? 0) - $quantity2);
        } elseif ($quantity1 > 0) {
            $conversionRate = $product->conversion_rate ?? 40;
            $product->stock_quantity_2 = max(0, ($product->stock_quantity_2 ?? 0) - ($quantity1 * $conversionRate));
        } else {
            $conversionRate = $product->conversion_rate ?? 40;
            $product->stock_quantity_2 = max(0, ($product->stock_quantity_2 ?? 0) - ($quantity * $conversionRate));
        }
    }

    $product->save();

    // ✅ Create stock movement for reversal
    $this->createStockMovement(
        $shop,
        $product,
        -$quantity,
        $oldStock,
        $newStock,
        $purchase,
        $type,
        $notes,
        $userId,
        $locationId
    );
}
    /**
     * Update supplier balance
     */
    private function updateSupplierBalance($shopId, $supplierId, $amount)
    {
        if (!$supplierId) return;
        
        $supplier = Supplier::where('shop_id', $shopId)->find($supplierId);
        if ($supplier) {
            $supplier->balance = ($supplier->balance ?? 0) + $amount;
            $supplier->save();
        }
    }

/**
 * Store a new purchase
 */
public function store(Request $request)
{
    try {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        $validator = Validator::make($request->all(), [
            'supplier_id' => 'nullable|exists:suppliers,id',
            'purchase_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.cost_price' => 'required|numeric|min:0',
            'items.*.sale_price' => 'nullable|numeric|min:0',
            'items.*.line_total' => 'required|numeric|min:0',
            'items.*.location_id' => 'nullable|exists:locations,id',
            'expense_total' => 'nullable|numeric|min:0',
            'expenses' => 'nullable|array',
            'subtotal' => 'required|numeric|min:0',
            'discount_type' => 'nullable|in:fixed,percentage',
            'discount_value' => 'nullable|numeric|min:0',
            'grand_total' => 'required|numeric|min:0',
            'amount_paid' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Please check your input'], 422);
        }

        $amountPaid = $request->amount_paid ?? 0;
        $grandTotal = $request->grand_total ?? 0;
        
        if ($amountPaid > $grandTotal) {
            return response()->json([
                'success' => false,
                'message' => 'Amount paid cannot exceed grand total'
            ], 422);
        }

        $purchaseOrderNumber = $this->generatePurchaseOrderNumber($shop->id);

        DB::beginTransaction();

        $purchase = Purchase::create([
            'shop_id' => $shop->id,
            'supplier_id' => $request->supplier_id,
            'user_id' => $request->user()->id,
            'purchase_date' => $request->purchase_date,
            'purchase_order_number' => $purchaseOrderNumber,
            'subtotal' => $request->subtotal,
            'expense_total' => $request->expense_total ?? 0,
            'expenses' => $request->expenses ?? [],
            'discount_type' => $request->discount_type ?? 'fixed',
            'discount_value' => $request->discount_value ?? 0,
            'total' => $request->grand_total ?? $request->subtotal ?? 0, 
            'paid' => $amountPaid,
            'balance' => $grandTotal - $amountPaid,
            'payment_method' => $request->payment_method,
            'notes' => $request->notes,
            'status' => 'completed',
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        foreach ($request->items as $itemData) {

            $product = Product::where('shop_id', $shop->id)
                ->where('id', $itemData['product_id'])
                ->first();

            if (!$product) {
                continue;
            }

            // ✅ Check if product is Feed & Fodder
            $isFeedFodder = !empty($product->unit_1) && !empty($product->unit_2);

            // ✅ Get quantities (totals for this line, across all locations)
            $quantity = $itemData['quantity']; // Main quantity (Unit 1 for Feed & Fodder)
            $quantity1 = $itemData['quantity_1'] ?? 0; // Unit 1 quantity (Bags)
            $quantity2 = $itemData['quantity_2'] ?? 0; // KG quantity

            $stockBefore = $product->stock_quantity ?? 0;

            // ✅ Update stock_quantity (Main stock) — once per line, using the
            // line's TOTAL quantity, regardless of how many locations it's split across.
            $product->stock_quantity = $stockBefore + $quantity;

            // ✅ For Feed & Fodder, update both stock_quantity_1 and stock_quantity_2
            if ($isFeedFodder) {
                if ($quantity1 > 0) {
                    $product->stock_quantity_1 = ($product->stock_quantity_1 ?? 0) + $quantity1;
                } else {
                    $product->stock_quantity_1 = ($product->stock_quantity_1 ?? 0) + $quantity;
                }

                if ($quantity2 > 0) {
                    $product->stock_quantity_2 = ($product->stock_quantity_2 ?? 0) + $quantity2;
                } elseif ($quantity1 > 0) {
                    $conversionRate = $product->conversion_rate ?? 40;
                    $product->stock_quantity_2 = ($product->stock_quantity_2 ?? 0) + ($quantity1 * $conversionRate);
                } else {
                    $conversionRate = $product->conversion_rate ?? 40;
                    $product->stock_quantity_2 = ($product->stock_quantity_2 ?? 0) + ($quantity * $conversionRate);
                }
            }

            // ✅ Update purchase price
            $product->purchase_price = $itemData['cost_price'];
            if (isset($itemData['sale_price']) && $itemData['sale_price'] > 0) {
                $product->selling_price = $itemData['sale_price'];
            }
            $product->save();

            /*
            |--------------------------------------------------------------------------
            | FIX: Split across locations
            |--------------------------------------------------------------------------
            | The frontend sends a per-line 'allocations' array
            | ([{location_id, allocated_quantity}, ...]) whenever the user assigns
            | one product's purchase quantity to more than one location.
            |
            | Previously this array was ignored entirely — only the single
            | top-level 'location_id' was used, so the FULL quantity always
            | landed on one location no matter how the user split it.
            |
            | We now create one PurchaseItem + one StockMovement PER allocation,
            | so each location gets its own correctly-attributed quantity.
            | If no allocations were sent, fall back to the single location_id
            | with the full quantity (single-location purchases keep working
            | exactly as before).
            |--------------------------------------------------------------------------
            */
            $allocations = (!empty($itemData['allocations']) && is_array($itemData['allocations']))
                ? $itemData['allocations']
                : [[
                    'location_id' => $itemData['location_id'] ?? null,
                    'allocated_quantity' => $quantity,
                ]];

            foreach ($allocations as $allocation) {
                $allocQty = (float) ($allocation['allocated_quantity'] ?? $allocation['quantity'] ?? 0);
                $allocLocationId = $allocation['location_id'] ?? null;

                if ($allocQty <= 0) {
                    continue;
                }

                $ratio = $quantity > 0 ? $allocQty / $quantity : 0;

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $itemData['product_id'],
                    'shop_id' => $shop->id,
                    'location_id' => $allocLocationId,
                    'quantity' => $allocQty,
                    'quantity_1' => $isFeedFodder ? round($quantity1 * $ratio, 2) : 0,
                    'quantity_2' => $isFeedFodder ? round($quantity2 * $ratio, 2) : 0,
                    'unit_1' => $itemData['unit_1'] ?? null,
                    'unit_2' => $itemData['unit_2'] ?? null,
                    'cost_price' => $itemData['cost_price'],
                    'unit_price' => $itemData['sale_price'] ?? 0,
                    'total' => round(($itemData['line_total'] ?? 0) * $ratio, 2),
                ]);

                // ✅ Create stock movement for this location's share
                $this->createStockMovement(
                    $shop,
                    $product,
                    $allocQty,
                    $stockBefore,
                    $product->stock_quantity,
                    $purchase,
                    'purchase',
                    "Purchase #{$purchaseOrderNumber}",
                    $request->user()->id,
                    $allocLocationId,
                    $itemData['cost_price']
                );
            }
        }

        // ✅ UPDATE SUPPLIER BALANCE
        $balanceAmount = $grandTotal - $amountPaid;
        if ($balanceAmount > 0 && $request->supplier_id) {
            $this->updateSupplierBalance($shop->id, $request->supplier_id, $balanceAmount);
        }
        // ✅ RECORD PAYMENT if amount_paid > 0
if ($amountPaid > 0) {
    Payment::create([
        'shop_id'          => $shop->id,
        'supplier_id'      => $purchase->supplier_id,
        'user_id'          => $request->user()->id,

        'payment_type'     => 'supplier_payment',
        'status'           => 'completed',

        'payable_type'     => Purchase::class,
        'payable_id'       => $purchase->id,

        'amount'           => $amountPaid,
        'payment_method'   => $request->payment_method ?? 'cash',
        'payment_date'     => $request->purchase_date ?? now()->toDateString(),
        'reference_number' => 'PUR-' . $purchaseOrderNumber,
        'notes'            => 'Payment made ' . $purchaseOrderNumber,
    ]);
}

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Purchase created successfully',
            'data' => $purchase->load(['supplier', 'items.product']),
        ], 201);
    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Purchase store error: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => 'Failed to create purchase'], 500);
    }
}
    /**
     * Get single purchase
     */
    public function show(Request $request, $id)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $purchase = Purchase::where('shop_id', $shop->id)
    ->with(['supplier', 'shop', 'items.product.brand', 'items.product.category', 'items.location'])
    ->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $purchase,
            ]);
        } catch (\Exception $e) {
            Log::error('Purchase show error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Purchase not found'], 404);
        }
    }

    public function indexWithTrashed(Request $request)
{
    try {
        $shopId = $request->header('X-Shop-Id') ?? $request->get('shop_id');
        
        if (!$shopId) {
            return response()->json([
                'success' => false,
                'message' => 'Shop ID is required',
            ], 400);
        }

        $perPage = $request->get('per_page', 20);
        $search = $request->get('search');
        $dateRange = $request->get('date_range');
        $fromDate = $request->get('from_date');
        $toDate = $request->get('to_date');

        $query = Purchase::with(['supplier', 'user'])
            ->where('shop_id', $shopId)
            ->withTrashed();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('purchase_order_number', 'like', "%{$search}%")
                  ->orWhereHas('supplier', function ($q) use ($search) {
                      $q->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($dateRange) {
            switch ($dateRange) {
                case 'today':
                    $query->whereDate('purchase_date', today());
                    break;
                case 'week':
                    $query->whereDate('purchase_date', '>=', today()->subWeek());
                    break;
                case 'month':
                    $query->whereDate('purchase_date', '>=', today()->subMonth());
                    break;
                case 'custom':
                    if ($fromDate) {
                        $query->whereDate('purchase_date', '>=', $fromDate);
                    }
                    if ($toDate) {
                        $query->whereDate('purchase_date', '<=', $toDate);
                    }
                    break;
            }
        }

        $purchases = $query->orderBy('purchase_date', 'desc')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $purchases,
        ]);
    } catch (\Exception $e) {
        \Log::error('Purchase indexWithTrashed error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to load purchases with trashed: ' . $e->getMessage(),
        ], 500);
    }
}

    /**
     * Update a purchase
     */
    public function update(Request $request, $id)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            // Stock-in bills from the Inventory module are changed / deleted only in Inventory (no-op for other purchases)
            if ($this->isInventoryPurchase((int) $id)) {
                return response()->json(['success' => false, 'message' => 'This bill was created in Inventory › Stock-In. Change or delete it there. Payments can still be made here.'], 422);
            }


            $purchase = Purchase::where('shop_id', $shop->id)->findOrFail($id);

            if ($purchase->status !== 'pending' && $purchase->status !== 'completed') {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot edit a ' . $purchase->status . ' purchase'
                ], 422);
            }

            $validator = Validator::make($request->all(), [
                'supplier_id' => 'nullable|exists:suppliers,id',
                'purchase_date' => 'required|date',
                'items' => 'required|array|min:1',
                'items.*.product_id' => 'required|exists:products,id',
                'items.*.quantity' => 'required|numeric|min:1',
                'items.*.cost_price' => 'required|numeric|min:0',
                'items.*.sale_price' => 'nullable|numeric|min:0',
                'items.*.line_total' => 'required|numeric|min:0',
                'items.*.location_id' => 'nullable|exists:locations,id',
                'expense_total' => 'nullable|numeric|min:0',
                'expenses' => 'nullable|array',
                'subtotal' => 'required|numeric|min:0',
                'discount_type' => 'nullable|in:fixed,percentage',
                'discount_value' => 'nullable|numeric|min:0',
                'grand_total' => 'required|numeric|min:0',
                'amount_paid' => 'nullable|numeric|min:0',
                'payment_method' => 'nullable|string|max:255',
                'notes' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json(['success' => false, 'message' => 'Please check your input'], 422);
            }

            $amountPaid = $request->amount_paid ?? 0;
            $grandTotal = $request->grand_total ?? 0;
            
            if ($amountPaid > $grandTotal) {
                return response()->json([
                    'success' => false,
                    'message' => 'Amount paid cannot exceed grand total'
                ], 422);
            }

            DB::beginTransaction();

            // ✅ Get old supplier balance to reverse
            $oldSupplier = Supplier::where('shop_id', $shop->id)->find($purchase->supplier_id);
            if ($oldSupplier && $purchase->supplier_id) {
                $oldBalance = $purchase->total - $purchase->paid;
                $oldSupplier->balance = max(0, ($oldSupplier->balance ?? 0) - $oldBalance);
                $oldSupplier->save();
            }

            // Reverse stock from old items
            $oldItems = $purchase->items;
            foreach ($oldItems as $oldItem) {
                $product = Product::where('shop_id', $shop->id)
                    ->where('id', $oldItem->product_id)
                    ->first();
                if ($product) {
                    $this->reverseProductStockAndCreateMovement(
                        $shop,
                        $product,
                        (float) $oldItem->quantity,
                        (float) ($oldItem->quantity_1 ?? 0),
                        (float) ($oldItem->quantity_2 ?? 0),
                        $purchase,
                        'purchase_edit_reversal',
                        "Purchase #{$purchase->purchase_order_number} edited — reversing prior stock",
                        $request->user()->id,
                        $oldItem->location_id ?? null
                    );
                }
            }

            PurchaseItem::where('purchase_id', $purchase->id)->delete();

            $purchase->update([
                'supplier_id' => $request->supplier_id,
                'purchase_date' => $request->purchase_date,
                'subtotal' => $request->subtotal,
                'expense_total' => $request->expense_total ?? 0,
                'expenses' => $request->expenses ?? [],
                'discount_type' => $request->discount_type ?? 'fixed',
                'discount_value' => $request->discount_value ?? 0,
                'total' => $request->grand_total ?? $request->subtotal ?? 0, 
                'paid' => $amountPaid,
                'balance' => $grandTotal - $amountPaid,
                'payment_method' => $request->payment_method,
                'notes' => $request->notes,
                'updated_by' => $request->user()->id,
            ]);

            // Create new items and update stock.
            // FIX: mirrors store() — reads quantity_1/quantity_2/unit_1/unit_2
            // (previously dropped entirely on edit), splits across the
            // 'allocations' array when a line is spread over multiple
            // locations (previously always collapsed to one location_id),
            // and logs one StockMovement PER allocation so per-location
            // stock history stays accurate.
            foreach ($request->items as $itemData) {

                $product = Product::where('shop_id', $shop->id)
                    ->where('id', $itemData['product_id'])
                    ->first();

                if (!$product) {
                    continue;
                }

                $isFeedFodder = !empty($product->unit_1) && !empty($product->unit_2);
                $quantity = $itemData['quantity'];
                $quantity1 = $itemData['quantity_1'] ?? 0;
                $quantity2 = $itemData['quantity_2'] ?? 0;

                $stockBefore = $product->stock_quantity ?? 0;

                // Apply the FULL line quantity to the product once.
                $product->stock_quantity = $stockBefore + $quantity;

                if ($isFeedFodder) {
                    if ($quantity1 > 0) {
                        $product->stock_quantity_1 = ($product->stock_quantity_1 ?? 0) + $quantity1;
                    } else {
                        $product->stock_quantity_1 = ($product->stock_quantity_1 ?? 0) + $quantity;
                    }

                    if ($quantity2 > 0) {
                        $product->stock_quantity_2 = ($product->stock_quantity_2 ?? 0) + $quantity2;
                    } elseif ($quantity1 > 0) {
                        $conversionRate = $product->conversion_rate ?? 40;
                        $product->stock_quantity_2 = ($product->stock_quantity_2 ?? 0) + ($quantity1 * $conversionRate);
                    } else {
                        $conversionRate = $product->conversion_rate ?? 40;
                        $product->stock_quantity_2 = ($product->stock_quantity_2 ?? 0) + ($quantity * $conversionRate);
                    }
                }

                $product->purchase_price = $itemData['cost_price'];
                if (isset($itemData['sale_price']) && $itemData['sale_price'] > 0) {
                    $product->selling_price = $itemData['sale_price'];
                }
                $product->save();

                $allocations = (!empty($itemData['allocations']) && is_array($itemData['allocations']))
                    ? $itemData['allocations']
                    : [[
                        'location_id' => $itemData['location_id'] ?? null,
                        'allocated_quantity' => $quantity,
                    ]];

                foreach ($allocations as $allocation) {
                    $allocQty = (float) ($allocation['allocated_quantity'] ?? $allocation['quantity'] ?? 0);
                    $allocLocationId = $allocation['location_id'] ?? null;

                    if ($allocQty <= 0) {
                        continue;
                    }

                    $ratio = $quantity > 0 ? $allocQty / $quantity : 0;

                    PurchaseItem::create([
                        'purchase_id' => $purchase->id,
                        'product_id' => $itemData['product_id'],
                        'shop_id' => $shop->id,
                        'location_id' => $allocLocationId,
                        'quantity' => $allocQty,
                        'quantity_1' => $isFeedFodder ? round($quantity1 * $ratio, 2) : 0,
                        'quantity_2' => $isFeedFodder ? round($quantity2 * $ratio, 2) : 0,
                        'unit_1' => $itemData['unit_1'] ?? null,
                        'unit_2' => $itemData['unit_2'] ?? null,
                        'cost_price' => $itemData['cost_price'],
                        'unit_price' => $itemData['sale_price'] ?? 0,
                        'total' => round(($itemData['line_total'] ?? 0) * $ratio, 2),
                    ]);

                    $this->createStockMovement(
                        $shop,
                        $product,
                        $allocQty,
                        $stockBefore,
                        $product->stock_quantity,
                        $purchase,
                        'purchase_edit',
                        "Purchase #{$purchase->purchase_order_number} edited — applying updated stock",
                        $request->user()->id,
                        $allocLocationId,
                        $itemData['cost_price']
                    );
                }
            }

            // ✅ Update new supplier balance
            $newBalanceAmount = $grandTotal - $amountPaid;
            if ($newBalanceAmount > 0 && $request->supplier_id) {
                $this->updateSupplierBalance($shop->id, $request->supplier_id, $newBalanceAmount);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Purchase updated successfully',
                'data' => $purchase->load(['supplier', 'items.product']),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Purchase update error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to update purchase'], 500);
        }
    }

/**
     * Pay purchases (Full Payment)
     */
    public function payPurchases(Request $request)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $validator = Validator::make($request->all(), [
                'billIds'      => 'required|array|min:1',
                'billIds.*'    => 'exists:purchases,id',
                'paymentMethod'=> 'nullable|string',
                'notes'        => 'nullable|string',
                'payment_date' => 'nullable|string',
                'paymentDate'  => 'nullable|string',
                'date'         => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
            }

            $rawDate = $request->input('payment_date') 
                ?? $request->input('paymentDate') 
                ?? $request->input('date')
                ?? $request->input('transaction_date');

            if (!empty($rawDate)) {
                $paymentDateTime = str_contains((string)$rawDate, ':')
                    ? \Illuminate\Support\Carbon::parse($rawDate)
                    : \Illuminate\Support\Carbon::parse($rawDate)->startOfDay();
            } else {
                $paymentDateTime = now();
            }

            DB::beginTransaction();

            $purchases = Purchase::where('shop_id', $shop->id)
                ->whereIn('id', $request->billIds)
                ->get();

            $totalPaid = 0;
            $paidCount = 0;

            foreach ($purchases as $purchase) {
                $balance = $purchase->total - $purchase->paid;
                if ($balance <= 0) continue;

                $purchase->paid += $balance;
                $purchase->balance = $purchase->total - $purchase->paid;
                $purchase->save();

                $referenceNumber = 'PAY-' . strtoupper(uniqid()) . '-' . $purchase->id;

                $payment = new Payment([
                    'shop_id'          => $shop->id,
                    'user_id'          => $request->user()->id,
                    'supplier_id'      => $purchase->supplier_id,
                    'payment_type'     => 'supplier_payment',
                    'payable_type'     => Purchase::class,
                    'payable_id'       => $purchase->id,
                    'amount'           => $balance,
                    'payment_method'   => $request->paymentMethod ?? 'cash',
                    'reference_number' => $referenceNumber,
                    'payment_date'     => $paymentDateTime->toDateTimeString(),
                    'status'           => 'completed',
                    'notes'            => $request->notes ?? 'Full payment for purchase #' . $purchase->purchase_order_number,
                ]);

                // Ensure custom created_at timestamp is preserved
                $payment->timestamps = false;
                $payment->created_at = $paymentDateTime;
                $payment->updated_at = $paymentDateTime;
                $payment->save();

                if ($purchase->supplier_id) {
                    $supplier = Supplier::where('shop_id', $shop->id)->find($purchase->supplier_id);
                    if ($supplier) {
                        $supplier->balance = max(0, ($supplier->balance ?? 0) - $balance);
                        $supplier->save();
                    }
                }

                $totalPaid += $balance;
                $paidCount++;
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => $paidCount . ' purchase(s) paid successfully',
                'data' => [
                    'paid_count' => $paidCount,
                    'total_paid' => $totalPaid,
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Pay purchases error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to record payment'], 500);
        }
    }

    /**
     * Partial pay purchases
     */
    public function partialPayPurchases(Request $request)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $validator = Validator::make($request->all(), [
                'billPayments'          => 'required|array|min:1',
                'billPayments.*.billId' => 'required|exists:purchases,id',
                'billPayments.*.amount' => 'required|numeric|min:0.01',
                'paymentMethod'        => 'nullable|string',
                'notes'                 => 'nullable|string',
                'payment_date'          => 'nullable|string',
                'paymentDate'           => 'nullable|string',
                'date'                  => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
            }

            $rawDate = $request->input('payment_date') 
                ?? $request->input('paymentDate') 
                ?? $request->input('date')
                ?? $request->input('transaction_date');

            if (!empty($rawDate)) {
                $paymentDateTime = str_contains((string)$rawDate, ':')
                    ? \Illuminate\Support\Carbon::parse($rawDate)
                    : \Illuminate\Support\Carbon::parse($rawDate)->startOfDay();
            } else {
                $paymentDateTime = now();
            }

            DB::beginTransaction();

            $totalPaid = 0;
            $paidCount = 0;

            foreach ($request->billPayments as $paymentData) {
                $purchase = Purchase::where('shop_id', $shop->id)
                    ->where('id', $paymentData['billId'])
                    ->first();

                if (!$purchase) continue;

                $balance = $purchase->total - $purchase->paid;
                $amount = (float) $paymentData['amount'];

                if ($amount > $balance || $amount <= 0) {
                    continue;
                }

                $purchase->paid += $amount;
                $purchase->balance = $purchase->total - $purchase->paid;
                $purchase->save();

                $referenceNumber = 'PARTIAL-' . strtoupper(uniqid()) . '-' . $purchase->id;

                $payment = new Payment([
                    'shop_id'          => $shop->id,
                    'user_id'          => $request->user()->id,
                    'supplier_id'      => $purchase->supplier_id,
                    'payment_type'     => 'supplier_payment',
                    'payable_type'     => Purchase::class,
                    'payable_id'       => $purchase->id,
                    'amount'           => $amount,
                    'payment_method'   => $request->paymentMethod ?? 'cash',
                    'reference_number' => $referenceNumber,
                    'payment_date'     => $paymentDateTime->toDateTimeString(),
                    'status'           => 'completed',
                    'notes'            => $request->notes ?? 'Partial payment for purchase #' . $purchase->purchase_order_number,
                ]);

                // Ensure custom created_at timestamp is preserved
                $payment->timestamps = false;
                $payment->created_at = $paymentDateTime;
                $payment->updated_at = $paymentDateTime;
                $payment->save();

                if ($purchase->supplier_id) {
                    $supplier = Supplier::where('shop_id', $shop->id)->find($purchase->supplier_id);
                    if ($supplier) {
                        $supplier->balance = max(0, ($supplier->balance ?? 0) - $amount);
                        $supplier->save();
                    }
                }

                $totalPaid += $amount;
                $paidCount++;
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => $paidCount . ' purchase(s) partially paid',
                'data' => [
                    'paid_count' => $paidCount,
                    'total_paid' => $totalPaid,
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Partial pay purchases error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to record partial payment'], 500);
        }
    }    
    /**
 * Revert payment for a purchase
 */
public function revertPayment(Request $request, $id)
{
    try {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        $purchase = Purchase::where('shop_id', $shop->id)->findOrFail($id);

        $paidAmount = $purchase->paid ?? 0;
        if ($paidAmount <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'No payment to revert for this purchase'
            ], 422);
        }

        DB::beginTransaction();

        $totalReverted = 0;

        // Find all payments for this purchase
        $payments = Payment::where('shop_id', $shop->id)
            ->where('payable_id', $purchase->id)
            ->where('payable_type', Purchase::class)
            ->orderBy('created_at', 'desc')
            ->get();

        if ($payments->isNotEmpty()) {
            foreach ($payments as $payment) {
                $totalReverted += $payment->amount;
                $payment->delete();
            }
        } else {
            $totalReverted = $purchase->paid;
        }

        // Reset the paid amount to 0
        $purchase->paid = 0;
        $purchase->balance = $purchase->total;
        $purchase->save();

        // Update supplier balance
        if ($purchase->supplier_id) {
            $supplier = Supplier::where('shop_id', $shop->id)->find($purchase->supplier_id);
            if ($supplier) {
                $supplier->balance = ($supplier->balance ?? 0) + $totalReverted;
                $supplier->save();
            }
        }

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Payment reverted successfully. Amount: Rs ' . number_format($totalReverted, 2),
        ]);

    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Revert payment error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to revert payment'
        ], 500);
    }
}

/**
 * Delete a purchase (soft delete)
 */
public function destroy(Request $request, $id)
{
    try {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

            // Stock-in bills from the Inventory module are changed / deleted only in Inventory (no-op for other purchases)
            if ($this->isInventoryPurchase((int) $id)) {
                return response()->json(['success' => false, 'message' => 'This bill was created in Inventory › Stock-In. Change or delete it there. Payments can still be made here.'], 422);
            }


        $purchase = Purchase::where('shop_id', $shop->id)->findOrFail($id);

        if ($purchase->status === 'cancelled') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete a cancelled purchase'
            ], 422);
        }

        DB::beginTransaction();

        // ✅ Reverse supplier balance
        if ($purchase->supplier_id) {
            $supplier = Supplier::where('shop_id', $shop->id)->find($purchase->supplier_id);
            if ($supplier) {
                $balance = $purchase->total - $purchase->paid;
                if ($balance > 0) {
                    $supplier->balance = max(0, ($supplier->balance ?? 0) - $balance);
                    $supplier->save();
                }
            }
        }

        // ✅ Reverse stock for all items
        foreach ($purchase->items as $item) {
            $product = Product::where('shop_id', $shop->id)
                ->where('id', $item->product_id)
                ->first();
            if ($product) {
                // ✅ Use the fixed reversal method
                $this->reverseProductStockAndCreateMovement(
                    $shop,
                    $product,
                    (float) $item->quantity,
                    (float) ($item->quantity_1 ?? 0),
                    (float) ($item->quantity_2 ?? 0),
                    $purchase,
                    'purchase_reversal',
                    "Purchase deleted #{$purchase->purchase_order_number}",
                    $request->user()->id,
                    $item->location_id ?? null
                );
            }
        }

        $purchase->delete();

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Purchase deleted successfully. Stock and supplier balance reversed.',
        ]);
    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Purchase delete error: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => 'Failed to delete purchase'], 500);
    }
}
    /**
     * Bulk delete purchases
     */
    public function bulkDelete(Request $request)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $ids = $request->input('ids', []);
            
            if (empty($ids) || !is_array($ids)) {
                $ids = $request->all();
                if (isset($ids['ids']) && is_array($ids['ids'])) {
                    $ids = $ids['ids'];
                }
            }
            
            if (empty($ids) || !is_array($ids)) {
                return response()->json(['success' => false, 'message' => 'Please select purchases to delete'], 422);
            }

            DB::beginTransaction();

            $purchases = Purchase::where('shop_id', $shop->id)
                ->whereIn('id', $ids)
                ->get();

            // Inventory stock-in bills are never bulk-deleted here (no-op for other purchases)
            $purchases = $purchases->reject(fn ($p) => $this->isInventoryPurchase((int) $p->id))->values();

            $deletedCount = 0;

            foreach ($purchases as $purchase) {
                $hasSales = false;
                foreach ($purchase->items as $item) {
                    $hasSales = SaleItem::where('product_id', $item->product_id)
                        ->whereHas('sale', function ($q) use ($shop) {
                            $q->where('shop_id', $shop->id);
                        })
                        ->exists();
                    
                    if ($hasSales) {
                        break;
                    }
                }
                
                if ($hasSales) {
                    continue;
                }

                // ✅ Reverse supplier balance
                if ($purchase->supplier_id) {
                    $supplier = Supplier::where('shop_id', $shop->id)->find($purchase->supplier_id);
                    if ($supplier) {
                        $balance = $purchase->total - $purchase->paid;
                        $supplier->balance = max(0, ($supplier->balance ?? 0) - $balance);
                        $supplier->save();
                    }
                }

                foreach ($purchase->items as $item) {
                    $product = Product::where('shop_id', $shop->id)
                        ->where('id', $item->product_id)
                        ->first();
                    if ($product) {
                        $this->reverseProductStockAndCreateMovement(
                            $shop,
                            $product,
                            (float) $item->quantity,
                            (float) ($item->quantity_1 ?? 0),
                            (float) ($item->quantity_2 ?? 0),
                            $purchase,
                            'purchase_reversal',
                            "Purchase deleted #{$purchase->purchase_order_number}",
                            $request->user()->id,
                            $item->location_id ?? null
                        );
                    }
                }
                $purchase->delete();
                $deletedCount++;
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => $deletedCount . ' purchase(s) deleted successfully',
                'data' => ['deleted_count' => $deletedCount],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Bulk delete error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to delete purchases'], 500);
        }
    }

    /**
     * Restore a soft deleted purchase
     */
    public function restore(Request $request, $id)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            // Stock-in bills from the Inventory module are changed / deleted only in Inventory (no-op for other purchases)
            if ($this->isInventoryPurchase((int) $id)) {
                return response()->json(['success' => false, 'message' => 'This bill was created in Inventory › Stock-In. Change or delete it there. Payments can still be made here.'], 422);
            }


            $purchase = Purchase::where('shop_id', $shop->id)
                ->withTrashed()
                ->findOrFail($id);

            if (!$purchase->trashed()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Purchase is not deleted'
                ], 422);
            }

            DB::beginTransaction();

            // ✅ Restore supplier balance
            if ($purchase->supplier_id) {
                $supplier = Supplier::where('shop_id', $shop->id)->find($purchase->supplier_id);
                if ($supplier) {
                    $balance = $purchase->total - $purchase->paid;
                    $supplier->balance = ($supplier->balance ?? 0) + $balance;
                    $supplier->save();
                }
            }

            $items = $purchase->items;
            foreach ($items as $item) {
                $product = Product::where('shop_id', $shop->id)
                    ->where('id', $item->product_id)
                    ->first();
                if ($product) {
                    $this->updateProductStockAndCreateMovement(
                        $shop,
                        $product,
                        (float) $item->quantity,
                        (float) ($item->quantity_1 ?? 0),
                        (float) ($item->quantity_2 ?? 0),
                        $purchase,
                        'purchase_restore',
                        "Purchase restored #{$purchase->purchase_order_number}",
                        $request->user()->id,
                        $item->location_id ?? null,
                        $item->cost_price ?? null,
                        $item->unit_price ?? 0
                    );
                }
            }

            $purchase->restore();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Purchase restored successfully',
                'data' => $purchase->load(['supplier', 'items.product']),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Purchase restore error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to restore purchase'], 500);
        }
    }

    /**
     * Permanently delete a purchase (Super Admin only)
     */
    public function forceDelete(Request $request, $id)
    {
        try {
            if (!$request->user()->hasRole('super_admin')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Only Super Admin can permanently delete purchases'
                ], 403);
            }

            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            // Stock-in bills from the Inventory module are changed / deleted only in Inventory (no-op for other purchases)
            if ($this->isInventoryPurchase((int) $id)) {
                return response()->json(['success' => false, 'message' => 'This bill was created in Inventory › Stock-In. Change or delete it there. Payments can still be made here.'], 422);
            }


            $purchase = Purchase::where('shop_id', $shop->id)
                ->withTrashed()
                ->findOrFail($id);

            DB::beginTransaction();

            if (!$purchase->trashed()) {
                // FIX: was only decrementing stock_quantity directly,
                // ignoring stock_quantity_1/2 for Feed/Fodder entirely.
                // Now reuses the same reversal helper as destroy()/bulkDelete().
                $items = $purchase->items;
                foreach ($items as $item) {
                    $product = Product::where('shop_id', $shop->id)
                        ->where('id', $item->product_id)
                        ->first();
                    if ($product) {
                        $this->reverseProductStockAndCreateMovement(
                            $shop,
                            $product,
                            (float) $item->quantity,
                            (float) ($item->quantity_1 ?? 0),
                            (float) ($item->quantity_2 ?? 0),
                            $purchase,
                            'purchase_force_delete',
                            "Purchase permanently deleted #{$purchase->purchase_order_number}",
                            $request->user()->id,
                            $item->location_id ?? null
                        );
                    }
                }
            }

            PurchaseItem::where('purchase_id', $purchase->id)->forceDelete();
            $purchase->forceDelete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Purchase permanently deleted',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Purchase force delete error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to permanently delete purchase'], 500);
        }
    }

/**
 * Resolve shop from request
 */
protected function resolveShop(Request $request): ?\App\Models\Shop
{
    $shopId = $request->query('shop_id') 
        ?? $request->header('X-Shop-Id') 
        ?? $request->input('shop_id');
    
    if (!$shopId) {
        return null;
    }
    
    return \App\Models\Shop::find($shopId);
}

    /** True when the purchase is a stock-in bill created by the Inventory module. */
    protected function isInventoryPurchase(int $purchaseId): bool
    {
        return \Illuminate\Support\Facades\Schema::hasTable('inventory_movements')
            && DB::table('inventory_movements')->where('purchase_id', $purchaseId)->exists();
    }
}
