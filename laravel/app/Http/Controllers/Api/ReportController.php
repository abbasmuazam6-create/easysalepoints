<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\Expense;
use App\Models\Shop;
use App\Models\Product;
use App\Models\SaleItem;
use App\Models\PurchaseItem;
use App\Models\Payment;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReportController extends Controller
{
    /**
     * Get Daily Cashflow Report
     */
    public function dailyCashflow(Request $request)
    {
        try {
            $shopId = $request->input('shop_id') ?? $request->header('X-Shop-Id');
            
            if (!$shopId) {
                return response()->json([
                    'success' => false,
                    'message' => 'No shop selected'
                ], 422);
            }

            $fromDate = $request->input('from_date');
            $toDate = $request->input('to_date');
            $shopType = $request->input('shop_type', 'auto-parts');

            if (!$fromDate || !$toDate) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please provide from_date and to_date'
                ], 422);
            }

            $sales = Sale::where('shop_id', $shopId)
                ->where('status', '!=', 'hold')
                ->whereNull('deleted_at')
                ->whereBetween('created_at', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59'])
                ->select(
                    DB::raw('DATE(created_at) as date'),
                    DB::raw('SUM(total) as total_sales')
                )
                ->groupBy('date')
                ->orderBy('date', 'asc')
                ->get()
                ->keyBy('date');

            $expenses = Expense::where('shop_id', $shopId)
                ->whereNull('deleted_at')
                ->whereBetween('expense_date', [$fromDate, $toDate])
                ->select(
                    DB::raw('DATE(expense_date) as date'),
                    DB::raw('SUM(amount) as total_expenses')
                )
                ->groupBy('date')
                ->orderBy('date', 'asc')
                ->get()
                ->keyBy('date');

            $dates = [];
            $current = strtotime($fromDate);
            $end = strtotime($toDate);

            while ($current <= $end) {
                $date = date('Y-m-d', $current);
                $dates[] = $date;
                $current = strtotime('+1 day', $current);
            }

            $reportData = [];
            $cumulative = 0;
            $totalSales = 0;
            $totalExpenses = 0;
            $bestDay = '';
            $bestDaySales = 0;
            $worstDay = '';
            $worstDaySales = PHP_INT_MAX;

            foreach ($dates as $date) {
                $salesAmount = isset($sales[$date]) ? floatval($sales[$date]->total_sales) : 0;
                $expensesAmount = isset($expenses[$date]) ? floatval($expenses[$date]->total_expenses) : 0;
                $net = $salesAmount - $expensesAmount;
                $cumulative += $net;

                $reportData[] = [
                    'date' => $date,
                    'sales' => round($salesAmount, 2),
                    'expenses' => round($expensesAmount, 2),
                    'net' => round($net, 2),
                    'cumulative' => round($cumulative, 2),
                ];

                $totalSales += $salesAmount;
                $totalExpenses += $expensesAmount;

                if ($salesAmount > $bestDaySales) {
                    $bestDaySales = $salesAmount;
                    $bestDay = $date;
                }
                if ($salesAmount < $worstDaySales && $salesAmount > 0) {
                    $worstDaySales = $salesAmount;
                    $worstDay = $date;
                }
            }

            $netCashflow = $totalSales - $totalExpenses;
            $dayCount = count($dates);
            $avgDailySales = $dayCount > 0 ? $totalSales / $dayCount : 0;

            $summary = [
                'totalSales' => round($totalSales, 2),
                'totalExpenses' => round($totalExpenses, 2),
                'netCashflow' => round($netCashflow, 2),
                'avgDailySales' => round($avgDailySales, 2),
                'bestDay' => $bestDay,
                'worstDay' => $worstDay,
            ];

            return response()->json([
                'success' => true,
                'data' => $reportData,
                'summary' => $summary,
            ]);

        } catch (\Exception $e) {
            Log::error('Daily Cashflow Report Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate report: ' . $e->getMessage()
            ], 500);
        }
    }
/**
 * Get Profit Analysis Report
 */
