<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Models\Purchase;
use App\Models\Payment;
use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class SupplierController extends Controller
{
    /**
     * Get all suppliers with pagination
     */
    public function index(Request $request)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $query = Supplier::where('shop_id', $shop->id);

            if ($request->search) {
                $query->search($request->search);
            }

if ($request->active_only !== null && $request->active_only !== '') {
    $active = filter_var($request->active_only, FILTER_VALIDATE_BOOLEAN);
    $query->where('is_active', $active ? 1 : 0);
}

            if ($request->with_trashed) {
                $query->withTrashed();
            }

            $suppliers = $query->orderBy('name')
                ->paginate($request->per_page ?? 20);

            return response()->json([
                'success' => true,
                'data' => $suppliers,
            ]);
        } catch (\Exception $e) {
            Log::error('Supplier index error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Store a new supplier
     */
    public function store(Request $request)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'company_name' => 'nullable|string|max:255',
                'contact_person' => 'nullable|string|max:255',
                'phone' => 'nullable|string|max:20',
                'email' => 'nullable|email|max:255',
                'address' => 'nullable|string',
                'tax_number' => 'nullable|string|max:50',
                'opening_balance' => 'nullable|numeric|min:0',
                'is_active' => 'boolean',
            ]);

            if ($validator->fails()) {
                return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
            }

            $supplier = Supplier::create([
                'shop_id' => $shop->id,
                'name' => $request->name,
                'company_name' => $request->company_name,
                'contact_person' => $request->contact_person,
                'phone' => $request->phone,
                'email' => $request->email,
                'address' => $request->address,
                'tax_number' => $request->tax_number,
                'opening_balance' => $request->opening_balance ?? 0,
                'balance' => $request->opening_balance ?? 0,
                'is_active' => $request->is_active ?? true,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Supplier added successfully',
                'data' => $supplier,
            ], 201);
        } catch (\Exception $e) {
            Log::error('Supplier store error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Get single supplier
     */
    public function show(Request $request, $id)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $supplier = Supplier::where('shop_id', $shop->id)
                ->withTrashed()
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $supplier,
            ]);
        } catch (\Exception $e) {
            Log::error('Supplier show error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Update supplier
     */
    public function update(Request $request, $id)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $supplier = Supplier::where('shop_id', $shop->id)->findOrFail($id);

            $validator = Validator::make($request->all(), [
                'name' => 'sometimes|string|max:255',
                'company_name' => 'nullable|string|max:255',
                'contact_person' => 'nullable|string|max:255',
                'phone' => 'nullable|string|max:20',
                'email' => 'nullable|email|max:255',
                'address' => 'nullable|string',
                'tax_number' => 'nullable|string|max:50',
                'opening_balance' => 'nullable|numeric|min:0',
                'is_active' => 'boolean',
            ]);

            if ($validator->fails()) {
                return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
            }

            $supplier->update($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Supplier updated successfully',
                'data' => $supplier,
            ]);
        } catch (\Exception $e) {
            Log::error('Supplier update error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

/**
 * Get supplier ledger statement
 */
public function ledger(Request $request, $id)
{
    try {
        $shop = $this->resolveShop($request);

        // Fetch supplier regardless of soft deletes (only this shop's suppliers)
        $supplier = Supplier::withTrashed()->when($shop, fn ($q) => $q->where('shop_id', $shop->id))->find($id);

        if (!$supplier) {
            return response()->json([
                'success' => false,
                'message' => 'Supplier not found'
            ], 404);
        }

        // Fetch purchases (Scope by shop_id if resolved)
        $purchasesQuery = Purchase::where('supplier_id', $supplier->id)
            ->whereNull('deleted_at');

        if ($shop) {
            $purchasesQuery->where('shop_id', $shop->id);
        }

        $purchases = $purchasesQuery->orderBy('purchase_date', 'asc')
            ->orderBy('created_at', 'asc')
            ->get();

        // Fetch ALL actual payment entries (both partial and direct)
        $paymentsQuery = Payment::where('supplier_id', $supplier->id)
            ->whereNull('deleted_at');

        if ($shop) {
            $paymentsQuery->where('shop_id', $shop->id);
        }

        $payments = $paymentsQuery->get();

        $ledger = collect();

        // 1. Process Purchases — ONLY record the purchase invoice debit entry
        // (Do NOT generate an inline credit entry from $purchase->paid here)
        foreach ($purchases as $purchase) {
            $totalAmount = (float) ($purchase->total ?? $purchase->grand_total ?? 0);
            $purchaseDate = $purchase->purchase_date 
                ? \Illuminate\Support\Carbon::parse($purchase->purchase_date)->format('Y-m-d') 
                : ($purchase->created_at ? $purchase->created_at->format('Y-m-d') : null);

            $ledger->push([
                'id'             => 'purchase_' . $purchase->id,
                'date'           => $purchaseDate,
                'created_at'     => $purchase->created_at,
                'type'           => 'purchase',
                'reference'      => $purchase->purchase_order_number ?? ('PUR-' . $purchase->id),
                'description'    => 'Purchase Invoice #' . ($purchase->purchase_order_number ?? $purchase->id),
                'debit'          => $totalAmount,
                'credit'         => 0.00,
                'amount'         => $totalAmount,
                'payment_method' => $purchase->payment_method ?? 'Cash',
            ]);
        }

        // 2. Process Payments — Each payment is its own separate Credit entry using selected date
        foreach ($payments as $payment) {
            $paymentAmount = (float) ($payment->amount ?? 0);
            
            // Priority: payment_date input column -> fallback to created_at
            $rawDate = $payment->payment_date ?? $payment->created_at;
            $paymentDate = $rawDate ? \Illuminate\Support\Carbon::parse($rawDate)->format('Y-m-d') : null;

$description = $payment->payable_id || $payment->purchase_id
    ? 'Payment for Purchase #' . ($payment->payable_id ?? $payment->purchase_id)
    : 'Payment Out: ' . ($payment->notes ?? 'Direct Payment');
    
            $ledger->push([
                'id'             => 'payment_' . $payment->id,
                'date'           => $paymentDate,
                'created_at'     => $payment->created_at,
                'type'           => 'payment',
                'reference'      => $payment->reference_number ?? ('PAY-' . $payment->id),
                'description'    => $description,
                'debit'          => 0.00,
                'credit'         => $paymentAmount,
                'amount'         => $paymentAmount,
                'payment_method' => $payment->payment_method ?? 'Cash',
            ]);
        }

        // 3. Sort chronologically by selected date and creation timestamp
        $sortedLedger = $ledger->sortBy([
            ['date', 'asc'],
            ['created_at', 'asc']
        ])->values();

        // 4. Calculate Running Balance (optional From / To dates: everything before From is the opening balance)
        $from = $request->input('start_date');
        $to = $request->input('end_date');
        $runningBalance = (float) ($supplier->opening_balance ?? 0);
        $processedTransactions = [];
        $openingBalance = null;
        $inPeriod = collect();

        foreach ($sortedLedger as $entry) {
            if ($from && $entry['date'] && $entry['date'] < $from) {
                $runningBalance += ($entry['debit'] - $entry['credit']);
                continue;
            }
            if ($to && $entry['date'] && $entry['date'] > $to) {
                continue;
            }
            if ($from && $openingBalance === null) {
                $openingBalance = round($runningBalance, 2);
            }
            $runningBalance += ($entry['debit'] - $entry['credit']);
            $entry['balance'] = round($runningBalance, 2);
            $entry['running_balance'] = round($runningBalance, 2);
            $processedTransactions[] = $entry;
            $inPeriod->push($entry);
        }
        if ($from && $openingBalance === null) {
            $openingBalance = round($runningBalance, 2);
        }
        // With a From date the printed ledger starts with the balance carried forward
        if ($from) {
            array_unshift($processedTransactions, [
                'id' => 'opening',
                'date' => $from,
                'created_at' => null,
                'type' => 'opening',
                'reference' => '',
                'description' => 'Opening Balance (before ' . \Illuminate\Support\Carbon::parse($from)->format('d M Y') . ')',
                'debit' => 0.00,
                'credit' => 0.00,
                'amount' => 0.00,
                'payment_method' => '',
                'balance' => $openingBalance,
                'running_balance' => $openingBalance,
            ]);
        }

        // 5. Calculate Summaries (for the period shown)
        $totalDebit = (float) $inPeriod->where('type', 'purchase')->sum('debit');
        $totalCredit = (float) $inPeriod->where('type', 'payment')->sum('credit');

        $summaryData = [
            'totalPurchases'   => round($totalDebit, 2),
            'totalPaid'        => round($totalCredit, 2),
            'balance'          => round($runningBalance, 2),
            'transactionCount' => $inPeriod->count(),
            'totalDebit'       => round($totalDebit, 2),
            'totalCredit'      => round($totalCredit, 2),
            'opening_balance'  => $from ? $openingBalance : round((float) ($supplier->opening_balance ?? 0), 2),
            'closing_balance'  => round($runningBalance, 2),
        ];

        return response()->json([
            'success'      => true,
            'supplier'     => $supplier,
            'transactions' => $processedTransactions,
            'summary'      => $summaryData,
            'data'         => [
                'supplier'     => $supplier,
                'transactions' => $processedTransactions,
                'summary'      => $summaryData
            ]
        ]);

    } catch (\Exception $e) {
        Log::error('Supplier ledger error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to load ledger: ' . $e->getMessage()
        ], 500);
    }
}
    
    /**
     * Delete supplier (soft delete)
     */
    public function destroy(Request $request, $id)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $supplier = Supplier::where('shop_id', $shop->id)->findOrFail($id);

            if (($supplier->balance ?? 0) > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete supplier with outstanding balance. Please clear balance first.',
                ], 422);
            }

            $supplier->delete();

            return response()->json([
                'success' => true,
                'message' => 'Supplier deleted successfully',
            ]);
        } catch (\Exception $e) {
            Log::error('Supplier delete error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Restore deleted supplier
     */
    public function restore(Request $request, $id)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $supplier = Supplier::where('shop_id', $shop->id)
                ->withTrashed()
                ->findOrFail($id);

            if (!$supplier->trashed()) {
                return response()->json(['success' => false, 'message' => 'Supplier is not deleted'], 422);
            }

            $supplier->restore();

            return response()->json([
                'success' => true,
                'message' => 'Supplier restored successfully',
                'data' => $supplier,
            ]);
        } catch (\Exception $e) {
            Log::error('Supplier restore error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Get suppliers with trashed (soft deleted) records
     */
    public function indexWithTrashed(Request $request)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $perPage = $request->input('per_page', 20);
            $search = $request->input('search');
            $activeOnly = $request->input('active_only');

            $query = Supplier::withTrashed()
                ->where('shop_id', $shop->id);

            if ($search) {
                $query->search($search);
            }

if ($activeOnly !== null) {
    $active = filter_var($activeOnly, FILTER_VALIDATE_BOOLEAN);
    $query->where('is_active', $active ? 1 : 0);
}
            $query->orderBy('created_at', 'desc');

            $suppliers = $query->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => $suppliers
            ]);
        } catch (\Exception $e) {
            Log::error('Supplier index with trashed error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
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
}