<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\Shop;
use App\Models\Payment; // Import Payment or CustomerReceipt model
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;

class CustomerController extends Controller
{
    /**
     * Get all customers with pagination
     */
    public function index(Request $request)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $query = Customer::where('shop_id', $shop->id);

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

            $customers = $query->orderBy('name')
                ->paginate($request->per_page ?? 20);

            return response()->json([
                'success' => true,
                'data' => $customers,
            ]);
        } catch (\Exception $e) {
            Log::error('Customer index error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Store a new customer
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
                'phone' => 'nullable|string|max:20',
                'email' => 'nullable|email|max:255',
                'address' => 'nullable|string',
                'customer_type' => 'nullable|string|max:50',
                'opening_balance' => 'nullable|numeric|min:0',
                'credit_limit' => 'nullable|numeric|min:0',
                'is_active' => 'boolean',
            ]);

            if ($validator->fails()) {
                return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
            }

            $customer = Customer::create([
                'shop_id' => $shop->id,
                'name' => $request->name,
                'phone' => $request->phone,
                'email' => $request->email,
                'address' => $request->address,
                'customer_type' => $request->customer_type ?? 'retail',
                'opening_balance' => $request->opening_balance ?? 0,
                'credit_limit' => $request->credit_limit ?? 0,
                'balance' => $request->opening_balance ?? 0,
                'is_active' => $request->is_active ?? true,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Customer added successfully',
                'data' => $customer,
            ], 201);
        } catch (\Exception $e) {
            Log::error('Customer store error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Get single customer
     */
    public function show(Request $request, $id)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $customer = Customer::where('shop_id', $shop->id)
                ->withTrashed()
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $customer,
            ]);
        } catch (\Exception $e) {
            Log::error('Customer show error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Update customer
     */
    public function update(Request $request, $id)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $customer = Customer::where('shop_id', $shop->id)->findOrFail($id);

            $validator = Validator::make($request->all(), [
                'name' => 'sometimes|string|max:255',
                'phone' => 'nullable|string|max:20',
                'email' => 'nullable|email|max:255',
                'address' => 'nullable|string',
                'customer_type' => 'nullable|string|max:50',
                'opening_balance' => 'nullable|numeric|min:0',
                'credit_limit' => 'nullable|numeric|min:0',
                'is_active' => 'boolean',
            ]);

            if ($validator->fails()) {
                return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
            }

            $customer->update($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Customer updated successfully',
                'data' => $customer,
            ]);
        } catch (\Exception $e) {
            Log::error('Customer update error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Delete customer (soft delete)
     */
    public function destroy(Request $request, $id)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $customer = Customer::where('shop_id', $shop->id)->findOrFail($id);

            if (($customer->balance ?? 0) > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete customer with outstanding balance. Please clear balance first.'
                ], 422);
            }

            $customer->delete();

            return response()->json([
                'success' => true,
                'message' => 'Customer deleted successfully',
            ]);
        } catch (\Exception $e) {
            Log::error('Customer delete error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Restore deleted customer
     */
    public function restore(Request $request, $id)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $customer = Customer::where('shop_id', $shop->id)
                ->withTrashed()
                ->findOrFail($id);

            if (!$customer->trashed()) {
                return response()->json(['success' => false, 'message' => 'Customer is not deleted'], 422);
            }

            $customer->restore();

            return response()->json([
                'success' => true,
                'message' => 'Customer restored successfully',
                'data' => $customer,
            ]);
        } catch (\Exception $e) {
            Log::error('Customer restore error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

private function generateLedgerData($customer, $shopId, $startDate = null, $endDate = null)
{
    $rawTransactions = collect();

    // 1. Calculate Opening Balance if date filters are applied
    $openingBalance = (float) ($customer->opening_balance ?? 0);

    // Every bill of this customer: a payment can arrive in the period for a bill made before it
    $allSaleIds = Sale::where('customer_id', $customer->id)->where('shop_id', $shopId)->pluck('id')->toArray();

    if ($startDate) {
        $startDateTime = \Carbon\Carbon::parse($startDate)->startOfDay();

        // Sum prior sales (debits)
        $priorSales = Sale::where('customer_id', $customer->id)
            ->where('shop_id', $shopId)
            ->where('status', '!=', 'hold')
            ->whereNull('deleted_at')
            ->where('created_at', '<', $startDateTime)
            ->get();

        $priorSaleIds = $allSaleIds;
        $openingBalance += $priorSales->sum(fn($s) => (float) ($s->total ?? $s->grand_total));

        // Sum prior payments (credits)
        $priorPayments = Payment::where('shop_id', $shopId)
            ->whereNull('deleted_at')
            ->where(function ($query) use ($customer, $priorSaleIds, $startDateTime) {
                $query->where('customer_id', $customer->id)
                    ->where('created_at', '<', $startDateTime);

                if (!empty($priorSaleIds)) {
                    $query->orWhere(function ($q) use ($priorSaleIds, $startDateTime) {
                        $q->whereIn('payable_id', $priorSaleIds)
                          ->where('created_at', '<', $startDateTime)
                          ->where(function ($typeQuery) {
                              $typeQuery->where('payable_type', 'LIKE', '%Sale%')
                                        ->orWhere('payable_type', 'sale');
                          });
                    });
                }
            })
            ->get();

        $openingBalance -= $priorPayments->sum(fn($p) => (float) $p->amount);

        // Push Opening Balance entry if filtered
        $rawTransactions->push([
            'sort_timestamp' => $startDateTime->timestamp,
            'date' => $startDateTime->format('Y-m-d H:i:s'),
            'invoice_number' => '-',
            'description' => 'Opening Balance (As of ' . $startDateTime->format('Y-m-d') . ')',
            'debit' => 0.00,
            'credit' => 0.00,
            'balance' => $openingBalance,
            'id' => 0,
        ]);
    } elseif (($customer->opening_balance ?? 0) > 0) {
        $rawTransactions->push([
            'sort_timestamp' => $customer->created_at ? $customer->created_at->timestamp : 0,
            'date' => $customer->created_at ? $customer->created_at->format('Y-m-d H:i:s') : now()->format('Y-m-d H:i:s'),
            'invoice_number' => '-',
            'description' => 'Opening Balance',
            'debit' => (float) $customer->opening_balance,
            'credit' => 0.00,
            'id' => 0,
        ]);
    }

    // 2. Fetch Sales (Debit) within range if provided
    $salesQuery = Sale::where('customer_id', $customer->id)
        ->where('shop_id', $shopId)
        ->where('status', '!=', 'hold')
        ->whereNull('deleted_at');

    if ($startDate) {
        $salesQuery->where('created_at', '>=', \Carbon\Carbon::parse($startDate)->startOfDay());
    }
    if ($endDate) {
        $salesQuery->where('created_at', '<=', \Carbon\Carbon::parse($endDate)->endOfDay());
    }

    $sales = $salesQuery->get();
    $saleIds = $allSaleIds;

    foreach ($sales as $sale) {
        $rawTransactions->push([
            'sort_timestamp' => $sale->created_at->timestamp,
            'date' => $sale->created_at->format('Y-m-d H:i:s'),
            'invoice_number' => $sale->invoice_number,
            // Restaurant udhaar bills carry "Restaurant token #027 (...)" in their notes
            'description' => ($sale->notes && str_starts_with((string) $sale->notes, 'Restaurant token'))
                ? 'Sale #' . $sale->invoice_number . ' · ' . $sale->notes
                : 'Sale #' . $sale->invoice_number,
            'debit' => (float) ($sale->total ?? $sale->grand_total),
            'credit' => 0.00,
            'id' => $sale->id,
        ]);
    }

    // 3. Fetch Payments (Credit) within range if provided
    $paymentsQuery = Payment::where('shop_id', $shopId)
        ->whereNull('deleted_at')
        ->where(function ($query) use ($customer, $saleIds) {
            $query->where('customer_id', $customer->id);
            
            if (!empty($saleIds)) {
                $query->orWhere(function ($q) use ($saleIds) {
                    $q->whereIn('payable_id', $saleIds)
                      ->where(function ($typeQuery) {
                          $typeQuery->where('payable_type', 'LIKE', '%Sale%')
                                    ->orWhere('payable_type', 'sale');
                      });
                });
            }
        });

    if ($startDate) {
        $paymentsQuery->where('created_at', '>=', \Carbon\Carbon::parse($startDate)->startOfDay());
    }
    if ($endDate) {
        $paymentsQuery->where('created_at', '<=', \Carbon\Carbon::parse($endDate)->endOfDay());
    }

    $payments = $paymentsQuery->get();

    foreach ($payments as $payment) {
        $sortTimestamp = $payment->created_at ? $payment->created_at->timestamp : now()->timestamp;
        
        $displayDate = $payment->payment_date 
            ? \Carbon\Carbon::parse($payment->payment_date)->format('Y-m-d H:i:s')
            : $payment->created_at->format('Y-m-d H:i:s');

        $rawTransactions->push([
            'sort_timestamp' => $sortTimestamp,
            'date' => $displayDate,
            'invoice_number' => $payment->reference_number ?? $payment->transaction_id ?? '-',
            'description' => $payment->notes ? 'Payment: ' . $payment->notes : 'Payment Received',
            'debit' => 0.00,
            'credit' => (float) $payment->amount,
            'id' => $payment->id,
        ]);
    }

    // 4. Sort strictly chronologically
    $sortedTransactions = $rawTransactions->sort(function ($a, $b) {
        if ($a['sort_timestamp'] === $b['sort_timestamp']) {
            return $a['id'] <=> $b['id'];
        }
        return $a['sort_timestamp'] <=> $b['sort_timestamp'];
    })->values();

    // 5. Calculate Running Balance
    $runningBalance = $startDate ? $openingBalance : 0;
    
    $ledger = $sortedTransactions->map(function ($item) use (&$runningBalance) {
        // If it's the pre-calculated opening balance row, keep its value
        if ($item['id'] === 0 && str_contains($item['description'], 'Opening Balance') && isset($item['balance'])) {
            $runningBalance = $item['balance'];
        } else {
            $runningBalance += ($item['debit'] - $item['credit']);
            $item['balance'] = $runningBalance;
        }
        
        unset($item['sort_timestamp']);
        unset($item['id']);
        
        return $item;
    });

    // 6. Summary metrics
    $totalDebit = $ledger->sum('debit');
    $totalCredit = $ledger->sum('credit');

    return [
        'transactions' => $ledger,
        'summary' => [
            'totalSales' => $sales->sum(fn($s) => $s->total ?? $s->grand_total),
            'totalPaid' => $totalCredit,
            'balance' => $runningBalance,
            'transactionCount' => $ledger->count(),
            'opening_balance' => $startDate ? round($openingBalance, 2) : 0,
            'closing_balance' => round($runningBalance, 2),
            'totalDebit' => $totalDebit,
            'totalCredit' => $totalCredit,
        ],
    ];
}

public function ledger(Request $request, $id)
{
    try {
        $shopId = $request->input('shop_id') ?? $request->header('X-Shop-Id');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        
        if (!$shopId) {
            return response()->json([
                'success' => false,
                'message' => 'No shop selected'
            ], 422);
        }

        $customer = Customer::where('shop_id', $shopId)->find($id);
        
        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found'
            ], 404);
        }

        $ledgerData = $this->generateLedgerData($customer, $shopId, $startDate, $endDate);

        return response()->json([
            'success' => true,
            'data' => [
                'customer' => $customer,
                'transactions' => $ledgerData['transactions'],
                'summary' => $ledgerData['summary'],
            ]
        ]);

    } catch (\Exception $e) {
        Log::error('Customer ledger error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to load ledger: ' . $e->getMessage()
        ], 500);
    }
}