public function profitAnalysis(Request $request)
{
    try {
        $shopId = $request->input('shop_id') ?? $request->header('X-Shop-Id');
        
        if (!$shopId) {
            return response()->json([
                'success' => false,
                'message' => 'No shop selected'
            ], 422);
        }

        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        $shopType = $request->input('shop_type', 'auto-parts');
        $categoryId = $request->input('category_id');

        if (!$fromDate || !$toDate) {
            return response()->json([
                'success' => false,
                'message' => 'Please provide from_date and to_date'
            ], 422);
        }

        $query = DB::table('sale_items as si')
            ->join('sales as s', 'si.sale_id', '=', 's.id')
            ->join('products as p', 'si.product_id', '=', 'p.id')
            ->leftJoin('categories as c', 'p.category_id', '=', 'c.id')
            ->where('s.shop_id', $shopId)
            ->where('s.status', '!=', 'hold')
            ->whereNull('s.deleted_at')
            ->whereBetween('s.created_at', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59']);

        if ($categoryId) {
            $query->where('p.category_id', $categoryId);
        }

        if ($shopType === 'auto-parts') {
            $query->select(
                'p.id as product_id',
                'p.name as product_name',
                'p.brand_id',
                'b.name as brand_name',
                'c.id as category_id',
                'c.name as category_name',
                DB::raw('SUM(si.quantity) as total_quantity'),
                DB::raw('SUM(si.quantity * si.unit_price) as total_revenue'),
                // ✅ Use CASE for cost (si.cost_price -> p.purchase_price -> 0)
                DB::raw('SUM(si.quantity * (CASE 
                    WHEN si.cost_price IS NOT NULL AND si.cost_price > 0 THEN si.cost_price
                    WHEN p.purchase_price IS NOT NULL AND p.purchase_price > 0 THEN p.purchase_price
                    ELSE 0 
                END)) as total_cogs'),
                DB::raw('SUM(si.quantity * (si.unit_price - (CASE 
                    WHEN si.cost_price IS NOT NULL AND si.cost_price > 0 THEN si.cost_price
                    WHEN p.purchase_price IS NOT NULL AND p.purchase_price > 0 THEN p.purchase_price
                    ELSE 0 
                END))) as total_profit'),
                // ✅ Profit per unit = total_profit / total_quantity
                DB::raw('CASE 
                    WHEN SUM(si.quantity) > 0 
                    THEN ROUND(SUM(si.quantity * (si.unit_price - (CASE 
                        WHEN si.cost_price IS NOT NULL AND si.cost_price > 0 THEN si.cost_price
                        WHEN p.purchase_price IS NOT NULL AND p.purchase_price > 0 THEN p.purchase_price
                        ELSE 0 
                    END))) / SUM(si.quantity), 2)
                    ELSE 0 
                END as avg_profit_per_unit')
            )
            ->leftJoin('brands as b', 'p.brand_id', '=', 'b.id')
            ->groupBy('p.id', 'p.name', 'p.brand_id', 'b.name', 'c.id', 'c.name')
            ->orderBy('total_profit', 'desc');

            $results = $query->get();

            $totalRevenue = $results->sum('total_revenue');
            $totalCogs = $results->sum('total_cogs');
            $totalProfit = $results->sum('total_profit');
            $totalQuantity = $results->sum('total_quantity');

            $summary = [
                'totalRevenue' => round($totalRevenue, 2),
                'totalCogs' => round($totalCogs, 2),
                'totalProfit' => round($totalProfit, 2),
                'grossProfitPercentage' => $totalRevenue > 0 ? round(($totalProfit / $totalRevenue) * 100, 2) : 0,
                'avgProfitPerUnit' => $totalQuantity > 0 ? round($totalProfit / $totalQuantity, 2) : 0,
                'totalProducts' => $results->count(),
            ];

            $brandBreakdown = $results->groupBy('brand_name')
                ->map(function($items, $brand) {
                    $revenue = $items->sum('total_revenue');
                    $cogs = $items->sum('total_cogs');
                    $profit = $items->sum('total_profit');
                    return [
                        'brand' => $brand ?: 'No Brand',
                        'revenue' => round($revenue, 2),
                        'cogs' => round($cogs, 2),
                        'profit' => round($profit, 2),
                        'margin' => $revenue > 0 ? round(($profit / $revenue) * 100, 2) : 0,
                    ];
                })->values();

            $categoryBreakdown = $results->groupBy('category_name')
                ->map(function($items, $category) {
                    $revenue = $items->sum('total_revenue');
                    $cogs = $items->sum('total_cogs');
                    $profit = $items->sum('total_profit');
                    return [
                        'category' => $category ?: 'No Category',
                        'revenue' => round($revenue, 2),
                        'cogs' => round($cogs, 2),
                        'profit' => round($profit, 2),
                        'margin' => $revenue > 0 ? round(($profit / $revenue) * 100, 2) : 0,
                    ];
                })->values();

            return response()->json([
                'success' => true,
                'data' => $results,
                'summary' => $summary,
                'breakdown' => [
                    'brands' => $brandBreakdown,
                    'categories' => $categoryBreakdown,
                ],
            ]);
        } else {
            // ✅ Feed & Fodder - FIXED
            $query->select(
                'p.id as product_id',
                'p.name as product_name',
                'c.id as category_id',
                'c.name as category_name',
                DB::raw('SUM(si.quantity_2) as total_kg'),
                DB::raw('SUM(si.quantity_2 * si.unit_price) as total_revenue'),
                // ✅ Use CASE for cost (si.cost_price -> p.purchase_price -> 0)
                DB::raw('SUM(si.quantity_2 * (CASE 
                    WHEN si.cost_price IS NOT NULL AND si.cost_price > 0 THEN si.cost_price
                    WHEN p.purchase_price IS NOT NULL AND p.purchase_price > 0 THEN p.purchase_price
                    ELSE 0 
                END)) as total_cogs'),
                DB::raw('SUM(si.quantity_2 * (si.unit_price - (CASE 
                    WHEN si.cost_price IS NOT NULL AND si.cost_price > 0 THEN si.cost_price
                    WHEN p.purchase_price IS NOT NULL AND p.purchase_price > 0 THEN p.purchase_price
                    ELSE 0 
                END))) as total_profit'),
                // ✅ Profit per kg = total_profit / total_kg
                DB::raw('CASE 
                    WHEN SUM(si.quantity_2) > 0 
                    THEN ROUND(SUM(si.quantity_2 * (si.unit_price - (CASE 
                        WHEN si.cost_price IS NOT NULL AND si.cost_price > 0 THEN si.cost_price
                        WHEN p.purchase_price IS NOT NULL AND p.purchase_price > 0 THEN p.purchase_price
                        ELSE 0 
                    END))) / SUM(si.quantity_2), 2)
                    ELSE 0 
                END as avg_profit_per_kg')
            )
            ->where('si.quantity_2', '>', 0)
            ->groupBy('p.id', 'p.name', 'c.id', 'c.name')
            ->orderBy('total_profit', 'desc');

            $results = $query->get();

            $totalRevenue = $results->sum('total_revenue');
            $totalCogs = $results->sum('total_cogs');
            $totalProfit = $results->sum('total_profit');
            $totalKg = $results->sum('total_kg');

            $summary = [
                'totalRevenue' => round($totalRevenue, 2),
                'totalCogs' => round($totalCogs, 2),
                'totalProfit' => round($totalProfit, 2),
                'grossProfitPercentage' => $totalRevenue > 0 ? round(($totalProfit / $totalRevenue) * 100, 2) : 0,
                'avgProfitPerKg' => $totalKg > 0 ? round($totalProfit / $totalKg, 2) : 0,
                'totalProducts' => $results->count(),
            ];

            $categoryBreakdown = $results->groupBy('category_name')
                ->map(function($items, $category) {
                    $revenue = $items->sum('total_revenue');
                    $cogs = $items->sum('total_cogs');
                    $profit = $items->sum('total_profit');
                    $kg = $items->sum('total_kg');
                    return [
                        'category' => $category ?: 'No Category',
                        'revenue' => round($revenue, 2),
                        'cogs' => round($cogs, 2),
                        'profit' => round($profit, 2),
                        'margin' => $revenue > 0 ? round(($profit / $revenue) * 100, 2) : 0,
                        'profitPerKg' => $kg > 0 ? round($profit / $kg, 2) : 0,
                    ];
                })->values();

            return response()->json([
                'success' => true,
                'data' => $results,
                'summary' => $summary,
                'breakdown' => [
                    'categories' => $categoryBreakdown,
                ],
            ]);
        }

    } catch (\Exception $e) {
        Log::error('Profit Analysis Error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to generate profit analysis: ' . $e->getMessage()
        ], 500);
    }
}
/**
 * Get Progress Dashboard Report
 */
