<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Expense;
use App\Models\SaleItem;
use App\Models\CustomerDemand;
use App\Models\Shop;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\DamagedItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        try {
            $user = $request->user();

            if (!$user) {
                return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
            }

            // ✅ Handle shop_ids from request
            $shopIdsParam = $request->get('shop_ids');
            $shopIds = [];

            if ($shopIdsParam) {
                if (is_array($shopIdsParam)) {
                    $shopIds = array_map('intval', array_filter($shopIdsParam));
                } elseif (is_string($shopIdsParam)) {
                    $shopIds = array_map('intval', array_filter(explode(',', $shopIdsParam)));
                }
            }

            // ✅ Fallback: If no shop_ids, use current shop
            if (empty($shopIds)) {
                $shop = $this->resolveShop($request);
                if ($shop) {
                    $shopIds = [$shop->id];
                } else {
                    if ($user->hasRole('executive') || $user->hasRole('regular')) {
                        $assignedIds = $user->getAssignedShopIds();
                        if (!empty($assignedIds)) {
                            $shopIds = [$assignedIds[0]];
                        }
                    }
                    if (empty($shopIds) && $user->hasRole('super_admin')) {
                        $shop = Shop::where('is_active', true)->first();
                        if ($shop) {
                            $shopIds = [$shop->id];
                        }
                    }
                }
            }

            if (empty($shopIds)) {
                return response()->json(['success' => false, 'message' => 'No shop available'], 422);
            }

            Log::info('Dashboard shop_ids: ' . json_encode($shopIds));

            $fromDate = $request->get('from_date', now()->subDays(30)->toDateString());
            $toDate = $request->get('to_date', now()->toDateString());
            $today = now()->toDateString();
            $monthStart = now()->startOfMonth()->toDateString();

            // ============================================================
            // 1. TODAY STATS (Combined - with Global Scope Removed)
            // ============================================================
            $todaySales = 0;
            $todayExpenses = 0;
            $totalProducts = 0;
            $inStockProducts = 0;
            
            foreach ($shopIds as $shopId) {
                $todaySales += Sale::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                    ->where('shop_id', $shopId)
                    ->whereDate('sale_date', $today)
                    ->sum('total') ?? 0;
                
                $todayExpenses += Expense::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                    ->where('shop_id', $shopId)
                    ->whereDate('created_at', $today)
                    ->sum('amount') ?? 0;
                
                $totalProducts += Product::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                    ->where('shop_id', $shopId)
                    ->count() ?? 0;
                
                $inStockProducts += Product::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                    ->where('shop_id', $shopId)
                    ->where('stock_quantity', '>', 0)
                    ->count() ?? 0;
            }
            
            $todayStats = [
                'sales' => (float) $todaySales,
                'expenses' => (float) $todayExpenses,
                'profit' => (float) ($todaySales - $todayExpenses),
                'products' => $totalProducts,
                'in_stock' => $inStockProducts,
            ];

            // ============================================================
            // 2. MONTHLY STATS (Combined - with Global Scope Removed)
            // ============================================================
            $monthlySales = 0;
            $monthlyExpenses = 0;
            $customerDues = 0;
            $customerCount = 0;
            $supplierDues = 0;
            $supplierCount = 0;
            
            foreach ($shopIds as $shopId) {
                $monthlySales += Sale::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                    ->where('shop_id', $shopId)
                    ->whereDate('sale_date', '>=', $monthStart)
                    ->sum('total') ?? 0;
                
                $monthlyExpenses += Expense::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                    ->where('shop_id', $shopId)
                    ->whereDate('created_at', '>=', $monthStart)
                    ->sum('amount') ?? 0;
                
                $customerDues += Customer::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                    ->where('shop_id', $shopId)
                    ->sum('balance') ?? 0;
                
                $customerCount += Customer::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                    ->where('shop_id', $shopId)
                    ->count();
                
                $supplierDues += Supplier::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                    ->where('shop_id', $shopId)
                    ->sum('balance') ?? 0;
                
                $supplierCount += Supplier::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                    ->where('shop_id', $shopId)
                    ->count();
            }
            
            $monthlyStats = [
                'sales' => (float) $monthlySales,
                'expenses' => (float) $monthlyExpenses,
                'profit' => (float) ($monthlySales - $monthlyExpenses),
                'expense_percentage' => $monthlySales > 0 ? round(($monthlyExpenses / $monthlySales) * 100) : 0,
                'customer_dues' => (float) $customerDues,
                'customer_count' => $customerCount,
                'supplier_dues' => (float) $supplierDues,
                'supplier_count' => $supplierCount,
            ];

            // ============================================================
            // 3. SALES VS EXPENSES CHART (Combined - with Global Scope Removed)
            // ============================================================
            $labels = [];
            $salesData = [];
            $expensesData = [];
            $startDate = \Carbon\Carbon::parse($fromDate);
            $endDate = \Carbon\Carbon::parse($toDate);
            
            while ($startDate <= $endDate) {
                $date = $startDate->toDateString();
                $labels[] = $startDate->format('D, M d');
                
                $totalSales = 0;
                $totalExpenses = 0;
                foreach ($shopIds as $shopId) {
                    $totalSales += Sale::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                        ->where('shop_id', $shopId)
                        ->whereDate('sale_date', $date)
                        ->sum('total') ?? 0;
                    
                    $totalExpenses += Expense::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                        ->where('shop_id', $shopId)
                        ->whereDate('created_at', $date)
                        ->sum('amount') ?? 0;
                }
                $salesData[] = (float) $totalSales;
                $expensesData[] = (float) $totalExpenses;
                $startDate->addDay();
            }

// ============================================================
// 4. TOP PRODUCTS (Combined - with Global Scope Removed)
// ============================================================
$productNames = [];
$productSales = [];
$productQuantities = [];

try {
    $topProducts = [];
    $topProductQty = [];
    
    foreach ($shopIds as $shopId) {
        $items = SaleItem::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
            ->whereHas('sale', function ($q) use ($shopId, $fromDate, $toDate) {
                $q->withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                  ->where('shop_id', $shopId)
                  ->whereDate('sale_date', '>=', $fromDate)
                  ->whereDate('sale_date', '<=', $toDate);
            })
            ->select('product_id', 
                DB::raw('SUM(total) as total_sales'),
                DB::raw('SUM(quantity) as total_quantity')
            )
            ->groupBy('product_id')
            ->get();
        
        foreach ($items as $item) {
            if (!isset($topProducts[$item->product_id])) {
                $topProducts[$item->product_id] = 0;
                $topProductQty[$item->product_id] = 0;
            }
            $topProducts[$item->product_id] += (float) $item->total_sales;
            $topProductQty[$item->product_id] += (float) $item->total_quantity;
        }
    }
    
    arsort($topProducts);
    $topProducts = array_slice($topProducts, 0, 5, true);
    
    foreach ($topProducts as $productId => $total) {
        $product = Product::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)->find($productId);
        $productNames[] = $product->name ?? 'Unknown';
        $productSales[] = (float) $total;
        $productQuantities[] = isset($topProductQty[$productId]) ? (float) $topProductQty[$productId] : 0;
    }
} catch (\Exception $e) {
    Log::error('Top products error: ' . $e->getMessage());
}
// ============================================================
// 5. REVENUE BY CATEGORY (Combined - with Global Scope Removed)
// ============================================================
$revenueByCategory = [];
try {
    $categoryTotals = [];
    foreach ($shopIds as $shopId) {
        // ✅ Add withoutGlobalScope() to bypass the shop scope
        $items = SaleItem::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
            ->whereHas('sale', function ($q) use ($shopId, $fromDate, $toDate) {
                $q->withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                  ->where('shop_id', $shopId)
                  ->whereDate('sale_date', '>=', $fromDate)
                  ->whereDate('sale_date', '<=', $toDate);
            })
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->select('categories.name as category', DB::raw('SUM(sale_items.total) as total'))
            ->groupBy('categories.name')
            ->get();
        
        foreach ($items as $item) {
            $cat = $item->category ?? 'Uncategorized';
            if (!isset($categoryTotals[$cat])) {
                $categoryTotals[$cat] = 0;
            }
            $categoryTotals[$cat] += (float) $item->total;
        }
    }
    
    arsort($categoryTotals);
    foreach ($categoryTotals as $category => $total) {
        $revenueByCategory[] = [
            'category' => $category,
            'total' => (float) $total,
        ];
    }
} catch (\Exception $e) {
    Log::error('Revenue by category error: ' . $e->getMessage());
}
            // ============================================================
            // 6. CASHFLOW TREND (Combined - with Global Scope Removed)
            // ============================================================
            $profitData = [];
            $lossData = [];
            $trendLabels = [];
            $startDate = \Carbon\Carbon::parse($fromDate);
            $endDate = \Carbon\Carbon::parse($toDate);
            
            while ($startDate <= $endDate) {
                $date = $startDate->toDateString();
                $trendLabels[] = $startDate->format('D');
                
                $totalSales = 0;
                $totalExpenses = 0;
                foreach ($shopIds as $shopId) {
                    $totalSales += Sale::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                        ->where('shop_id', $shopId)
                        ->whereDate('sale_date', $date)
                        ->sum('total') ?? 0;
                    
                    $totalExpenses += Expense::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                        ->where('shop_id', $shopId)
                        ->whereDate('created_at', $date)
                        ->sum('amount') ?? 0;
                }
                $net = $totalSales - $totalExpenses;
                $profitData[] = $net >= 0 ? (float) $net : 0;
                $lossData[] = $net < 0 ? (float) abs($net) : 0;
                $startDate->addDay();
            }

            // ============================================================
            // 7. DAILY CASHFLOW TABLE (Combined - with Global Scope Removed)
            // ============================================================
            $cashflowTable = [];
            $startDate = \Carbon\Carbon::parse($fromDate);
            $endDate = \Carbon\Carbon::parse($toDate);
            
            while ($startDate <= $endDate) {
                $date = $startDate->toDateString();
                $totalSales = 0;
                $totalExpenses = 0;
                foreach ($shopIds as $shopId) {
                    $totalSales += Sale::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                        ->where('shop_id', $shopId)
                        ->whereDate('sale_date', $date)
                        ->sum('total') ?? 0;
                    
                    $totalExpenses += Expense::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                        ->where('shop_id', $shopId)
                        ->whereDate('created_at', $date)
                        ->sum('amount') ?? 0;
                }
                $net = $totalSales - $totalExpenses;
                $cashflowTable[] = [
                    'date' => $date,
                    'sales' => (float) $totalSales,
                    'expenses' => (float) $totalExpenses,
                    'net' => (float) $net,
                    'status' => $net >= 0 ? 'profit' : 'loss',
                ];
                $startDate->addDay();
            }

            // ============================================================
            // 8. RECENT SALES (Combined - with Global Scope Removed)
            // ============================================================
            $recentSales = [];
            try {
                foreach ($shopIds as $shopId) {
                    $sales = Sale::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                        ->where('shop_id', $shopId)
                        ->with('customer')
                        ->whereDate('sale_date', '>=', $fromDate)
                        ->whereDate('sale_date', '<=', $toDate)
                        ->orderByDesc('sale_date')
                        ->limit(5)
                        ->get()
                        ->map(fn ($sale) => [
                            'id' => $sale->id,
                            'invoice_no' => $sale->invoice_number ?? 'INV-' . $sale->id,
                            'customer_name' => $sale->customer?->name ?? 'Walk-in',
                            'amount' => (float) ($sale->total ?? 0),
                            'status' => $sale->status ?? 'paid',
                            'date' => $sale->sale_date ?? $sale->created_at?->toDateString() ?? now()->toDateString(),
                            'shop_name' => $sale->shop->name ?? '',
                        ]);
                    $recentSales = array_merge($recentSales, $sales->toArray());
                }
                usort($recentSales, function($a, $b) {
                    return strtotime($b['date']) - strtotime($a['date']);
                });
                $recentSales = array_slice($recentSales, 0, 5);
            } catch (\Exception $e) {
                Log::error('Recent sales error: ' . $e->getMessage());
            }

            // ============================================================
            // 9. LOW STOCK (Combined - with Global Scope Removed)
            // ============================================================
            $lowStock = [];
            foreach ($shopIds as $shopId) {
                $items = Product::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                    ->where('shop_id', $shopId)
                    ->where('stock_quantity', '>', 0)
                    ->whereColumn('stock_quantity', '<=', 'minimum_stock')
                    ->orderBy('stock_quantity')
                    ->limit(10)
                    ->get()
                    ->map(fn ($product) => [
                        'id' => $product->id,
                        'name' => $product->name,
                        'stock' => (int) ($product->stock_quantity ?? 0),
                        'min_stock' => (int) ($product->minimum_stock ?? 0),
                    ]);
                $lowStock = array_merge($lowStock, $items->toArray());
            }
            usort($lowStock, function($a, $b) {
                return $a['stock'] - $b['stock'];
            });
            $lowStock = array_slice($lowStock, 0, 10);

            // ============================================================
            // 10. CUSTOMER DEMAND (Combined - with Global Scope Removed)
            // ============================================================
            $customerDemand = [];
            foreach ($shopIds as $shopId) {
                $demands = CustomerDemand::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                    ->where('shop_id', $shopId)
                    ->with('category')
                    ->orderByDesc('created_at')
                    ->limit(5)
                    ->get()
                    ->map(fn ($demand) => [
                        'id' => $demand->id,
                        'product' => $demand->product_name,
                        'category' => $demand->category?->name ?? 'Uncategorized',
                        'customer' => $demand->customer_name ?? 'Walk-in',
                        'notes' => $demand->notes,
                        'created_at' => $demand->created_at->toDateString(),
                    ]);
                $customerDemand = array_merge($customerDemand, $demands->toArray());
            }
            usort($customerDemand, function($a, $b) {
                return strtotime($b['created_at']) - strtotime($a['created_at']);
            });
            $customerDemand = array_slice($customerDemand, 0, 10);

            // ============================================================
            // 11. DAMAGED ITEMS (Combined - with Global Scope Removed)
            // ============================================================
            $damagedItems = [];
            try {
                foreach ($shopIds as $shopId) {
                    $items = DamagedItem::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                        ->where('shop_id', $shopId)
                        ->where('status', 'pending')
                        ->limit(5)
                        ->get()
                        ->map(fn ($item) => [
                            'id' => $item->id,
                            'product' => $item->product?->name ?? 'Unknown',
                            'quantity' => $item->quantity,
                            'reason' => $item->reason,
                            'created_at' => $item->created_at->toDateString(),
                        ]);
                    $damagedItems = array_merge($damagedItems, $items->toArray());
                }
                usort($damagedItems, function($a, $b) {
                    return strtotime($b['created_at']) - strtotime($a['created_at']);
                });
                $damagedItems = array_slice($damagedItems, 0, 10);
            } catch (\Exception $e) {
                Log::error('Damaged items error: ' . $e->getMessage());
            }

            // ============================================================
            // RESPONSE
            // ============================================================
            return response()->json([
                'success' => true,
                'data' => [
                    'meta' => [
                        'from_date' => $fromDate,
                        'to_date' => $toDate,
                        'shop_ids' => $shopIds,
                        'shop_count' => count($shopIds),
                    ],
                    'stats' => [
                        'today' => $todayStats,
                        'monthly' => $monthlyStats,
                    ],
                    'charts' => [
                        'sales_expenses' => [
                            'labels' => $labels,
                            'sales' => $salesData,
                            'expenses' => $expensesData,
                        ],
                        'revenue_by_category' => $revenueByCategory,
                        'top_products' => [
                            'names' => $productNames,
                            'sales' => $productSales,
                            'quantities' => $productQuantities,
                        ],
                        'cashflow' => [
                            'labels' => $trendLabels,
                            'profit' => $profitData,
                            'loss' => $lossData,
                        ],
                    ],
                    'tables' => [
                        'cashflow' => $cashflowTable,
                        'recent_sales' => $recentSales,
                        'customer_demand' => $customerDemand,
                        'low_stock' => $lowStock,
                        'damaged_items' => $damagedItems,
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Dashboard error: ' . $e->getMessage());
            Log::error('Dashboard trace: ' . $e->getTraceAsString());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function getDemands(Request $request)
    {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        $demands = CustomerDemand::where('shop_id', $shop->id)->with('category')->orderByDesc('created_at')->get();

        return response()->json(['success' => true, 'data' => $demands]);
    }

    public function createDemand(Request $request)
    {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        $validated = $request->validate([
            'product' => 'required|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'customer' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $demand = CustomerDemand::create([
            'shop_id' => $shop->id,
            'product_name' => $validated['product'],
            'category_id' => $validated['category_id'] ?? null,
            'customer_name' => $validated['customer'] ?? 'Walk-in',
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json(['success' => true, 'message' => 'Demand added successfully', 'data' => $demand]);
    }

    public function updateDemand(Request $request, $id)
    {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        $demand = CustomerDemand::where('shop_id', $shop->id)->findOrFail($id);

        $validated = $request->validate([
            'product' => 'required|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'customer' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $demand->update([
            'product_name' => $validated['product'],
            'category_id' => $validated['category_id'] ?? null,
            'customer_name' => $validated['customer'] ?? 'Walk-in',
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json(['success' => true, 'message' => 'Demand updated successfully', 'data' => $demand]);
    }

    public function deleteDemand(Request $request, $id)
    {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        CustomerDemand::where('shop_id', $shop->id)->findOrFail($id)->delete();

        return response()->json(['success' => true, 'message' => 'Demand deleted successfully']);
    }

    public function shopComparison(Request $request)
    {
        try {
            $user = $request->user();
            $shopIds = $request->get('shop_ids', []);
            
            if (is_string($shopIds)) {
                $shopIds = array_map('intval', array_filter(explode(',', $shopIds)));
            }
            
            if (empty($shopIds)) {
                if ($user->hasRole('super_admin')) {
                    $shopIds = Shop::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                        ->where('is_active', true)
                        ->pluck('id')
                        ->toArray();
                } elseif ($user->hasRole('executive')) {
                    $shopIds = $user->getAssignedShopIds();
                } else {
                    return response()->json(['success' => false, 'message' => 'No shops available'], 422);
                }
            }

            $fromDate = $request->get('from_date', now()->subDays(30)->toDateString());
            $toDate = $request->get('to_date', now()->toDateString());

            $shops = Shop::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                ->whereIn('id', $shopIds)
                ->where('is_active', true)
                ->get();
            
            $comparison = [];
            foreach ($shops as $shop) {
                $sales = Sale::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                    ->where('shop_id', $shop->id)
                    
                    ->whereDate('sale_date', '>=', $fromDate)
                    ->whereDate('sale_date', '<=', $toDate)
                    ->sum('total') ?? 0;
                    
                $expenses = Expense::withoutGlobalScope(\App\Models\Scopes\ShopScope::class)
                    ->where('shop_id', $shop->id)
                    ->whereDate('created_at', '>=', $fromDate)
                    ->whereDate('created_at', '<=', $toDate)
                    ->sum('amount') ?? 0;
                    
                $profit = $sales - $expenses;
                
                $comparison[] = [
                    'shop_id' => $shop->id,
                    'shop_name' => $shop->name,
                    'address' => $shop->address,
                    'sales' => (float) $sales,
                    'expenses' => (float) $expenses,
                    'profit' => (float) $profit,
                ];
            }

            return response()->json([
                'success' => true,
                'data' => $comparison,
                
            ]);
        } catch (\Exception $e) {
            Log::error('Shop comparison error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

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