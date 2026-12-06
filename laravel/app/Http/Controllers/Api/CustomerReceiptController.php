<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Shop;  
use App\Models\Product;   
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class CustomerReceiptController extends Controller
{
    /**
     * Get all receipts (sales) with pagination
     */
    public function index(Request $request)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $perPage = $request->input('per_page', 20);
            $search = $request->input('search');
            $status = $request->input('status');
            $dateRange = $request->input('date_range');
            $fromDate = $request->input('from_date');
            $toDate = $request->input('to_date');

            $query = Sale::where('shop_id', $shop->id)
                ->with(['customer', 'items.product', 'user']);

            if ($search) {
                $searchLower = strtolower($search);
                $query->where(function ($q) use ($searchLower) {
                    $q->whereRaw('LOWER(invoice_number) LIKE ?', ["%{$searchLower}%"])
                      ->orWhereHas('customer', function ($q2) use ($searchLower) {
                          $q2->whereRaw('LOWER(name) LIKE ?', ["%{$searchLower}%"])
                             ->orWhereRaw('LOWER(phone) LIKE ?', ["%{$searchLower}%"])
                             ->orWhereRaw('LOWER(email) LIKE ?', ["%{$searchLower}%"])
                             ->orWhereRaw('LOWER(address) LIKE ?', ["%{$searchLower}%"]);
                      });
                });
            }

            if ($status) {
                $statuses = explode(',', $status);
                $query->where(function ($q) use ($statuses) {
                    foreach ($statuses as $status) {
                        if ($status === 'paid') {
                            $q->orWhereRaw('paid >= total');
                        } elseif ($status === 'unpaid') {
                            $q->orWhereRaw('paid <= 0');
                        } elseif ($status === 'partial') {
                            $q->orWhereRaw('paid > 0 AND paid < total');
                        }
                    }
                });
            }

            if ($dateRange) {
                switch ($dateRange) {
                    case 'today':
                        $query->whereDate('sale_date', today());
                        break;
                    case '3days':
                        $query->whereDate('sale_date', '>=', now()->subDays(3));
                        break;
                    case 'week':
                        $query->whereDate('sale_date', '>=', now()->subWeek());
                        break;
                    case 'month':
                        $query->whereDate('sale_date', '>=', now()->subMonth());
                        break;
                    case 'custom':
                        if ($fromDate) {
                            $query->whereDate('sale_date', '>=', $fromDate);
                        }
                        if ($toDate) {
                            $query->whereDate('sale_date', '<=', $toDate);
                        }
                        break;
                }
            }

            $receipts = $query->orderBy('sale_date', 'desc')
                ->paginate($perPage);

            $summary = [
                'total_receipts' => $receipts->total(),
                'total_amount' => $receipts->sum('total'),
                'paid_amount' => $receipts->sum('paid'),
                'unpaid_amount' => $receipts->sum(function ($sale) {
                    return $sale->total - $sale->paid;
                }),
            ];

            return response()->json([
                'success' => true,
                'data' => $receipts,
                'summary' => $summary,
            ]);

        } catch (\Exception $e) {
            Log::error('Receipt index error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to load receipts'
            ], 500);
        }
    }

    /**
     * Get single receipt
     */
    public function show(Request $request, $id)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $receipt = Sale::where('shop_id', $shop->id)
                ->with(['customer', 'items.product', 'user'])
                ->findOrFail($id);

            $receipt->balance = $receipt->total - $receipt->paid;

            return response()->json([
                'success' => true,
                'data' => $receipt,
            ]);

        } catch (\Exception $e) {
            Log::error('Receipt show error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Receipt not found'
            ], 404);
        }
    }

    /**
     * Update a receipt (sale).
     */
    public function update(Request $request, $id)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }


            // Restaurant udhaar bills are managed from Restaurant > Orders (no-op for every other sale)
            if ($this->isRestaurantKhataSale($shop->id, (int) $id)) {
                return response()->json(['success' => false, 'message' => 'This bill came from the restaurant POS. Cancel or change it from Restaurant > Orders. Payments can still be received here.'], 422);
            }

            $sale = Sale::where('shop_id', $shop->id)->with('items')->findOrFail($id);

            if ($sale->status === 'cancelled') {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot edit a cancelled receipt'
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
                'items.*.location_id' => 'nullable|exists:locations,id',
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

            /* STEP 1: Fully reverse the OLD sale's stock + balance. */
            if ($sale->customer_id && $sale->balance > 0) {
                $oldCustomer = Customer::find($sale->customer_id);
                if ($oldCustomer) {
                    $oldCustomer->balance -= $sale->balance;
                    $oldCustomer->save();
                }
            }

            foreach ($sale->items as $item) {
                $product = Product::where('shop_id', $shop->id)
                    ->where('id', $item->product_id)
                    ->first();
                if (!$product) {
                    continue;
                }

                $isFodder = $product->shop_type === 'feed-fodder';

                if ($isFodder) {
                    $qty1 = (float) ($item->quantity_1 ?? 0);
                    $qty2 = (float) ($item->quantity_2 ?? 0);

                    if ($qty1 > 0) {
                        $product->stock_quantity_1 = (float) ($product->stock_quantity_1 ?? 0) + $qty1;
                    }
                    if ($qty2 > 0) {
                        $product->stock_quantity_2 = (float) ($product->stock_quantity_2 ?? 0) + $qty2;
                        $product->stock_quantity = (float) $product->stock_quantity + $qty2;
                    }
                    $product->save();
                } else {
                    $qty = (float) $item->quantity;
                    $product->stock_quantity = (float) $product->stock_quantity + $qty;
                    $product->save();

                    StockMovement::create([
                        'shop_id' => $shop->id,
                        'product_id' => $product->id,
                        'user_id' => $request->user()->id,
                        'type' => 'sale_edit_reversal',
                        'quantity' => $qty,
                        'cost_price' => $item->cost_price ?? 0,
                        'reference_type' => Sale::class,
                        'reference_id' => $sale->id,
                        'location_id' => $item->location_id,
                        'notes' => "Receipt #{$sale->invoice_number} edited — reversing prior stock",
                    ]);
                }
            }

            SaleItem::where('sale_id', $sale->id)->delete();

            /* STEP 2: Update the Sale record's own fields. */
            $sale->customer_id = $request->customer_id;
            $sale->sale_date = $request->sale_date;
            $sale->subtotal = $request->subtotal;
            $sale->expense_total = $request->expense_total ?? 0;
            $sale->expenses = $request->expenses ?? [];
            $sale->apply_expense_to_price = $request->apply_expense_to_price ?? false;
            $sale->discount_type = $request->discount_type ?? 'fixed';
            $sale->discount_value = $request->discount_value ?? 0;
            $sale->total = $grandTotal;
            $sale->paid = $amountPaid;
            $sale->balance = $grandTotal - $amountPaid;
            $sale->payment_method = $request->payment_method ?? 'cash';
            $sale->notes = $request->notes;
            $sale->updated_by = $request->user()->id;
            $sale->save();

            /* STEP 3: Re-apply items */
            foreach ($request->items as $itemData) {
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

                $isFodder = $product->shop_type === 'feed-fodder';
                $locationId = $itemData['location_id'] ?? null;
                $quantity = (float) ($itemData['quantity'] ?? 0);
                $quantity1 = (float) ($itemData['quantity_1'] ?? 0);
                $quantity2 = (float) ($itemData['quantity_2'] ?? 0);
                $totalCost = 0;

                if ($isFodder) {
                    $locationId = null;

                    if ($quantity1 <= 0 && $quantity2 <= 0) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => "Please enter Bags or KG quantity for product: {$product->name}"
                        ], 422);
                    }

                    $availableUnit1 = (float) ($product->stock_quantity_1 ?? 0);
                    $availableUnit2 = (float) ($product->stock_quantity_2 ?? 0);

                    if ($quantity1 > $availableUnit1) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => "Insufficient {$product->unit_1} stock for product: {$product->name}. Available: {$availableUnit1}, Requested: {$quantity1}"
                        ], 422);
                    }
                    if ($quantity2 > $availableUnit2) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => "Insufficient {$product->unit_2} stock for product: {$product->name}. Available: {$availableUnit2}, Requested: {$quantity2}"
                        ], 422);
                    }

                    if ($quantity1 > 0) {
                        $product->stock_quantity_1 = $availableUnit1 - $quantity1;
                    }
                    if ($quantity2 > 0) {
                        $product->stock_quantity_2 = $availableUnit2 - $quantity2;
                        $product->stock_quantity = max(0, (float) $product->stock_quantity - $quantity2);
                    }

                    $product->save();
                } else {
                    $availableStock = (float) $product->stock_quantity;

                    if ($quantity > $availableStock) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => "Insufficient stock for product: {$product->name}. Available: {$availableStock}, Requested: {$quantity}"
                        ], 422);
                    }

                    $remainingQty = $quantity;
                    $totalCost = 0;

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
                        $deductQty = min($remainingQty, $batchQuantity);
                        $costPrice = (float) ($batch->cost_price ?? 0);

                        $batch->quantity = $batchQuantity - $deductQty;
                        $batch->save();

                        $totalCost += $deductQty * $costPrice;
                        $remainingQty -= $deductQty;

                        StockMovement::create([
                            'shop_id' => $shop->id,
                            'product_id' => $product->id,
                            'user_id' => $request->user()->id,
                            'type' => 'sale',
                            'quantity' => -$deductQty,
                            'cost_price' => $costPrice,
                            'reference_type' => Sale::class,
                            'reference_id' => $sale->id,
                            'location_id' => $locationId ?? $batch->location_id,
                            'notes' => "Receipt #{$sale->invoice_number} edited - Batch deduction",
                        ]);
                    }

                    if ($remainingQty > 0) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => "Unable to deduct complete FIFO stock for product: {$product->name}. Remaining quantity: {$remainingQty}"
                        ], 422);
                    }

                    $product->stock_quantity = max(0, $availableStock - $quantity);
                    $product->save();
                }

                if ($isFodder) {
                    $itemCostPrice = isset($itemData['cost_price'])
                        ? (float) $itemData['cost_price']
                        : (float) ($product->purchase_price ?? 0);
                } else {
                    $itemCostPrice = $quantity > 0 ? $totalCost / $quantity : 0;
                }

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'shop_id' => $shop->id,
                    'location_id' => $isFodder ? null : $locationId,
                    'quantity' => $quantity,
                    'quantity_1' => $quantity1,
                    'quantity_2' => $quantity2,
                    'unit_1' => $itemData['unit_1'] ?? $product->unit_1 ?? null,
                    'unit_2' => $itemData['unit_2'] ?? $product->unit_2 ?? null,
                    'unit_price' => $itemData['unit_price'],
                    'cost_price' => $itemCostPrice,
                    'total' => $itemData['line_total'],
                    'line_total' => $itemData['line_total'],
                    'selected_unit' => $itemData['selected_unit'] ?? null,
                ]);
            }

            /* STEP 4: Apply the NEW customer balance. */
            if ($request->customer_id && $grandTotal > $amountPaid) {
                $customer = Customer::where('shop_id', $shop->id)
                    ->where('id', $request->customer_id)
                    ->first();
                if ($customer) {
                    $customer->balance = (float) ($customer->balance ?? 0) + ($grandTotal - $amountPaid);
                    $customer->save();
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Receipt updated successfully',
                'data' => $sale->load(['customer', 'items.product']),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Receipt update error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get receipts with trashed (deleted)
     */
    public function getWithTrashed(Request $request)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $perPage = $request->input('per_page', 20);
            $search = $request->input('search');

            $query = Sale::where('shop_id', $shop->id)
                ->withTrashed()
                ->with(['customer', 'user']);

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('invoice_number', 'LIKE', "%{$search}%")
                      ->orWhereHas('customer', function ($q2) use ($search) {
                          $q2->where('name', 'LIKE', "%{$search}%");
                      });
                });
            }

            $receipts = $query->orderBy('created_at', 'desc')
                ->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => $receipts,
            ]);

        } catch (\Exception $e) {
            Log::error('Receipt with trashed error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to load receipts'
            ], 500);
        }
    }

