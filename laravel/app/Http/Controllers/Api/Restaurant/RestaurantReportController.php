<?php

namespace App\Http\Controllers\Api\Restaurant;

use App\Models\Expense;
use App\Models\Restaurant\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Day / period summary for the owner: sales, food cost, expenses, profit.
 * Reads only restaurant_orders + the shop's own expenses rows.
 */
class RestaurantReportController extends RestaurantBaseController
{
    public function summary(Request $request)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $from = $request->input('from', now()->toDateString());
        $to = $request->input('to', $from);
        $data = $this->summaryData($shop, $from, $to);
        $data['previous'] = $this->previousPeriod($shop, $from, $to);
        return $this->ok($data);
    }

    /**
     * Totals for the period of the same length just before [from, to],
     * e.g. 1-7 Dec is compared with 24-30 Nov. Used for "up 12% vs before".
     */
    protected function previousPeriod(\App\Models\Shop $shop, string $from, string $to): ?array
    {
        try {
            $f = \Carbon\Carbon::parse($from)->startOfDay();
            $t = \Carbon\Carbon::parse($to)->startOfDay();
            $days = $f->diffInDays($t) + 1;
            $pTo = $f->copy()->subDay();
            $pFrom = $pTo->copy()->subDays($days - 1);
            $prev = $this->summaryData($shop, $pFrom->toDateString(), $pTo->toDateString());
            return ['from' => $prev['from'], 'to' => $prev['to'], 'days' => $days, 'totals' => $prev['totals']];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Money received per payment method on paid bills in a period, from the payment lines
     * (split bills count each part under its own method; udhaar = 'credit').
     */
    protected function paymentsByMethod(int $shopId, string $from, string $to)
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('restaurant_order_payments')) {
            return Order::where('shop_id', $shopId)->where('status', 'paid')
                ->whereDate('business_date', '>=', $from)->whereDate('business_date', '<=', $to)
                ->select('payment_method', DB::raw('COUNT(*) as orders'), DB::raw('SUM(total) as amount'))
                ->groupBy('payment_method')->orderByDesc('amount')->get();
        }
        return DB::table('restaurant_order_payments as p')
            ->join('restaurant_orders as o', 'o.id', '=', 'p.order_id')
            ->where('o.shop_id', $shopId)->where('o.status', 'paid')->whereNull('o.deleted_at')
            ->whereDate('o.business_date', '>=', $from)->whereDate('o.business_date', '<=', $to)
            ->select('p.method as payment_method', DB::raw('COUNT(DISTINCT p.order_id) as orders'), DB::raw('SUM(p.amount) as amount'))
            ->groupBy('p.method')->orderByDesc('amount')->get();
    }

    /** All summary figures for a period (used by the Reports page and the Business report). */
    protected function summaryData(\App\Models\Shop $shop, string $from, string $to): array
    {

        // Column names are table-qualified because one query below joins users.
        $base = fn () => Order::where('restaurant_orders.shop_id', $shop->id)
            ->whereDate('restaurant_orders.business_date', '>=', $from)
            ->whereDate('restaurant_orders.business_date', '<=', $to);

        $paid = $base()->where('restaurant_orders.status', 'paid');

        $totals = (clone $paid)->selectRaw('
            COUNT(*) as orders,
            COALESCE(SUM(subtotal),0) as subtotal,
            COALESCE(SUM(discount_amount),0) as discounts,
            COALESCE(SUM(service_charge_amount),0) as service_charges,
            COALESCE(SUM(tax_amount),0) as tax,
            COALESCE(SUM(delivery_fee),0) as delivery_fees,
            COALESCE(SUM(total),0) as sales,
            COALESCE(SUM(cost_total),0) as food_cost
        ')->first();

        $byPayment = $this->paymentsByMethod($shop->id, $from, $to);

        $byType = (clone $paid)->select('order_type', DB::raw('COUNT(*) as orders'), DB::raw('SUM(total) as amount'))
            ->groupBy('order_type')->orderByDesc('amount')->get();

        // Deliveries per rider (staff of type Rider), paid delivery orders only; cash = cash part of each bill
        $byRider = collect();
        if (\Illuminate\Support\Facades\Schema::hasColumn('restaurant_orders', 'rider_id')) {
            $q = (clone $paid)->where('restaurant_orders.order_type', 'delivery');
            if (\Illuminate\Support\Facades\Schema::hasTable('restaurant_order_payments')) {
                $cashPerOrder = DB::table('restaurant_order_payments')->where('method', 'cash')
                    ->select('order_id', DB::raw('SUM(amount) as cash'))->groupBy('order_id');
                $q->leftJoinSub($cashPerOrder, 'pc', 'pc.order_id', '=', 'restaurant_orders.id');
                $cashSql = 'COALESCE(SUM(pc.cash),0)';
            } else {
                $cashSql = "SUM(CASE WHEN restaurant_orders.payment_method = 'cash' THEN restaurant_orders.total ELSE 0 END)";
            }
            $byRider = $q->selectRaw("COALESCE(restaurant_orders.rider_name, 'No rider') as rider, COUNT(*) as orders, SUM(restaurant_orders.total) as amount, {$cashSql} as cash")
                ->groupBy('restaurant_orders.rider_name')->orderByDesc('amount')->get();
        }

        $byCashier = (clone $paid)->leftJoin('users', 'users.id', '=', 'restaurant_orders.paid_by')
            ->select('users.name as cashier', DB::raw('COUNT(*) as orders'), DB::raw('SUM(restaurant_orders.total) as amount'), DB::raw('SUM(restaurant_orders.discount_amount) as discounts'))
            ->groupBy('users.name')->orderByDesc('amount')->get();

        $topItems = DB::table('restaurant_order_items as i')
            ->join('restaurant_orders as o', 'o.id', '=', 'i.order_id')
            ->where('o.shop_id', $shop->id)->where('o.status', 'paid')->whereNull('o.deleted_at')
            ->whereDate('o.business_date', '>=', $from)->whereDate('o.business_date', '<=', $to)
            ->select('i.name', DB::raw('SUM(i.quantity) as qty'), DB::raw('SUM(i.line_total) as amount'), DB::raw('SUM(i.unit_cost * i.quantity) as cost'))
            ->groupBy('i.name')->orderByDesc('amount')->limit(200)->get();

        $byDay = (clone $paid)->selectRaw('DATE(restaurant_orders.business_date) as d, COUNT(*) as orders, SUM(restaurant_orders.total) as sales, SUM(restaurant_orders.tax_amount) as tax, SUM(restaurant_orders.cost_total) as food_cost')
            ->groupBy(DB::raw('DATE(restaurant_orders.business_date)'))->orderBy('d')->get();

        $cancelled = $base()->where('restaurant_orders.status', 'cancelled')
            ->selectRaw('COUNT(*) as orders, COALESCE(SUM(total),0) as amount')->first();
        $open = $base()->where('restaurant_orders.status', 'open')
            ->selectRaw('COUNT(*) as orders, COALESCE(SUM(total),0) as amount')->first();

        $expenseQuery = Expense::where('shop_id', $shop->id)
            ->where('status', '!=', 'cancelled')
            ->whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to);
        $expensesTotal = (float) (clone $expenseQuery)->sum('amount');
        // Group by the plain columns (works with MySQL ONLY_FULL_GROUP_BY), then label in PHP:
        // category, else the expense name, else "Other".
        $expensesByCategory = (clone $expenseQuery)
            ->select('category', 'name', DB::raw('SUM(amount) as amount'))
            ->groupBy('category', 'name')->get()
            ->groupBy(fn ($r) => trim((string) $r->category) !== '' ? $r->category : ($r->name ?: 'Other'))
            ->map(fn ($rows, $label) => ['category' => $label, 'amount' => round((float) $rows->sum('amount'), 2)])
            ->sortByDesc('amount')->values();

        $expensesByDay = (clone $expenseQuery)
            ->selectRaw('DATE(expense_date) as d, SUM(amount) as amount')
            ->groupBy(DB::raw('DATE(expense_date)'))->pluck('amount', 'd')
            ->mapWithKeys(fn ($v, $d) => [substr((string) $d, 0, 10) => round((float) $v, 2)]);

        // Kitchen wastage (Inventory module), valued at average cost
        $wastage = \Illuminate\Support\Facades\Schema::hasTable('inventory_movements')
            ? (float) DB::table('inventory_movements')->where('shop_id', $shop->id)->where('type', 'wastage')
                ->whereBetween('date', [$from, $to])->selectRaw('COALESCE(SUM(-quantity * unit_cost),0) as v')->value('v')
            : 0.0;

        $sales = (float) $totals->sales;
        // Tax collected belongs to the government, so it is not counted as income.
        $netRevenue = $sales - (float) $totals->tax;
        $foodCost = (float) $totals->food_cost;
        $grossProfit = $netRevenue - $foodCost;
        $netProfit = $grossProfit - $expensesTotal - $wastage;

        return [
            'from' => $from,
            'to' => $to,
            'totals' => [
                'orders' => (int) $totals->orders,
                'subtotal' => (float) $totals->subtotal,
                'discounts' => (float) $totals->discounts,
                'service_charges' => (float) $totals->service_charges,
                'tax' => (float) $totals->tax,
                'delivery_fees' => (float) $totals->delivery_fees,
                'sales' => $sales,
                'net_revenue' => round($netRevenue, 2),
                'food_cost' => $foodCost,
                'gross_profit' => round($grossProfit, 2),
                'expenses' => round($expensesTotal, 2),
                'wastage' => round($wastage, 2),
                'net_profit' => round($netProfit, 2),
                'average_bill' => $totals->orders > 0 ? round($sales / $totals->orders, 2) : 0,
            ],
            'by_payment_method' => $byPayment,
            'by_order_type' => $byType,
            'by_cashier' => $byCashier,
            'by_rider' => $byRider,
            'top_items' => $topItems,
            'by_day' => $byDay,
            'expenses_by_category' => $expensesByCategory,
            'expenses_by_day' => $expensesByDay,
            'drawer' => $this->drawer($shop->id, $from, $to),
            'cancelled' => ['orders' => (int) $cancelled->orders, 'amount' => (float) $cancelled->amount],
            'open' => ['orders' => (int) $open->orders, 'amount' => (float) $open->amount],
        ];
    }

    /**
     * Dashboard for the restaurant. Everyone with POS access gets the operational part
     * (running orders, kitchen queue). Money figures (sales, profit, khata, stock value)
     * are only sent to users allowed to see restaurant reports.
     */
    public function dashboard(Request $request)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $user = $request->user();
        $allowed = collect(['restaurant-pos.view', 'restaurant-kitchen.view', 'restaurant-reports.view'])
            ->contains(fn ($p) => $user->hasPermission($p, $shop->id));
        if (!$allowed) {
            return $this->fail('Permission denied', 403);
        }
        $canMoney = $user->hasPermission('restaurant-reports.view', $shop->id);
        $today = now()->toDateString();

        $open = Order::where('shop_id', $shop->id)->where('status', 'open')
            ->orderBy('id')->get(['id', 'token_label', 'order_type', 'table_label', 'total', 'kitchen_status', 'created_at']);
        $kitchen = Order::where('shop_id', $shop->id)->whereIn('status', ['open', 'paid'])
            ->whereIn('kitchen_status', ['pending', 'ready'])
            ->selectRaw("SUM(kitchen_status = 'pending') as pending, SUM(kitchen_status = 'ready') as ready, MIN(CASE WHEN kitchen_status = 'pending' THEN created_at END) as oldest")
            ->first();

        $data = [
            'can_see_money' => $canMoney,
            'running' => [
                'count' => $open->count(),
                'orders' => $open->take(30)->values(),
                'tables_busy' => $open->whereNotNull('table_label')->pluck('table_label')->unique()->values(),
            ],
            'kitchen' => [
                'pending' => (int) ($kitchen->pending ?? 0),
                'ready' => (int) ($kitchen->ready ?? 0),
                'oldest_minutes' => $kitchen && $kitchen->oldest ? (int) floor(\Carbon\Carbon::parse($kitchen->oldest)->diffInMinutes(now())) : null,
            ],
            'today_bills' => Order::where('shop_id', $shop->id)->whereDate('business_date', $today)->where('status', 'paid')->count(),
        ];

        if (!$canMoney) {
            return $this->ok($data);
        }

        $paidOn = fn ($from, $to) => Order::where('shop_id', $shop->id)->where('status', 'paid')
            ->whereDate('business_date', '>=', $from)->whereDate('business_date', '<=', $to);

        $t = $paidOn($today, $today)->selectRaw('COUNT(*) c, COALESCE(SUM(total),0) s, COALESCE(SUM(cost_total),0) f, COALESCE(SUM(tax_amount),0) tx, COALESCE(SUM(discount_amount),0) d')->first();
        $yesterday = now()->subDay()->toDateString();
        $y = (float) $paidOn($yesterday, $yesterday)->sum('total');

        $expensesToday = (float) Expense::where('shop_id', $shop->id)->where('status', '!=', 'cancelled')->whereDate('expense_date', $today)->sum('amount');
        $hasInv = \Illuminate\Support\Facades\Schema::hasTable('inventory_movements');
        $wastageToday = $hasInv ? (float) DB::table('inventory_movements')->where('shop_id', $shop->id)->where('type', 'wastage')
            ->where('date', $today)->selectRaw('COALESCE(SUM(-quantity * unit_cost),0) v')->value('v') : 0.0;

        // Last 7 days
        $from7 = now()->subDays(6)->toDateString();
        $byDay = $paidOn($from7, $today)->selectRaw('DATE(business_date) d, SUM(total) s, COUNT(*) c')->groupBy(DB::raw('DATE(business_date)'))->get()->keyBy('d');
        $last7 = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = now()->subDays($i)->toDateString();
            $last7[] = ['date' => $d, 'sales' => (float) ($byDay[$d]->s ?? 0), 'bills' => (int) ($byDay[$d]->c ?? 0)];
        }

        // Today by hour
        $byHour = $paidOn($today, $today)->selectRaw('HOUR(created_at) h, SUM(total) s')->groupBy(DB::raw('HOUR(created_at)'))->pluck('s', 'h');

        $byMethod = $this->paymentsByMethod($shop->id, $today, $today);
        $byType = $paidOn($today, $today)->select('order_type', DB::raw('SUM(total) as amount'), DB::raw('COUNT(*) as orders'))->groupBy('order_type')->get();

        $topItems = DB::table('restaurant_order_items as i')->join('restaurant_orders as o', 'o.id', '=', 'i.order_id')
            ->where('o.shop_id', $shop->id)->where('o.status', 'paid')->whereNull('o.deleted_at')->whereDate('o.business_date', $today)
            ->select('i.name', DB::raw('SUM(i.quantity) qty'), DB::raw('SUM(i.line_total) amount'))
            ->groupBy('i.name')->orderByDesc('amount')->limit(6)->get();

        // Udhaar outstanding from restaurant bills (still unpaid in Customer Receipts)
        // Due = total - paid (Customer Receipts updates `paid`, not the stored balance column)
        $udhaar = (float) DB::table('sales')->where('shop_id', $shop->id)->whereNull('deleted_at')
            ->whereIn('id', Order::where('shop_id', $shop->id)->whereNotNull('sale_id')->pluck('sale_id'))
            ->selectRaw('COALESCE(SUM(GREATEST(total - paid, 0)), 0) as due')->value('due');

        $lowStock = [];
        if ($hasInv) {
            $lowStock = \App\Services\Inventory\InventoryService::items($shop->id)->where('is_active', true)->get()
                ->filter(fn ($p) => ($m = (float) (($p->metadata ?? [])['min_stock'] ?? 0)) > 0 && (float) $p->stock_quantity <= $m)
                ->take(8)->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'stock' => (float) $p->stock_quantity, 'unit' => $p->unit, 'min' => (float) (($p->metadata ?? [])['min_stock'] ?? 0)])
                ->values();
        }

        $staff = null;
        if (\Illuminate\Support\Facades\Schema::hasTable('staff_members')) {
            $active = DB::table('staff_members')->where('shop_id', $shop->id)->where('is_active', true)->whereNull('deleted_at')->count();
            $att = DB::table('staff_attendance')->where('shop_id', $shop->id)->where('date', $today)
                ->selectRaw("SUM(status IN ('present','half_day')) p, SUM(status = 'absent') a, SUM(status = 'leave') l")->first();
            $staff = ['active' => $active, 'present' => (int) ($att->p ?? 0), 'absent' => (int) ($att->a ?? 0), 'leave' => (int) ($att->l ?? 0)];
        }

        $sales = (float) $t->s;
        $data['money'] = [
            'sales' => $sales,
            'bills' => (int) $t->c,
            'average_bill' => $t->c > 0 ? round($sales / $t->c, 2) : 0,
            'yesterday_sales' => $y,
            'change_pct' => $y > 0 ? round(($sales - $y) / $y * 100) : null,
            'discounts' => (float) $t->d,
            'food_cost' => (float) $t->f,
            'expenses' => round($expensesToday, 2),
            'wastage' => round($wastageToday, 2),
            'profit' => round($sales - (float) $t->tx - (float) $t->f - $expensesToday - $wastageToday, 2),
            'open_value' => round((float) $open->sum('total'), 2),
            'udhaar_outstanding' => round($udhaar, 2),
        ];
        $data['last7'] = $last7;
        $data['by_hour'] = $byHour;
        $data['by_method'] = $byMethod;
        $data['by_type'] = $byType;
        $data['top_items'] = $topItems;
        $data['low_stock'] = $lowStock;
        $data['staff'] = $staff;

        return $this->ok($data);
    }

    // =====================================================================
    // DRAWER CASH: what should be in the till for a period
    //   + cash bills + udhaar collected in cash
    //   - expenses / salaries / advances paid "from drawer" - supplier bills paid "from drawer"
    // =====================================================================
    protected function drawer(int $shopId, string $from, string $to): array
    {
        // Cash part of every paid bill (a split bill counts only its cash part)
        $cashSales = (float) ($this->paymentsByMethod($shopId, $from, $to)->firstWhere('payment_method', 'cash')->amount ?? 0);

        $saleIds = Order::where('shop_id', $shopId)->whereNotNull('sale_id')->pluck('sale_id');
        $udhaarCash = $saleIds->isEmpty() ? 0.0 : (float) DB::table('payments')->where('shop_id', $shopId)
            ->where('payable_type', \App\Models\Sale::class)->whereIn('payable_id', $saleIds)
            ->whereIn('payment_method', ['cash', 'drawer_cash'])
            ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)->sum('amount');

        $drawerExpenses = Expense::where('shop_id', $shopId)->where('status', '!=', 'cancelled')->where('payment_method', 'drawer_cash')
            ->whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to)
            ->select('name', 'category', 'amount', 'expense_date')->orderBy('expense_date')->get();

        $supplierFromDrawer = (float) DB::table('payments')->where('shop_id', $shopId)
            ->where('payable_type', \App\Models\Purchase::class)->where('payment_method', 'drawer_cash')
            ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)->sum('amount');

        $out = round((float) $drawerExpenses->sum('amount') + $supplierFromDrawer, 2);

        return [
            'cash_sales' => round($cashSales, 2),
            'udhaar_collected_cash' => round($udhaarCash, 2),
            'cash_in' => round($cashSales + $udhaarCash, 2),
            'drawer_expenses' => round((float) $drawerExpenses->sum('amount'), 2),
            'drawer_expense_list' => $drawerExpenses,
            'supplier_paid_from_drawer' => round($supplierFromDrawer, 2),
            'cash_out' => $out,
            'expected_in_drawer' => round($cashSales + $udhaarCash - $out, 2),
        ];
    }

    public function drawerCash(Request $request)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();
        $from = $request->input('from', now()->toDateString());
        return $this->ok($this->drawer($shop->id, $from, $request->input('to', $from)));
    }

    // =====================================================================
    // BUSINESS REPORT (A to Z) - one screen for the owner
    // =====================================================================
    public function business(Request $request)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());
        $summary = $this->summaryData($shop, $from, $to);
        $summary['previous'] = $this->previousPeriod($shop, $from, $to);
        $sid = $shop->id;

        // ---- Items: all menu items with their sales (incl. items that did not sell)
        $sold = collect($summary['top_items'])->keyBy('name');
        $notSold = \App\Models\Restaurant\MenuItem::where('shop_id', $sid)->where('is_available', true)
            ->whereNotIn('name', $sold->keys())->orderBy('name')->pluck('name');

        // ---- Hours (busiest time of day)
        $byHour = Order::where('shop_id', $sid)->where('status', 'paid')
            ->whereDate('business_date', '>=', $from)->whereDate('business_date', '<=', $to)
            ->selectRaw('HOUR(created_at) h, COUNT(*) orders, SUM(total) sales')->groupBy(DB::raw('HOUR(created_at)'))->orderBy('h')->get();

        // ---- Udhaar (customer khata from restaurant bills)
        $creditOrders = Order::where('shop_id', $sid)->whereNotNull('sale_id');
        $udhaarGiven = (float) ($this->paymentsByMethod($sid, $from, $to)->firstWhere('payment_method', 'credit')->amount ?? 0);
        $saleIds = (clone $creditOrders)->pluck('sale_id');
        $udhaarCollected = $saleIds->isEmpty() ? 0.0 : (float) DB::table('payments')->where('shop_id', $sid)
            ->where('payable_type', \App\Models\Sale::class)->whereIn('payable_id', $saleIds)
            ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)->sum('amount');
        // Due = total - paid (Customer Receipts updates `paid`, not the stored balance column)
        $udhaarOutstanding = $saleIds->isEmpty() ? 0.0 : (float) DB::table('sales')->whereIn('id', $saleIds)->whereNull('deleted_at')
            ->selectRaw('COALESCE(SUM(GREATEST(total - paid, 0)), 0) as due')->value('due');
        $topDebtors = $saleIds->isEmpty() ? collect() : DB::table('sales as s')->join('customers as c', 'c.id', '=', 's.customer_id')
            ->whereIn('s.id', $saleIds)->whereNull('s.deleted_at')->whereRaw('s.total - s.paid > 0.005')
            ->select('c.name', 'c.phone', DB::raw('SUM(s.total - s.paid) as due'), DB::raw('COUNT(*) as bills'))
            ->groupBy('c.id', 'c.name', 'c.phone')->orderByDesc('due')->limit(10)->get();

        // ---- Purchases (stock-in bills) and supplier dues
        $hasInv = \Illuminate\Support\Facades\Schema::hasTable('inventory_movements');
        $purchases = ['bills' => 0, 'total' => 0, 'paid' => 0, 'due' => 0, 'supplier_dues' => 0, 'by_supplier' => []];
        $inventory = ['stock_value' => 0, 'items' => 0, 'low' => [], 'used_value' => 0, 'wastage' => 0, 'wastage_by_reason' => []];
        if ($hasInv) {
            $pIds = DB::table('inventory_movements')->where('shop_id', $sid)->where('type', 'stock_in')->whereNotNull('purchase_id')->distinct()->pluck('purchase_id');
            // Table-qualified columns: the by-supplier query below joins suppliers (which also has id / deleted_at)
            $pq = DB::table('purchases')->whereIn('purchases.id', $pIds)->whereNull('purchases.deleted_at')
                ->whereDate('purchases.purchase_date', '>=', $from)->whereDate('purchases.purchase_date', '<=', $to);
            $purchases = [
                'bills' => (clone $pq)->count(),
                'total' => round((float) (clone $pq)->sum('purchases.total'), 2),
                'paid' => round((float) (clone $pq)->sum('purchases.paid'), 2),
                'due' => round((float) (clone $pq)->sum('purchases.balance'), 2),
                'supplier_dues' => round((float) DB::table('suppliers')->where('shop_id', $sid)
                    ->when(\Illuminate\Support\Facades\Schema::hasColumn('suppliers', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))->sum('balance'), 2),
                'by_supplier' => (clone $pq)->leftJoin('suppliers as su', 'su.id', '=', 'purchases.supplier_id')
                    ->select(DB::raw("COALESCE(su.name, 'Cash purchase') as supplier"), DB::raw('COUNT(*) as bills'), DB::raw('SUM(purchases.total) as total'), DB::raw('SUM(purchases.balance) as due'))
                    ->groupBy('su.name')->orderByDesc('total')->get(),
            ];

            $items = \App\Services\Inventory\InventoryService::items($sid)->where('is_active', true)->get();
            $mv = DB::table('inventory_movements')->where('shop_id', $sid)->whereBetween('date', [$from, $to]);
            $inventory = [
                'stock_value' => round($items->sum(fn ($p) => max(0, (float) $p->stock_quantity) * (float) $p->purchase_price), 2),
                'items' => $items->count(),
                'low' => $items->filter(fn ($p) => ($m = (float) (($p->metadata ?? [])['min_stock'] ?? 0)) > 0 && (float) $p->stock_quantity <= $m)
                    ->map(fn ($p) => ['name' => $p->name, 'stock' => (float) $p->stock_quantity, 'unit' => $p->unit, 'min' => (float) (($p->metadata ?? [])['min_stock'] ?? 0)])->values(),
                'used_value' => round((float) (clone $mv)->whereIn('type', ['recipe', 'usage'])->selectRaw('COALESCE(SUM(-quantity*unit_cost),0) v')->value('v'), 2),
                'wastage' => round((float) (clone $mv)->where('type', 'wastage')->selectRaw('COALESCE(SUM(-quantity*unit_cost),0) v')->value('v'), 2),
                'wastage_by_reason' => (clone $mv)->where('type', 'wastage')->select('reason', DB::raw('SUM(-quantity*unit_cost) as value'))->groupBy('reason')->get()
                    ->map(fn ($r) => ['reason' => $r->reason ?: 'Other', 'value' => round((float) $r->value, 2)])->values(),
            ];
        }

        // ---- Staff: attendance in the period, salaries and advances paid
        $staff = null;
        if (\Illuminate\Support\Facades\Schema::hasTable('staff_members')) {
            $members = DB::table('staff_members as m')->leftJoin('staff_types as t', 't.id', '=', 'm.staff_type_id')
                ->where('m.shop_id', $sid)->where('m.is_active', true)->whereNull('m.deleted_at')
                ->orderBy('m.name')->get(['m.id', 'm.name', 'm.monthly_salary', 't.name as type']);
            $att = DB::table('staff_attendance')->where('shop_id', $sid)->whereBetween('date', [$from, $to])
                ->select('staff_member_id', 'status', DB::raw('COUNT(*) as n'))->groupBy('staff_member_id', 'status')->get()->groupBy('staff_member_id');
            $paidSalary = DB::table('staff_salary_payments as p')->join('staff_payslips as s', 's.id', '=', 'p.payslip_id')
                ->where('p.shop_id', $sid)->whereBetween('p.paid_on', [$from, $to])
                ->select('s.staff_member_id', DB::raw('SUM(p.amount) as paid'))->groupBy('s.staff_member_id')->pluck('paid', 'staff_member_id');
            $advances = DB::table('staff_advances')->where('shop_id', $sid)->whereBetween('date', [$from, $to])
                ->select('staff_member_id', DB::raw('SUM(amount) as amt'))->groupBy('staff_member_id')->pluck('amt', 'staff_member_id');
            $days = (int) floor(\Carbon\Carbon::parse($from)->diffInDays(\Carbon\Carbon::parse(min($to, now()->toDateString())))) + 1;

            $rows = $members->map(function ($m) use ($att, $paidSalary, $advances, $days) {
                $a = collect($att->get($m->id, []))->pluck('n', 'status');
                $marked = (int) $a->sum();
                return [
                    'name' => $m->name, 'type' => $m->type,
                    'present' => (int) ($a['present'] ?? 0), 'absent' => (int) ($a['absent'] ?? 0),
                    'half_day' => (int) ($a['half_day'] ?? 0), 'leave' => (int) ($a['leave'] ?? 0), 'off' => (int) ($a['off'] ?? 0),
                    'not_marked' => max(0, $days - $marked),
                    'salary' => (float) $m->monthly_salary,
                    'salary_paid' => (float) ($paidSalary[$m->id] ?? 0),
                    'advances' => (float) ($advances[$m->id] ?? 0),
                ];
            });
            $staff = [
                'days' => max(0, $days),
                'active' => $members->count(),
                'monthly_payroll' => round((float) $members->sum('monthly_salary'), 2),
                'salary_paid' => round((float) $rows->sum('salary_paid'), 2),
                'advances' => round((float) $rows->sum('advances'), 2),
                'salary_due' => round((float) DB::table('staff_payslips')->where('shop_id', $sid)->whereIn('status', ['draft', 'partial'])->selectRaw('COALESCE(SUM(net_salary - paid_amount),0) v')->value('v'), 2),
                'rows' => $rows,
            ];
        }

        return $this->ok([
            'from' => $from,
            'to' => $to,
            'generated_at' => now()->toIso8601String(),
            'generated_by' => $request->user()->name,
            'shop' => [
                'name' => $shop->name, 'address' => $shop->address, 'phone' => $shop->phone,
                'logo_url' => $shop->logo ? \Illuminate\Support\Facades\Storage::disk('public')->url($shop->logo) : null,
            ],
            'summary' => $summary,
            'by_hour' => $byHour,
            'items_not_sold' => $notSold,
            'drawer' => $this->drawer($sid, $from, $to),
            'udhaar' => [
                'given' => round($udhaarGiven, 2), 'collected' => round($udhaarCollected, 2),
                'outstanding' => round($udhaarOutstanding, 2), 'top_debtors' => $topDebtors,
            ],
            'purchases' => $purchases,
            'inventory' => $inventory,
            'staff' => $staff,
        ]);
    }
}