public function progressDashboard(Request $request)
{
    try {
        $shopId = $request->input('shop_id') ?? $request->header('X-Shop-Id');
        
        if (!$shopId) {
            return response()->json([
                'success' => false,
                'message' => 'No shop selected'
            ], 422);
        }

        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        $shopType = $request->input('shop_type', 'auto-parts');

        if (!$fromDate || !$toDate) {
            return response()->json([
                'success' => false,
                'message' => 'Please provide from_date and to_date'
            ], 422);
        }

        // Whole-day difference between two timestamps. Postgres subtracts
        // timestamps into an interval; MySQL/MariaDB need TIMESTAMPDIFF.
        $driver = DB::connection()->getDriverName();
        $dayDiff = fn (string $later, string $earlier) => $driver === 'pgsql'
            ? "EXTRACT(DAY FROM ({$later} - {$earlier}))"
            : "TIMESTAMPDIFF(DAY, {$earlier}, {$later})";

        // 1. Days to Sell Inventory
        $daysToSell = DB::table('sale_items as si')
            ->join('sales as s', 'si.sale_id', '=', 's.id')
            ->join('purchase_items as pi', 'si.product_id', '=', 'pi.product_id')
            ->join('purchases as p', 'pi.purchase_id', '=', 'p.id')
            ->where('s.shop_id', $shopId)
            ->whereNull('s.deleted_at')
            ->whereNull('p.deleted_at')
            ->whereBetween('s.created_at', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59'])
            ->select(DB::raw('AVG(' . $dayDiff('s.created_at', 'p.created_at') . ') as avg_days'))
            ->first();

        // 2. Days to Get Paid - Using polymorphic payments table
        $daysToGetPaid = DB::table('sales as s')
            ->join('payments as pay', function($join) {
                $join->on('s.id', '=', 'pay.payable_id')
                     ->where('pay.payable_type', '=', 'App\\Models\\Sale');
            })
            ->where('s.shop_id', $shopId)
            ->where('s.status', '!=', 'hold')
            ->whereNull('s.deleted_at')
            ->whereNull('pay.deleted_at')
            ->where('pay.status', '!=', 'failed')
            ->whereBetween('s.created_at', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59'])
            ->select(DB::raw('AVG(' . $dayDiff('pay.created_at', 's.created_at') . ') as avg_days'))
            ->first();

        if (!$daysToGetPaid || $daysToGetPaid->avg_days === null) {
            $daysToGetPaid = (object) ['avg_days' => 0];
        }

        // 3. Active Customers (last 30 days)
        $activeCustomers = Customer::where('shop_id', $shopId)
            ->whereHas('sales', function($query) use ($fromDate, $toDate) {
                $query->whereBetween('created_at', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59'])
                    ->where('status', '!=', 'hold')
                    ->whereNull('deleted_at');
            })
            ->count();

        // 4. Previous period comparison for trend
        $daysDiff = (strtotime($toDate) - strtotime($fromDate)) / (60 * 60 * 24);
        $prevFromDate = date('Y-m-d', strtotime($fromDate . ' -' . $daysDiff . ' days'));
        $prevToDate = $fromDate;

        $prevActiveCustomers = Customer::where('shop_id', $shopId)
            ->whereHas('sales', function($query) use ($prevFromDate, $prevToDate) {
                $query->whereBetween('created_at', [$prevFromDate . ' 00:00:00', $prevToDate . ' 23:59:59'])
                    ->where('status', '!=', 'hold')
                    ->whereNull('deleted_at');
            })
            ->count();

        $activeCustomersChange = $prevActiveCustomers > 0 
            ? round((($activeCustomers - $prevActiveCustomers) / $prevActiveCustomers) * 100, 1)
            : 0;

        $targetDaysToSell = $shopType === 'feed-fodder' ? 10 : 30;
        $targetDaysToGetPaid = $shopType === 'feed-fodder' ? 30 : 15;

        $summary = [
            'daysToSellInventory' => round($daysToSell->avg_days ?? 0, 1),
            'daysToSellInventoryTarget' => $targetDaysToSell,
            'daysToSellInventoryStatus' => ($daysToSell->avg_days ?? 0) <= $targetDaysToSell ? 'good' : 'warning',
            'daysToGetPaid' => round($daysToGetPaid->avg_days ?? 0, 1),
            'daysToGetPaidTarget' => $targetDaysToGetPaid,
            'daysToGetPaidStatus' => ($daysToGetPaid->avg_days ?? 0) <= $targetDaysToGetPaid ? 'good' : 'warning',
            'activeCustomers' => $activeCustomers,
            'activeCustomersChange' => $activeCustomersChange,
            'activeCustomersStatus' => $activeCustomersChange >= 0 ? 'good' : 'warning',
        ];

        return response()->json([
            'success' => true,
            'summary' => $summary,
        ]);

    } catch (\Exception $e) {
        Log::error('Progress Dashboard Error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to generate progress dashboard: ' . $e->getMessage()
        ], 500);
    }
}

    /**
     * Get Bottleneck Breaker Report
     */
    public function bottleneckBreaker(Request $request)
    {
        try {
            $shopId = $request->input('shop_id') ?? $request->header('X-Shop-Id');
            
            if (!$shopId) {
                return response()->json([
                    'success' => false,
                    'message' => 'No shop selected'
                ], 422);
            }

            $fromDate = $request->input('from_date');
            $toDate = $request->input('to_date');
            $shopType = $request->input('shop_type', 'auto-parts');
            $categoryId = $request->input('category_id');

            if (!$fromDate || !$toDate) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please provide from_date and to_date'
                ], 422);
            }

            $query = DB::table('sale_items as si')
                ->join('sales as s', 'si.sale_id', '=', 's.id')
                ->join('products as p', 'si.product_id', '=', 'p.id')
                ->leftJoin('categories as c', 'p.category_id', '=', 'c.id')
                ->where('s.shop_id', $shopId)
                ->where('s.status', '!=', 'hold')
                ->whereNull('s.deleted_at')
                ->whereBetween('s.created_at', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59']);

            if ($categoryId) {
                $query->where('p.category_id', $categoryId);
            }

            if ($shopType === 'auto-parts') {
                $results = $query->select(
                    'p.id as product_id',
                    'p.name as product_name',
                    'c.name as category_name',
                    DB::raw('SUM(si.quantity) as total_volume'),
                    DB::raw('AVG(si.unit_price - si.cost_price) as avg_margin')
                )
                ->groupBy('p.id', 'p.name', 'c.name')
                ->get();

                $avgVolume = $results->avg('total_volume') ?: 0;
                $avgMargin = $results->avg('avg_margin') ?: 0;

                $classified = $results->map(function($item) use ($avgVolume, $avgMargin) {
                    $quadrant = '';
                    $action = '';
                    if ($item->total_volume > $avgVolume && $item->avg_margin > $avgMargin) {
                        $quadrant = 'GOLDEN';
                        $action = 'Protect, maintain pricing';
                    } elseif ($item->total_volume > $avgVolume && $item->avg_margin < $avgMargin) {
                        $quadrant = 'LEAKAGE';
                        $action = 'Raise prices OR cut supplier costs';
                    } elseif ($item->total_volume < $avgVolume && $item->avg_margin > $avgMargin) {
                        $quadrant = 'HIDDEN_GEM';
                        $action = 'Push marketing, increase visibility';
                    } else {
                        $quadrant = 'ZOMBIE';
                        $action = 'Kill product OR clearance sale';
                    }

                    return [
                        'product_name' => $item->product_name,
                        'category_name' => $item->category_name ?: 'No Category',
                        'total_volume' => round($item->total_volume, 2),
                        'avg_margin' => round($item->avg_margin, 2),
                        'quadrant' => $quadrant,
                        'action' => $action,
                    ];
                });

                return response()->json([
                    'success' => true,
                    'data' => $classified,
                    'avg_volume' => round($avgVolume, 2),
                    'avg_margin' => round($avgMargin, 2),
                ]);

            } else {
                // Feed & Fodder
                $results = $query->select(
                    'p.id as product_id',
                    'p.name as product_name',
                    'c.name as category_name',
                    DB::raw('SUM(si.quantity_2) as total_volume'),
                    DB::raw('AVG(si.unit_price - si.cost_price) as avg_margin')
                )
                ->where('si.quantity_2', '>', 0)
                ->groupBy('p.id', 'p.name', 'c.name')
                ->get();

                $avgVolume = $results->avg('total_volume') ?: 0;
                $avgMargin = $results->avg('avg_margin') ?: 0;

                $classified = $results->map(function($item) use ($avgVolume, $avgMargin) {
                    $quadrant = '';
                    $action = '';
                    if ($item->total_volume > $avgVolume && $item->avg_margin > $avgMargin) {
                        $quadrant = 'GOLDEN';
                        $action = 'Protect, maintain pricing';
                    } elseif ($item->total_volume > $avgVolume && $item->avg_margin < $avgMargin) {
                        $quadrant = 'LEAKAGE';
                        $action = 'Renegotiate suppliers OR raise prices';
                    } elseif ($item->total_volume < $avgVolume && $item->avg_margin > $avgMargin) {
                        $quadrant = 'HIDDEN_GEM';
                        $action = 'Push marketing, increase volume';
                    } else {
                        $quadrant = 'ZOMBIE';
                        $action = 'Kill product OR clearance sale';
                    }

                    return [
                        'product_name' => $item->product_name,
                        'category_name' => $item->category_name ?: 'No Category',
                        'total_volume_kg' => round($item->total_volume, 2),
                        'avg_margin_per_kg' => round($item->avg_margin, 2),
                        'quadrant' => $quadrant,
                        'action' => $action,
                    ];
                });

                return response()->json([
                    'success' => true,
                    'data' => $classified,
                    'avg_volume' => round($avgVolume, 2),
                    'avg_margin' => round($avgMargin, 2),
                ]);
            }

        } catch (\Exception $e) {
            Log::error('Bottleneck Breaker Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate bottleneck breaker: ' . $e->getMessage()
            ], 500);
        }
    }