/**
     * Pay receipts (full payment)
     */
    public function payReceipts(Request $request)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $receiptIds = $request->input('receiptIds', $request->input('itemIds', []));
            $paymentMethod = $request->input('paymentMethod', $request->input('payment_method', 'cash'));
            $notes = $request->input('notes', '');
            $userId = auth()->id();

            // Extract payment date cleanly
            $rawDate = $request->input('payment_date') 
                ?? $request->input('paymentDate') 
                ?? $request->input('date');

            if ($rawDate) {
                if (str_contains((string)$rawDate, ':')) {
                    $paymentDateTime = Carbon::parse($rawDate);
                } else {
                    $cleanDate = Carbon::parse($rawDate)->format('Y-m-d');
                    $currentTime = now()->format('H:i:s');
                    $paymentDateTime = Carbon::createFromFormat('Y-m-d H:i:s', "{$cleanDate} {$currentTime}");
                }
            } else {
                $paymentDateTime = now();
            }

            if (empty($receiptIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please select receipts to pay'
                ], 422);
            }

            if (!$userId) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            $payments = [];
            $totalPaid = 0;

            DB::beginTransaction();

            foreach ($receiptIds as $receiptId) {
                $sale = Sale::where('shop_id', $shop->id)->find($receiptId);
                if (!$sale) continue;

                $amount = $sale->total - $sale->paid;
                if ($amount <= 0) continue;

                $payment = new Payment([
                    'shop_id'          => $shop->id,
                    'user_id'          => $userId,
                    'customer_id'      => $sale->customer_id,
                    'payable_type'      => Sale::class,
                    'payable_id'        => $sale->id,
                    'amount'           => $amount,
                    'payment_method'   => $paymentMethod,
                    'payment_type'     => 'customer_receipt',
                    'payment_date'     => $paymentDateTime->format('Y-m-d H:i:s'),
                    'reference_number' => 'PAY-' . time() . '-' . $sale->id,
                    'notes'            => $notes,
                    'created_by'       => $userId,
                    'status'           => 'completed',
                ]);

                // Apply explicit timestamps and stop auto-overriding
                $payment->created_at = $paymentDateTime;
                $payment->updated_at = $paymentDateTime;
                $payment->timestamps = false; 
                $payment->save();

                $sale->paid = $sale->paid + $amount;
                $sale->save();

                $payments[] = $payment;
                $totalPaid += $amount;

                if ($sale->customer_id) {
                    $customer = Customer::where('shop_id', $shop->id)
                        ->find($sale->customer_id);
                    if ($customer) {
                        $customer->balance = max(0, ($customer->balance ?? 0) - $amount);
                        $customer->save();
                    }
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => count($payments) . ' receipt(s) paid successfully',
                'data' => [
                    'total_paid' => $totalPaid,
                    'payments' => $payments,
                ],
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Pay receipts error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to record payment'
            ], 500);
        }
    }

    /**
     * Partial pay receipts
     */
    public function partialPayReceipts(Request $request)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $receiptPayments = $request->input('receiptPayments', $request->input('itemPayments', []));
            $paymentMethod = $request->input('paymentMethod', $request->input('payment_method', 'cash'));
            $notes = $request->input('notes', '');
            $userId = auth()->id();

            // Extract payment date cleanly
            $rawDate = $request->input('payment_date') 
                ?? $request->input('paymentDate') 
                ?? $request->input('date');

            if ($rawDate) {
                if (str_contains((string)$rawDate, ':')) {
                    $paymentDateTime = Carbon::parse($rawDate);
                } else {
                    $cleanDate = Carbon::parse($rawDate)->format('Y-m-d');
                    $currentTime = now()->format('H:i:s');
                    $paymentDateTime = Carbon::createFromFormat('Y-m-d H:i:s', "{$cleanDate} {$currentTime}");
                }
            } else {
                $paymentDateTime = now();
            }

            if (empty($receiptPayments)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please specify payment amounts'
                ], 422);
            }

            if (!$userId) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            $payments = [];
            $totalPaid = 0;

            DB::beginTransaction();

            foreach ($receiptPayments as $item) {
                $receiptId = $item['receiptId'] ?? $item['itemId'] ?? null;
                $amount = (float) ($item['amount'] ?? 0);

                if (!$receiptId || $amount <= 0) continue;

                $sale = Sale::where('shop_id', $shop->id)->find($receiptId);
                if (!$sale) continue;

                $remainingBalance = $sale->total - $sale->paid;
                if ($amount > $remainingBalance) {
                    $amount = $remainingBalance;
                }

                if ($amount <= 0) continue;

                $payment = new Payment([
                    'shop_id'          => $shop->id,
                    'user_id'          => $userId,
                    'customer_id'      => $sale->customer_id,
                    'payable_type'      => Sale::class,
                    'payable_id'        => $sale->id,
                    'amount'           => $amount,
                    'payment_method'   => $paymentMethod,
                    'payment_type'     => 'customer_receipt',
                    'payment_date'     => $paymentDateTime->format('Y-m-d H:i:s'),
                    'reference_number' => 'PAY-' . time() . '-' . $sale->id,
                    'notes'            => $notes,
                    'created_by'       => $userId,
                    'status'           => 'completed',
                ]);

                // Apply explicit timestamps and stop auto-overriding
                $payment->created_at = $paymentDateTime;
                $payment->updated_at = $paymentDateTime;
                $payment->timestamps = false; 
                $payment->save();

                $sale->paid = $sale->paid + $amount;
                $sale->save();

                $payments[] = $payment;
                $totalPaid += $amount;

                if ($sale->customer_id) {
                    $customer = Customer::where('shop_id', $shop->id)
                        ->find($sale->customer_id);
                    if ($customer) {
                        $customer->balance = max(0, ($customer->balance ?? 0) - $amount);
                        $customer->save();
                    }
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => count($payments) . ' partial payment(s) recorded successfully',
                'data' => [
                    'total_paid' => $totalPaid,
                    'payments'   => $payments,
                ],
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Partial pay receipts error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to record partial payment'
            ], 500);
        }
    }
    
    public function destroy(Request $request, $id)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }


            // Restaurant udhaar bills are managed from Restaurant > Orders (no-op for every other sale)
            if ($this->isRestaurantKhataSale($shop->id, (int) $id)) {
                return response()->json(['success' => false, 'message' => 'This bill came from the restaurant POS. Cancel or change it from Restaurant > Orders. Payments can still be received here.'], 422);
            }

            $receipt = Sale::where('shop_id', $shop->id)
                ->with('items')
                ->findOrFail($id);

            if ($receipt->status === 'cancelled') {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete a cancelled receipt'
                ], 422);
            }

            DB::beginTransaction();

            if ($receipt->customer_id && $receipt->balance > 0) {
                $customer = Customer::find($receipt->customer_id);
                if ($customer) {
                    $customer->balance -= $receipt->balance;
                    $customer->save();
                }
            }

            $items = $receipt->items;

            foreach ($items as $item) {
                $product = Product::where('shop_id', $shop->id)
                    ->where('id', $item->product_id)
                    ->first();

                if (!$product) {
                    continue;
                }

                $isFodder = $product->shop_type === 'feed-fodder';

                if ($isFodder) {
                    $qty1 = (float) ($item->quantity_1 ?? 0);
                    $qty2 = (float) ($item->quantity_2 ?? 0);

                    if ($qty1 > 0) {
                        $product->stock_quantity_1 = (float) ($product->stock_quantity_1 ?? 0) + $qty1;
                    }

                    if ($qty2 > 0) {
                        $product->stock_quantity_2 = (float) ($product->stock_quantity_2 ?? 0) + $qty2;
                        $product->stock_quantity = (float) $product->stock_quantity + $qty2;
                    }

                    $product->save();
                } else {
                    $qty = (float) $item->quantity;

                    $product->stock_quantity = (float) $product->stock_quantity + $qty;
                    $product->save();

                    StockMovement::create([
                        'shop_id' => $shop->id,
                        'product_id' => $product->id,
                        'user_id' => $request->user()->id,
                        'type' => 'sale_reversal',
                        'quantity' => $qty,
                        'cost_price' => $item->cost_price ?? 0,
                        'reference_type' => Sale::class,
                        'reference_id' => $receipt->id,
                        'location_id' => $item->location_id,
                        'notes' => "Receipt #{$receipt->invoice_number} deleted - stock restored",
                    ]);
                }
            }

            $receipt->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Receipt deleted successfully. Stock and balance restored.',
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Receipt delete error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete receipt: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Restore receipt
     */
    public function restore(Request $request, $id)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $receipt = Sale::where('shop_id', $shop->id)
                ->withTrashed()
                ->findOrFail($id);

            if (!$receipt->trashed()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Receipt is not deleted'
                ], 422);
            }

            $receipt->restore();

            return response()->json([
                'success' => true,
                'message' => 'Receipt restored successfully',
                'data' => $receipt,
            ]);

        } catch (\Exception $e) {
            Log::error('Receipt restore error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to restore receipt'
            ], 500);
        }
    }

    /**
     * Bulk delete receipts with stock revert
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
                return response()->json([
                    'success' => false,
                    'message' => 'Please select receipts to delete'
                ], 422);
            }

            DB::beginTransaction();

            $deletedCount = 0;

            foreach ($ids as $id) {
                $receipt = Sale::where('shop_id', $shop->id)
                    ->with('items')
                    ->find($id);

                if (!$receipt) {
                    continue;
                }

                // Restaurant udhaar bills are cancelled from Restaurant > Orders, never here
                if ($this->isRestaurantKhataSale($shop->id, (int) $receipt->id)) {
                    continue;
                }

                if ($receipt->status === 'cancelled') {
                    continue;
                }

                if ($receipt->customer_id && $receipt->balance > 0) {
                    $customer = Customer::find($receipt->customer_id);
                    if ($customer) {
                        $customer->balance -= $receipt->balance;
                        $customer->save();
                    }
                }

                foreach ($receipt->items as $item) {
                    $product = Product::where('shop_id', $shop->id)
                        ->where('id', $item->product_id)
                        ->first();

                    if (!$product) {
                        continue;
                    }

                    $isFodder = $product->shop_type === 'feed-fodder';

                    if ($isFodder) {
                        $qty1 = (float) ($item->quantity_1 ?? 0);
                        $qty2 = (float) ($item->quantity_2 ?? 0);

                        if ($qty1 > 0) {
                            $product->stock_quantity_1 = (float) ($product->stock_quantity_1 ?? 0) + $qty1;
                        }

                        if ($qty2 > 0) {
                            $product->stock_quantity_2 = (float) ($product->stock_quantity_2 ?? 0) + $qty2;
                            $product->stock_quantity = (float) $product->stock_quantity + $qty2;
                        }

                        $product->save();
                    } else {
                        $qty = (float) $item->quantity;

                        $product->stock_quantity = (float) $product->stock_quantity + $qty;
                        $product->save();

                        StockMovement::create([
                            'shop_id' => $shop->id,
                            'product_id' => $product->id,
                            'user_id' => $request->user()->id,
                            'type' => 'sale_reversal',
                            'quantity' => $qty,
                            'cost_price' => $item->cost_price ?? 0,
                            'reference_type' => Sale::class,
                            'reference_id' => $receipt->id,
                            'location_id' => $item->location_id,
                            'notes' => "Bulk delete - Receipt #{$receipt->invoice_number} deleted - stock restored",
                        ]);
                    }
                }

                $receipt->delete();
                $deletedCount++;
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => $deletedCount . ' receipt(s) deleted successfully. Stock restored.',
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Bulk delete receipts error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete receipts: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Revert payment
     */
    public function revertPayment(Request $request, $id)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $sale = Sale::where('shop_id', $shop->id)
                ->withTrashed()
                ->find($id);

            if (!$sale) {
                return response()->json([
                    'success' => false,
                    'message' => 'Receipt not found'
                ], 404);
            }

            $paidAmount = $sale->paid ?? 0;
            if ($paidAmount <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'No payment to revert for this receipt'
                ], 422);
            }

            DB::beginTransaction();

            $totalReverted = 0;

            $payments = Payment::where('shop_id', $shop->id)
                ->where('payable_id', $sale->id)
                ->where(function ($query) {
                    $query->where('payable_type', 'App\\Models\\Sale')
                        ->orWhere('payable_type', Sale::class)
                        ->orWhere('payable_type', 'LIKE', '%Sale%');
                })
                ->orderBy('created_at', 'desc')
                ->get();

            if ($payments->isNotEmpty()) {
                foreach ($payments as $payment) {
                    $totalReverted += $payment->amount;
                    $payment->delete();
                }
            } else {
                $totalReverted = $sale->paid;
            }

            $sale->paid = 0;
            $sale->save();

            if ($sale->customer_id) {
                $customer = Customer::where('shop_id', $shop->id)
                    ->find($sale->customer_id);
                if ($customer) {
                    $customer->balance = ($customer->balance ?? 0) + $totalReverted;
                    $customer->save();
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
     * Resolve shop from request
     */
    protected function resolveShop(Request $request): ?Shop
    {
        $shopId = $request->query('shop_id') 
            ?? $request->header('X-Shop-Id') 
            ?? $request->input('shop_id');
        
        if (!$shopId) {
            return null;
        }
        
        return Shop::find($shopId);
    }

    /** True when this sale is the mirror of a restaurant udhaar bill (restaurant module). */
    protected function isRestaurantKhataSale(int $shopId, int $saleId): bool
    {
        return \Illuminate\Support\Facades\Schema::hasTable('restaurant_orders')
            && DB::table('restaurant_orders')->where('shop_id', $shopId)->where('sale_id', $saleId)->exists();
    }
}
