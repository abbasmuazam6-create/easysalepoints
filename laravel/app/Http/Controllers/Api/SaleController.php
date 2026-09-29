<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Payment;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    /**
     * Get all sales with pagination
     */
    public function index(Request $request)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $query = Sale::where('shop_id', $shop->id)
    ->with(['customer', 'items.product.category'])
    ->withCount('items');

            if ($request->search) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->whereLike('invoice_number', "%{$search}%")
                        ->orWhereHas('customer', function ($sq) use ($search) {
                            $sq->whereLike('name', "%{$search}%");
                        });
                });
            }

            if ($request->status) {
                if ($request->status === 'paid') {
                    $query->whereColumn('paid', '>=', 'total');
                } elseif ($request->status === 'unpaid') {
                    $query->where('paid', '<=', 0);
                } elseif ($request->status === 'partial') {
                    $query->where('paid', '>', 0)
                        ->whereColumn('paid', '<', 'total');
                }
            }

            if ($request->from_date) {
                $query->whereDate('sale_date', '>=', $request->from_date);
            }
            if ($request->to_date) {
                $query->whereDate('sale_date', '<=', $request->to_date);
            }

            if ($request->customer_id) {
                $query->where('customer_id', $request->customer_id);
            }

            $sales = $query->orderByDesc('sale_date')->paginate($request->per_page ?? 20);

            return response()->json([
                'success' => true,
                'data' => $sales,
            ]);
        } catch (\Exception $e) {
            Log::error('Sale index error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Get customer balance
     */
    public function getCustomerBalance(Request $request, $customerId)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $customer = Customer::where('shop_id', $shop->id)->findOrFail($customerId);

            $balance = Sale::where('shop_id', $shop->id)
                ->where('customer_id', $customerId)
                ->where('status', '!=', 'cancelled')
                ->sum(DB::raw('total - paid'));

            return response()->json([
                'success' => true,
                'data' => [
                    'balance' => max(0, $balance),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Get customer balance error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

/**
 * Store a new sale
 */
public function store(Request $request)
{
    try {
        $shop = $this->resolveShop($request);

        if (!$shop) {
            return response()->json([
                'success' => false,
                'message' => 'No shop selected'
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'customer_id' => 'nullable|exists:customers,id',
            'sale_date' => 'required|date',

            'items' => 'required|array|min:1',

            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.cost_price' => 'nullable|numeric|min:0',
            'items.*.line_total' => 'required|numeric|min:0',

            // Auto Parts location
            'items.*.location_id' => 'nullable|exists:locations,id',

            // Feed/Fodder two units
            'items.*.quantity_1' => 'nullable|numeric|min:0',
            'items.*.quantity_2' => 'nullable|numeric|min:0',
            'items.*.unit_1' => 'nullable|string|max:255',
            'items.*.unit_2' => 'nullable|string|max:255',
            'items.*.selected_unit' => 'nullable|string|in:kg,unit1',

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
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $amountPaid = (float) ($request->amount_paid ?? 0);
        $grandTotal = (float) ($request->grand_total ?? 0);

        /*
        |--------------------------------------------------------------------------
        | Walk-in customer must pay completely
        |--------------------------------------------------------------------------
        */
        $isWalkIn = !$request->customer_id;

        if ($isWalkIn && $amountPaid < $grandTotal) {
            return response()->json([
                'success' => false,
                'message' => 'Walk-in customers must pay the full amount'
            ], 422);
        }

        if ($amountPaid > $grandTotal) {
            return response()->json([
                'success' => false,
                'message' => 'Amount paid cannot exceed grand total'
            ], 422);
        }

        DB::beginTransaction();

        /*
        |--------------------------------------------------------------------------
        | Create Sale
        |--------------------------------------------------------------------------
        */
        $sale = Sale::create([
            'shop_id' => $shop->id,
            'customer_id' => $request->customer_id,
            'user_id' => $request->user()->id,
            'sale_date' => $request->sale_date,

            'subtotal' => $request->subtotal,

            'expense_total' => $request->expense_total ?? 0,
            'expenses' => $request->expenses ?? [],
            'apply_expense_to_price' => $request->apply_expense_to_price ?? false,

            'discount_type' => $request->discount_type ?? 'fixed',
            'discount_value' => $request->discount_value ?? 0,

            'total' => $grandTotal,
            'paid' => $amountPaid,
            'balance' => $grandTotal - $amountPaid,

            'payment_method' => $request->payment_method ?? 'cash',
            'notes' => $request->notes,

            'status' => 'completed',

            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        /*
        |--------------------------------------------------------------------------
        | Process Sale Items
        |--------------------------------------------------------------------------
        */
        foreach ($request->items as $itemData) {

            /*
            |--------------------------------------------------------------------------
            | Get product belonging to current shop
            |--------------------------------------------------------------------------
            */
            $product = Product::where('shop_id', $shop->id)
                ->where('id', $itemData['product_id'])
                ->first();

            if (!$product) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Product not found: ' . $itemData['product_id']
                ], 422);
            }

            /*
            |--------------------------------------------------------------------------
            | Detect Feed/Fodder
            |--------------------------------------------------------------------------
            |
            | Feed/Fodder uses:
            |   quantity_1 = Unit 1 (e.g. Bags)
            |   quantity_2 = Unit 2 (e.g. KG)
            |
            | It does NOT use:
            |   FIFO batches
            |   locations
            |
            |--------------------------------------------------------------------------
            */
            $isFodder = $product->shop_type === 'feed-fodder';

            $locationId = $itemData['location_id'] ?? null;

            $quantity = (float) ($itemData['quantity'] ?? 0);
            $quantity1 = (float) ($itemData['quantity_1'] ?? 0);
            $quantity2 = (float) ($itemData['quantity_2'] ?? 0);

            $totalCost = 0;

            /*
            |--------------------------------------------------------------------------
            | FEED & FODDER
            |--------------------------------------------------------------------------
            */
            if ($isFodder) {

                /*
                |--------------------------------------------------------------------------
                | Fodder does NOT use location
                |--------------------------------------------------------------------------
                */
                $locationId = null;

                /*
                |--------------------------------------------------------------------------
                | Validate at least one actual fodder quantity
                |--------------------------------------------------------------------------
                */
                if ($quantity1 <= 0 && $quantity2 <= 0) {
                    DB::rollBack();

                    return response()->json([
                        'success' => false,
                        'message' => "Please enter Bags or KG quantity for product: {$product->name}"
                    ], 422);
                }

                /*
                |--------------------------------------------------------------------------
                | Current stock
                |--------------------------------------------------------------------------
                */
                $availableUnit1 = (float) ($product->stock_quantity_1 ?? 0);
                $availableUnit2 = (float) ($product->stock_quantity_2 ?? 0);

                /*
                |--------------------------------------------------------------------------
                | Check Unit 1 stock
                |--------------------------------------------------------------------------
                */
                if ($quantity1 > $availableUnit1) {
                    DB::rollBack();

                    return response()->json([
                        'success' => false,
                        'message' =>
                            "Insufficient {$product->unit_1} stock for product: {$product->name}. " .
                            "Available: {$availableUnit1}, Requested: {$quantity1}"
                    ], 422);
                }

                /*
                |--------------------------------------------------------------------------
                | Check Unit 2 stock
                |--------------------------------------------------------------------------
                */
                if ($quantity2 > $availableUnit2) {
                    DB::rollBack();

                    return response()->json([
                        'success' => false,
                        'message' =>
                            "Insufficient {$product->unit_2} stock for product: {$product->name}. " .
                            "Available: {$availableUnit2}, Requested: {$quantity2}"
                    ], 422);
                }

                /*
                |--------------------------------------------------------------------------
                | Deduct Unit 1
                |--------------------------------------------------------------------------
                */
                if ($quantity1 > 0) {
                    $product->stock_quantity_1 =
                        $availableUnit1 - $quantity1;
                }

                /*
                |--------------------------------------------------------------------------
                | Deduct Unit 2
                |--------------------------------------------------------------------------
                */
                if ($quantity2 > 0) {
                    $product->stock_quantity_2 =
                        $availableUnit2 - $quantity2;
                }

                /*
                |--------------------------------------------------------------------------
                | Keep stock_quantity compatible
                |--------------------------------------------------------------------------
                |
                | For fodder, stock_quantity represents KG.
                |
                | IMPORTANT:
                | Do NOT calculate stock_quantity from Bags here.
                | Only deduct the actual KG sold.
                |
                |--------------------------------------------------------------------------
                */
                if ($quantity2 > 0) {
                    $product->stock_quantity =
                        max(0, (float) $product->stock_quantity - $quantity2);
                }

                /*
                |--------------------------------------------------------------------------
                | DO NOT TOUCH STOCK BATCHES FOR FODDER
                |--------------------------------------------------------------------------
                |
                | This is intentional.
                |
                | Fodder:
                |   stock_quantity_1 -> Bags
                |   stock_quantity_2 -> KG
                |
                | Auto Parts:
                |   stock_quantity -> FIFO batches
                |
                |--------------------------------------------------------------------------
                */

                Log::info('Feed/Fodder sale stock deducted', [
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'product' => $product->name,

                    'unit_1' => $product->unit_1,
                    'quantity_1_sold' => $quantity1,
                    'remaining_unit_1' => $product->stock_quantity_1,

                    'unit_2' => $product->unit_2,
                    'quantity_2_sold' => $quantity2,
                    'remaining_unit_2' => $product->stock_quantity_2,

                    'remaining_stock_quantity' => $product->stock_quantity,
                ]);

                /*
                |--------------------------------------------------------------------------
                | Save fodder product
                |--------------------------------------------------------------------------
                */
                $product->save();

            }

            /*
            |--------------------------------------------------------------------------
            | AUTO PARTS
            |--------------------------------------------------------------------------
            |
            | Auto Parts keeps the existing FIFO + location behavior.
            |
            |--------------------------------------------------------------------------
            */
            else {

                /*
                |--------------------------------------------------------------------------
                | Check regular stock
                |--------------------------------------------------------------------------
                */
                $availableStock = (float) $product->stock_quantity;

                if ($quantity > $availableStock) {
                    DB::rollBack();

                    return response()->json([
                        'success' => false,
                        'message' =>
                            "Insufficient stock for product: {$product->name}. " .
                            "Available: {$availableStock}, Requested: {$quantity}"
                    ], 422);
                }

                /*
                |--------------------------------------------------------------------------
                | FIFO stock deduction
                |--------------------------------------------------------------------------
                */
                $remainingQty = $quantity;
                $totalCost = 0;

                /*
                |--------------------------------------------------------------------------
                | IMPORTANT:
                | Only Auto Parts enters this query.
                |
                | Fodder never touches these batches.
                |--------------------------------------------------------------------------
                */
                $stockBatches = StockMovement::where('shop_id', $shop->id)
                    ->where('product_id', $product->id)
                    ->where('quantity', '>', 0)
                    ->orderBy('created_at', 'asc')
                    ->lockForUpdate()
                    ->get();

                foreach ($stockBatches as $batch) {

                    if ($remainingQty <= 0) {
                        break;
                    }

                    $batchQuantity = (float) $batch->quantity;

                    $deductQty = min(
                        $remainingQty,
                        $batchQuantity
                    );

                    $costPrice = (float) ($batch->cost_price ?? 0);

                    /*
                    |--------------------------------------------------------------------------
                    | Reduce original FIFO batch
                    |--------------------------------------------------------------------------
                    */
                    $batch->quantity =
                        $batchQuantity - $deductQty;

                    $batch->save();

                    /*
                    |--------------------------------------------------------------------------
                    | Calculate cost
                    |--------------------------------------------------------------------------
                    */
                    $totalCost +=
                        $deductQty * $costPrice;

                    $remainingQty -= $deductQty;

                    /*
                    |--------------------------------------------------------------------------
                    | Create negative sale movement
                    |--------------------------------------------------------------------------
                    */
                    StockMovement::create([
                        'shop_id' => $shop->id,
                        'product_id' => $product->id,
                        'user_id' => $request->user()->id,

                        'type' => 'sale',

                        'quantity' => -$deductQty,

                        'cost_price' => $costPrice,

                        'reference_type' => Sale::class,
                        'reference_id' => $sale->id,

                        'location_id' =>
                            $locationId ?? $batch->location_id,

                        'notes' =>
                            "Sale #{$sale->invoice_number} - Batch deduction",
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Make sure FIFO had enough stock
                |--------------------------------------------------------------------------
                */
                if ($remainingQty > 0) {
                    DB::rollBack();

                    return response()->json([
                        'success' => false,
                        'message' =>
                            "Unable to deduct complete FIFO stock for product: {$product->name}. " .
                            "Remaining quantity: {$remainingQty}"
                    ], 422);
                }

                /*
                |--------------------------------------------------------------------------
                | Update Auto Parts main stock
                |--------------------------------------------------------------------------
                */
                $product->stock_quantity =
                    max(0, $availableStock - $quantity);

                $product->save();

                /*
                |--------------------------------------------------------------------------
                | Average cost price from FIFO
                |--------------------------------------------------------------------------
                */
                $averageCostPrice =
                    $quantity > 0
                        ? $totalCost / $quantity
                        : 0;

                Log::info('Auto Parts sale stock deducted using FIFO', [
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'product' => $product->name,
                    'quantity_sold' => $quantity,
                    'remaining_stock' => $product->stock_quantity,
                    'total_cost' => $totalCost,
                    'average_cost' => $averageCostPrice,
                    'location_id' => $locationId,
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Determine cost price
            |--------------------------------------------------------------------------
            */
            if ($isFodder) {

                /*
                |--------------------------------------------------------------------------
                | Fodder does not use FIFO batches.
                |
                | Use the cost price sent by frontend.
                | If unavailable, fall back to product purchase price.
                |--------------------------------------------------------------------------
                */
                $itemCostPrice =
                    isset($itemData['cost_price'])
                        ? (float) $itemData['cost_price']
                        : (float) ($product->purchase_price ?? 0);

            } else {

                /*
                |--------------------------------------------------------------------------
                | Auto Parts uses FIFO calculated cost
                |--------------------------------------------------------------------------
                */
                $itemCostPrice =
                    $quantity > 0
                        ? $totalCost / $quantity
                        : 0;
            }

            /*
            |--------------------------------------------------------------------------
            | Create Sale Item
            |--------------------------------------------------------------------------
            */
            SaleItem::create([
                'sale_id' => $sale->id,

                'product_id' => $product->id,

                'shop_id' => $shop->id,

                /*
                | Fodder = null location
                | Auto Parts = selected location
                */
                'location_id' => $isFodder
                    ? null
                    : $locationId,

                /*
                |--------------------------------------------------------------------------
                | Main quantity
                |--------------------------------------------------------------------------
                */
                'quantity' => $quantity,

                /*
                |--------------------------------------------------------------------------
                | Feed/Fodder quantities
                |--------------------------------------------------------------------------
                */
                'quantity_1' => $quantity1,
                'quantity_2' => $quantity2,

                'unit_1' =>
                    $itemData['unit_1']
                    ?? $product->unit_1
                    ?? null,

                'unit_2' =>
                    $itemData['unit_2']
                    ?? $product->unit_2
                    ?? null,

                /*
                |--------------------------------------------------------------------------
                | Price
                |--------------------------------------------------------------------------
                */
                'unit_price' =>
                    $itemData['unit_price'],

                'cost_price' =>
                    $itemCostPrice,

                'total' =>
                    $itemData['line_total'],

                'line_total' =>
                    $itemData['line_total'],

                'selected_unit' =>
                    $itemData['selected_unit'] ?? null,
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Update Customer Balance
        |--------------------------------------------------------------------------
        */
        if (
            $request->customer_id &&
            $grandTotal > $amountPaid
        ) {

            $customer = Customer::where('shop_id', $shop->id)
                ->where('id', $request->customer_id)
                ->first();

            if ($customer) {

                $customer->balance =
                    (float) ($customer->balance ?? 0)
                    + ($grandTotal - $amountPaid);

                $customer->save();
            }
        }


        /*
|--------------------------------------------------------------------------
| Record Payment if amount_paid > 0
|--------------------------------------------------------------------------
*/
if ($amountPaid > 0) {
    Payment::create([
        'shop_id'        => $shop->id,
        'customer_id'    => $request->customer_id,   // null for walk-in
        'user_id'        => $request->user()->id,

        'payable_type'   => Sale::class,             // 'App\Models\Sale'
        'payable_id'     => $sale->id,

        'amount'         => $amountPaid,
        'payment_method' => $request->payment_method ?? 'cash',
        'payment_date'   => $request->sale_date ?? now()->toDateString(),
        'reference_number' => 'SALE-' . $sale->invoice_number,
        'notes'          => 'Payment received for Sale #' . $sale->invoice_number,

        'created_by'     => $request->user()->id,
        'updated_by'     => $request->user()->id,
    ]);
}
        /*
        |--------------------------------------------------------------------------
        | Commit Transaction
        |--------------------------------------------------------------------------
        */
        DB::commit();

        /*
        |--------------------------------------------------------------------------
        | Return Sale
        |--------------------------------------------------------------------------
        */
        return response()->json([
            'success' => true,
            'message' => 'Sale completed successfully',

            'data' => $sale->load([
    'customer',
    'items.product.category',
]),

        ], 201);

    } catch (\Exception $e) {

        DB::rollBack();

        Log::error('Sale store error: ' . $e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
        ]);

        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ], 500);
    }
}
    /**
     * Get single sale
     */
    public function show(Request $request, $id)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $sale = Sale::where('shop_id', $shop->id)
                ->with(['customer', 'items.product.brand', 'items.product.category', 'items.location'])
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $sale,
            ]);
        } catch (\Exception $e) {
            Log::error('Sale show error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

/**
 * Hold a sale (Auto Parts only)
 */
public function hold(Request $request)
{
    try {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        $validator = Validator::make($request->all(), [
            'customer_id' => 'nullable|exists:customers,id',
            'sale_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.line_total' => 'required|numeric|min:0',
            'items.*.location_id' => 'nullable|exists:locations,id',
            'subtotal' => 'required|numeric|min:0',
            'grand_total' => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();

        // ✅ Generate hold reference
        $holdRef = 'HOLD-' . strtoupper(uniqid());

        // ✅ Create sale with 'hold' status (constraint updated to allow 'hold')
        $sale = Sale::create([
            'shop_id' => $shop->id,
            'customer_id' => $request->customer_id,
            'user_id' => $request->user()->id,
            'sale_date' => $request->sale_date,
            'subtotal' => $request->subtotal,
            'expense_total' => $request->expense_total ?? 0,
            'expenses' => $request->expenses ?? [],
            'apply_expense_to_price' => $request->apply_expense_to_price ?? false,
            'discount_type' => $request->discount_type ?? 'fixed',
            'discount_value' => $request->discount_value ?? 0,
            'total' => $request->grand_total ?? 0,
            'paid' => 0,
            'balance' => $request->grand_total ?? 0,
            'payment_method' => 'hold',
            'notes' => $request->notes ?? 'Held sale - ' . $holdRef,
            'status' => 'hold',  // ✅ Status 'hold' is now allowed by constraint
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        // ✅ Save items
        foreach ($request->items as $itemData) {
            SaleItem::create([
                'sale_id' => $sale->id,
                'product_id' => $itemData['product_id'],
                'shop_id' => $shop->id,
                'location_id' => $itemData['location_id'] ?? null,
                'quantity' => $itemData['quantity'] ?? 0,
                'quantity_1' => $itemData['quantity_1'] ?? 0,
                'quantity_2' => $itemData['quantity_2'] ?? 0,
                'unit_1' => $itemData['unit_1'] ?? null,
                'unit_2' => $itemData['unit_2'] ?? null,
                'unit_price' => $itemData['unit_price'] ?? 0,
                'cost_price' => 0,
                'total' => $itemData['line_total'] ?? 0,
                'line_total' => $itemData['line_total'] ?? 0,
            ]);
        }

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Sale held successfully',
            'data' => $sale->load(['customer', 'items.product.category']),
        ], 201);

    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Hold sale error: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

/**
 * Get all held sales
 */
public function getHeldSales(Request $request)
{
    try {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        // ✅ Get sales with status 'hold'
        $heldSales = Sale::where('shop_id', $shop->id)
            ->where('status', 'hold')
            ->with(['customer', 'items.product.category'])
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $heldSales,
        ]);

    } catch (\Exception $e) {
        Log::error('Get held sales error: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

/**
 * Delete a held sale
 */
public function deleteHeldSale(Request $request, $id)
{
    try {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        // ✅ Find sale with status 'hold'
        $sale = Sale::where('shop_id', $shop->id)
            ->where('status', 'hold')
            ->findOrFail($id);

        // ✅ Delete items first
        SaleItem::where('sale_id', $sale->id)->delete();
        
        // ✅ Delete the sale
        $sale->delete();

        return response()->json([
            'success' => true,
            'message' => 'Held sale deleted successfully',
        ]);

    } catch (\Exception $e) {
        Log::error('Delete held sale error: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

    /**
     * Delete a sale (soft delete) and revert stock.
     *
     * FIX: This method is now shop-type aware, mirroring store().
     *
     *  - Auto Parts: restores product.stock_quantity AND creates a
     *    reversal StockMovement that carries the ORIGINAL cost_price
     *    (from the sale item) instead of a null/zero cost, so future
     *    FIFO average-cost calculations stay accurate.
     *
     *  - Feed/Fodder: restores stock_quantity_1 (Bags) and
     *    stock_quantity_2 (KG) independently using the sale item's own
     *    quantity_1 / quantity_2 — NOT the generic 'quantity' field,
     *    which for fodder does not represent real stock. Also mirrors
     *    the stock_quantity KG field the same way store() deducted it.
     */
    public function destroy(Request $request, $id)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $sale = Sale::where('shop_id', $shop->id)->findOrFail($id);

            if ($sale->status === 'cancelled') {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete a cancelled sale'
                ], 422);
            }

            DB::beginTransaction();

            // Reverse customer balance
            if ($sale->customer_id && $sale->balance > 0) {
                $customer = Customer::find($sale->customer_id);
                if ($customer) {
                    $customer->balance -= $sale->balance;
                    $customer->save();
                }
            }

            // Restore stock
            $items = $sale->items;
            foreach ($items as $item) {
                $product = Product::where('shop_id', $shop->id)
                    ->where('id', $item->product_id)
                    ->first();

                if (!$product) {
                    continue;
                }

                $isFodder = $product->shop_type === 'feed-fodder';

                if ($isFodder) {
                    /*
                    |----------------------------------------------------------------
                    | FEED & FODDER REVERSAL
                    |----------------------------------------------------------------
                    | Restore Bags and KG independently, exactly mirroring how
                    | store() deducted them. Do NOT touch stock_quantity_1/2
                    | using the generic 'quantity' field — that field does not
                    | represent real fodder stock.
                    |----------------------------------------------------------------
                    */
                    $qty1 = (float) ($item->quantity_1 ?? 0);
                    $qty2 = (float) ($item->quantity_2 ?? 0);

                    if ($qty1 > 0) {
                        $product->stock_quantity_1 =
                            (float) ($product->stock_quantity_1 ?? 0) + $qty1;
                    }

                    if ($qty2 > 0) {
                        $product->stock_quantity_2 =
                            (float) ($product->stock_quantity_2 ?? 0) + $qty2;

                        // Mirror stock_quantity (KG) the same way store() deducted it
                        $product->stock_quantity =
                            (float) $product->stock_quantity + $qty2;
                    }

                    $product->save();

                    Log::info('Feed/Fodder sale deleted - stock restored', [
                        'sale_id' => $sale->id,
                        'product_id' => $product->id,
                        'product' => $product->name,
                        'restored_unit_1' => $qty1,
                        'restored_unit_2' => $qty2,
                        'new_stock_quantity_1' => $product->stock_quantity_1,
                        'new_stock_quantity_2' => $product->stock_quantity_2,
                        'new_stock_quantity' => $product->stock_quantity,
                    ]);

                    // No StockMovement batches exist for fodder (store() never
                    // creates them), so there's nothing to reverse there.

                } else {
                    /*
                    |----------------------------------------------------------------
                    | AUTO PARTS REVERSAL
                    |----------------------------------------------------------------
                    | Restore the main stock_quantity and create a reversal
                    | StockMovement that preserves the item's original cost_price
                    | so it behaves like a valid new FIFO batch (instead of a
                    | zero-cost phantom batch).
                    |----------------------------------------------------------------
                    */
                    $qty = (float) $item->quantity;

                    $product->stock_quantity =
                        (float) $product->stock_quantity + $qty;
                    $product->save();

                    StockMovement::create([
                        'shop_id' => $shop->id,
                        'product_id' => $product->id,
                        'user_id' => $request->user()->id,
                        'type' => 'sale_reversal',
                        'quantity' => $qty,
                        'cost_price' => $item->cost_price ?? 0,
                        'reference_type' => Sale::class,
                        'reference_id' => $sale->id,
                        'location_id' => $item->location_id,
                        'notes' => "Sale #{$sale->invoice_number} deleted - stock restored",
                    ]);

                    Log::info('Auto Parts sale deleted - stock restored', [
                        'sale_id' => $sale->id,
                        'product_id' => $product->id,
                        'product' => $product->name,
                        'restored_quantity' => $qty,
                        'new_stock_quantity' => $product->stock_quantity,
                    ]);
                }
            }

            $sale->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Sale deleted successfully. Stock restored.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Sale delete error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}