/**
 * Get Unit Variability Report (Feed & Fodder only)
 */
public function unitVariability(Request $request)
{
    try {
        $shopId = $request->input('shop_id') ?? $request->header('X-Shop-Id');
        
        if (!$shopId) {
            return response()->json([
                'success' => false,
                'message' => 'No shop selected'
            ], 422);
        }

        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        $customerId = $request->input('customer_id');

        if (!$fromDate || !$toDate) {
            return response()->json([
                'success' => false,
                'message' => 'Please provide from_date and to_date'
            ], 422);
        }

        $query = DB::table('sale_items as si')
            ->join('sales as s', 'si.sale_id', '=', 's.id')
            ->join('products as p', 'si.product_id', '=', 'p.id')
            ->leftJoin('customers as c', 's.customer_id', '=', 'c.id')
            ->where('s.shop_id', $shopId)
            ->where('s.status', '!=', 'hold')
            ->whereNull('s.deleted_at')
            ->where('si.quantity_1', '>', 0)
            ->where('si.quantity_2', '>', 0)
            ->whereBetween('s.created_at', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59']);

        if ($customerId) {
            $query->where('s.customer_id', $customerId);
        }

        $results = $query->select(
            'c.id as customer_id',
            'c.name as customer_name',
            'p.id as product_id',
            'p.name as product_name',
            'si.quantity_1',
            'si.quantity_2',
            DB::raw('(si.quantity_2 / si.quantity_1) as kg_per_unit'),
            DB::raw('COUNT(*) as transaction_count')
        )
        ->groupBy('c.id', 'c.name', 'p.id', 'p.name', 'si.quantity_1', 'si.quantity_2')
        ->get();

        // ✅ Filter after query (PostgreSQL doesn't allow HAVING on non-grouped columns)
        $filteredResults = $results->filter(function($item) {
            return $item->transaction_count > 1;
        });

        // Calculate variability metrics
        $variabilityData = $filteredResults->groupBy('customer_id')
            ->map(function($items, $customerId) {
                $customerName = $items->first()->customer_name;
                $kgPerUnitValues = $items->pluck('kg_per_unit')->toArray();
                $avgKgPerUnit = collect($kgPerUnitValues)->avg();
                $stdDev = collect($kgPerUnitValues)->stdDev() ?: 0;
                
                return [
                    'customer_id' => $customerId,
                    'customer_name' => $customerName ?: 'Walk-in',
                    'avg_kg_per_unit' => round($avgKgPerUnit, 2),
                    'variability' => round($stdDev, 2),
                    'transactions' => $items->count(),
                    'max_kg' => round(max($kgPerUnitValues), 2),
                    'min_kg' => round(min($kgPerUnitValues), 2),
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'data' => $variabilityData,
            'summary' => [
                'total_customers' => $variabilityData->count(),
                'avg_variability' => round($variabilityData->avg('variability') ?: 0, 2),
                'highest_variability' => $variabilityData->max('variability') ?: 0,
            ],
        ]);

    } catch (\Exception $e) {
        Log::error('Unit Variability Error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to generate unit variability: ' . $e->getMessage()
        ], 500);
    }
}
}