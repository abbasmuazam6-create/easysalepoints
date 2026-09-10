<?php
// laravel/app/Http/Controllers/Api/Reports/SalesReportController.php

namespace App\Http\Controllers\Api\Reports;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesReportController extends Controller
{
    public function index(Request $request)
    {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        $filters = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'customer_id' => 'nullable|integer',
            'category_id' => 'nullable|integer',
            'brand_id' => 'nullable|integer',
            'payment_status' => 'nullable|in:paid,partial,unpaid',
            'payment_method' => 'nullable|string',
            'min_amount' => 'nullable|numeric',
            'max_amount' => 'nullable|numeric',
            'page' => 'integer|min:1',
            'per_page' => 'integer|min:1|max:100',
            'sort_by' => 'string',
            'sort_order' => 'in:asc,desc',
        ]);

        // Build query
        $query = Sale::with(['customer', 'items.product.category', 'items.product.brand'])
            ->where('shop_id', $shop->id)
            ->where('status', '!=', 'hold');

        // Date range filter
        if ($request->start_date) {
            $query->whereDate('sale_date', '>=', $request->start_date);
        }
        if ($request->end_date) {
            $query->whereDate('sale_date', '<=', $request->end_date);
        }

        // Customer filter
        if ($request->customer_id) {
            $query->where('customer_id', $request->customer_id);
        }

        // Payment status filter
        if ($request->payment_status) {
            $query->where('status', $request->payment_status);
        }

        // Payment method filter
        if ($request->payment_method) {
            $query->where('payment_method', $request->payment_method);
        }

        // Amount range filter
        if ($request->min_amount) {
            $query->where('grand_total', '>=', $request->min_amount);
        }
        if ($request->max_amount) {
            $query->where('grand_total', '<=', $request->max_amount);
        }

        // Sort
        $sortBy = $request->sort_by ?? 'sale_date';
        $sortOrder = $request->sort_order ?? 'desc';
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->per_page ?? 20;
        $sales = $query->paginate($perPage);

        // Summary
        $summary = Sale::where('shop_id', $shop->id)
            ->when($request->start_date, function($q) use ($request) {
                return $q->whereDate('sale_date', '>=', $request->start_date);
            })
            ->when($request->end_date, function($q) use ($request) {
                return $q->whereDate('sale_date', '<=', $request->end_date);
            })
            ->selectRaw('
                COUNT(*) as total_count,
                COALESCE(SUM(grand_total), 0) as total_sales,
                COALESCE(AVG(grand_total), 0) as average_sale,
                COALESCE(MIN(grand_total), 0) as min_sale,
                COALESCE(MAX(grand_total), 0) as max_sale,
                COALESCE(SUM(CASE WHEN status = "paid" THEN grand_total ELSE 0 END), 0) as paid_amount,
                COALESCE(SUM(CASE WHEN status = "unpaid" THEN grand_total ELSE 0 END), 0) as unpaid_amount,
                COALESCE(SUM(CASE WHEN status = "partial" THEN grand_total ELSE 0 END), 0) as partial_amount
            ')
            ->first();

        // Items total
        $itemsTotal = SaleItem::whereIn('sale_id', 
            Sale::where('shop_id', $shop->id)
                ->when($request->start_date, function($q) use ($request) {
                    return $q->whereDate('sale_date', '>=', $request->start_date);
                })
                ->when($request->end_date, function($q) use ($request) {
                    return $q->whereDate('sale_date', '<=', $request->end_date);
                })
                ->pluck('id')
        )->sum('quantity');

        // Chart data - Daily trend
        $dailyTrend = Sale::where('shop_id', $shop->id)
            ->when($request->start_date, function($q) use ($request) {
                return $q->whereDate('sale_date', '>=', $request->start_date);
            })
            ->when($request->end_date, function($q) use ($request) {
                return $q->whereDate('sale_date', '<=', $request->end_date);
            })
            ->select(DB::raw('DATE(sale_date) as date, COUNT(*) as count, SUM(grand_total) as total'))
            ->groupBy(DB::raw('DATE(sale_date)'))
            ->orderBy(DB::raw('DATE(sale_date)'))
            ->get();

        // Chart data - Category distribution
        $categoryDistribution = SaleItem::whereIn('sale_id', 
            Sale::where('shop_id', $shop->id)
                ->when($request->start_date, function($q) use ($request) {
                    return $q->whereDate('sale_date', '>=', $request->start_date);
                })
                ->when($request->end_date, function($q) use ($request) {
                    return $q->whereDate('sale_date', '<=', $request->end_date);
                })
                ->pluck('id')
        )
        ->join('products', 'sale_items.product_id', '=', 'products.id')
        ->join('categories', 'products.category_id', '=', 'categories.id')
        ->select('categories.name as label', DB::raw('SUM(sale_items.quantity * sale_items.unit_price) as value'))
        ->groupBy('categories.name')
        ->get();

        // Chart data - Payment methods
        $paymentMethods = Sale::where('shop_id', $shop->id)
            ->when($request->start_date, function($q) use ($request) {
                return $q->whereDate('sale_date', '>=', $request->start_date);
            })
            ->when($request->end_date, function($q) use ($request) {
                return $q->whereDate('sale_date', '<=', $request->end_date);
            })
            ->select('payment_method as label', DB::raw('SUM(grand_total) as value'))
            ->groupBy('payment_method')
            ->get();

        // Chart data - Top products
        $topProducts = SaleItem::whereIn('sale_id', 
            Sale::where('shop_id', $shop->id)
                ->when($request->start_date, function($q) use ($request) {
                    return $q->whereDate('sale_date', '>=', $request->start_date);
                })
                ->when($request->end_date, function($q) use ($request) {
                    return $q->whereDate('sale_date', '<=', $request->end_date);
                })
                ->pluck('id')
        )
        ->join('products', 'sale_items.product_id', '=', 'products.id')
        ->select(
            'products.id',
            'products.name',
            DB::raw('SUM(sale_items.quantity) as quantity'),
            DB::raw('SUM(sale_items.quantity * sale_items.unit_price) as total')
        )
        ->groupBy('products.id', 'products.name')
        ->orderByDesc(DB::raw('SUM(sale_items.quantity * sale_items.unit_price)'))
        ->limit(10)
        ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => [
                    'totalSales' => (float) $summary->total_sales,
                    'totalCount' => (int) $summary->total_count,
                    'averageSale' => (float) $summary->average_sale,
                    'minSale' => (float) $summary->min_sale,
                    'maxSale' => (float) $summary->max_sale,
                    'totalItems' => (int) $itemsTotal,
                    'paidAmount' => (float) $summary->paid_amount,
                    'unpaidAmount' => (float) $summary->unpaid_amount,
                    'partialAmount' => (float) $summary->partial_amount,
                ],
                'data' => $sales->items(),
                'pagination' => [
                    'currentPage' => $sales->currentPage(),
                    'lastPage' => $sales->lastPage(),
                    'perPage' => $sales->perPage(),
                    'total' => $sales->total(),
                ],
                'chartData' => [
                    'dailyTrend' => $dailyTrend,
                    'categoryDistribution' => $categoryDistribution,
                    'paymentMethods' => $paymentMethods,
                    'topProducts' => $topProducts,
                ],
                'insights' => $this->getInsights($shop, $request),
            ]
        ]);
    }

    private function getInsights($shop, $request)
    {
        // Best selling product
        $bestProduct = SaleItem::whereIn('sale_id', 
            Sale::where('shop_id', $shop->id)
                ->when($request->start_date, function($q) use ($request) {
                    return $q->whereDate('sale_date', '>=', $request->start_date);
                })
                ->when($request->end_date, function($q) use ($request) {
                    return $q->whereDate('sale_date', '<=', $request->end_date);
                })
                ->pluck('id')
        )
        ->join('products', 'sale_items.product_id', '=', 'products.id')
        ->select('products.id', 'products.name', DB::raw('SUM(sale_items.quantity * sale_items.unit_price) as total'))
        ->groupBy('products.id', 'products.name')
        ->orderByDesc('total')
        ->first();

        // Top customer
        $topCustomer = Sale::where('shop_id', $shop->id)
            ->whereNotNull('customer_id')
            ->when($request->start_date, function($q) use ($request) {
                return $q->whereDate('sale_date', '>=', $request->start_date);
            })
            ->when($request->end_date, function($q) use ($request) {
                return $q->whereDate('sale_date', '<=', $request->end_date);
            })
            ->join('customers', 'sales.customer_id', '=', 'customers.id')
            ->select('customers.id', 'customers.name', DB::raw('SUM(sales.grand_total) as total'))
            ->groupBy('customers.id', 'customers.name')
            ->orderByDesc('total')
            ->first();

        // Busiest day
        $busiestDay = Sale::where('shop_id', $shop->id)
            ->when($request->start_date, function($q) use ($request) {
                return $q->whereDate('sale_date', '>=', $request->start_date);
            })
            ->when($request->end_date, function($q) use ($request) {
                return $q->whereDate('sale_date', '<=', $request->end_date);
            })
            ->select(DB::raw('DATE_FORMAT(sale_date, "%W") as day'), DB::raw('SUM(grand_total) as total'))
            ->groupBy(DB::raw('DATE_FORMAT(sale_date, "%W")'))
            ->orderByDesc('total')
            ->first();

        // Trend calculation (compare current period with previous)
        $currentTotal = Sale::where('shop_id', $shop->id)
            ->when($request->start_date, function($q) use ($request) {
                return $q->whereDate('sale_date', '>=', $request->start_date);
            })
            ->when($request->end_date, function($q) use ($request) {
                return $q->whereDate('sale_date', '<=', $request->end_date);
            })
            ->sum('grand_total');

        // Calculate previous period
        $days = (new \DateTime($request->start_date))->diff(new \DateTime($request->end_date))->days;
        $previousStart = (new \DateTime($request->start_date))->modify('-' . ($days + 1) . ' days')->format('Y-m-d');
        $previousEnd = (new \DateTime($request->start_date))->modify('-1 day')->format('Y-m-d');

        $previousTotal = Sale::where('shop_id', $shop->id)
            ->whereDate('sale_date', '>=', $previousStart)
            ->whereDate('sale_date', '<=', $previousEnd)
            ->sum('grand_total');

        $percentageChange = $previousTotal > 0 
            ? round((($currentTotal - $previousTotal) / $previousTotal) * 100, 1)
            : 0;

        $trend = $percentageChange > 0 ? 'up' : ($percentageChange < 0 ? 'down' : 'stable');

        return [
            'bestSellingProduct' => $bestProduct,
            'topCustomer' => $topCustomer,
            'busiestDay' => $busiestDay,
            'trend' => $trend,
            'percentageChange' => abs($percentageChange),
        ];
    }

    private function resolveShop($request)
    {
        $shopId = $request->query('shop_id') 
            ?? $request->header('X-Shop-Id') 
            ?? $request->input('shop_id');
        
        return $shopId ? \App\Models\Shop::find($shopId) : null;
    }
}