public function exportLedger(Request $request, $id)
{
    try {
        $shopId = $request->input('shop_id') ?? $request->header('X-Shop-Id');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        
        if (!$shopId) {
            return response()->json([
                'success' => false,
                'message' => 'No shop selected'
            ], 422);
        }

        $customer = Customer::where('shop_id', $shopId)->find($id);
        
        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found'
            ], 404);
        }

        $ledgerData = $this->generateLedgerData($customer, $shopId, $startDate, $endDate);
        $shop = Shop::find($shopId);

        return response()->json([
            'success' => true,
            'data' => [
                'customer' => $customer,
                'transactions' => $ledgerData['transactions'],
                'summary' => $ledgerData['summary'],
                'shop' => [
                    'name' => $shop->name ?? 'EasyShop POS',
                    'address' => $shop->address ?? '',
                    'phone' => $shop->phone ?? '',
                    'email' => $shop->email ?? '',
                    'tax_number' => $shop->tax_number ?? '',
                    'logo' => $shop->logo ? asset('storage/' . $shop->logo) : null,
                ],
            ]
        ]);

    } catch (\Exception $e) {
        Log::error('Customer ledger export error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to export ledger: ' . $e->getMessage()
        ], 500);
    }
}

    /**
     * Get customers with trashed (soft deleted) records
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
            
            $query = Customer::withTrashed()
                ->where('shop_id', $shop->id);
            
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                      ->orWhere('phone', 'LIKE', "%{$search}%")
                      ->orWhere('email', 'LIKE', "%{$search}%")
                      ->orWhere('address', 'LIKE', "%{$search}%");
                });
            }
            
            if ($activeOnly !== null) {
                $query->where('is_active', $activeOnly);
            }
            
            $query->orderBy('created_at', 'desc');
            
            $customers = $query->paginate($perPage);
            
            return response()->json([
                'success' => true,
                'data' => $customers
            ]);
        } catch (\Exception $e) {
            Log::error('Customer index with trashed error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Resolve shop from request
     */
    protected function resolveShop(Request $request): ?Shop
    {
        $shopId = $request->input('shop_id') 
            ?? $request->header('X-Shop-Id') 
            ?? $request->query('shop_id');
        
        if (!$shopId) {
            return null;
        }
        
        return Shop::find($shopId);
    }
}