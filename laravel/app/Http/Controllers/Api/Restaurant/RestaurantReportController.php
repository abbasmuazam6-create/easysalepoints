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

        $byPayment = (clone $paid)->select('payment_method', DB::raw('COUNT(*) as orders'), DB::raw('SUM(total) as amount'))
            ->groupBy('payment_method')->orderByDesc('amount')->get();

        $byType = (clone $paid)->select('order_type', DB::raw('COUNT(*) as orders'), DB::raw('SUM(total) as amount'))
            ->groupBy('order_type')->orderByDesc('amount')->get();

        $byCashier = (clone $paid)->leftJoin('users', 'users.id', '=', 'restaurant_orders.paid_by')
            ->select('users.name as cashier', DB::raw('COUNT(*) as orders'), DB::raw('SUM(restaurant_orders.total) as amount'), DB::raw('SUM(restaurant_orders.discount_amount) as discounts'))
            ->groupBy('users.name')->orderByDesc('amount')->get();

        $topItems = DB::table('restaurant_order_items as i')
            ->join('restaurant_orders as o', 'o.id', '=', 'i.order_id')
            ->where('o.shop_id', $shop->id)->where('o.status', 'paid')->whereNull('o.deleted_at')
            ->whereDate('o.business_date', '>=', $from)->whereDate('o.business_date', '<=', $to)
            ->select('i.name', DB::raw('SUM(i.quantity) as qty'), DB::raw('SUM(i.line_total) as amount'), DB::raw('SUM(i.unit_cost * i.quantity) as cost'))
            ->groupBy('i.name')->orderByDesc('amount')->limit(200)->get();

        $byDay = (clone $paid)->selectRaw('DATE(restaurant_orders.business_date) as d, COUNT(*) as orders, SUM(restaurant_orders.total) as sales, SUM(restaurant_orders.cost_total) as food_cost')
            ->groupBy(DB::raw('DATE(restaurant_orders.business_date)'))->orderBy('d')->get();

        $cancelled = $base()->where('restaurant_orders.status', 'cancelled')
            ->selectRaw('COUNT(*) as orders, COALESCE(SUM(total),0) as amount')->first();
        $open = $base()->where('restaurant_orders.status', 'open')
            ->selectRaw('COUNT(*) as orders, COALESCE(SUM(total),0) as amount')->first();

        $expenseQuery = Expense::where('shop_id', $shop->id)
            ->where('status', '!=', 'cancelled')
            ->whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to);
        $expensesTotal = (float) (clone $expenseQuery)->sum('amount');
        $expensesByCategory = (clone $expenseQuery)
            ->select(DB::raw("COALESCE(NULLIF(category,''), name, 'Other') as category"), DB::raw('SUM(amount) as amount'))
            ->groupBy(DB::raw("COALESCE(NULLIF(category,''), name, 'Other')"))->orderByDesc('amount')->get();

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

        return $this->ok([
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
            'top_items' => $topItems,
            'by_day' => $byDay,
            'expenses_by_category' => $expensesByCategory,
            'cancelled' => ['orders' => (int) $cancelled->orders, 'amount' => (float) $cancelled->amount],
            'open' => ['orders' => (int) $open->orders, 'amount' => (float) $open->amount],
        ]);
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

        $byMethod = $paidOn($today, $today)->select('payment_method', DB::raw('SUM(total) as amount'), DB::raw('COUNT(*) as orders'))->groupBy('payment_method')->get();
        $byType = $paidOn($today, $today)->select('order_type', DB::raw('SUM(total) as amount'), DB::raw('COUNT(*) as orders'))->groupBy('order_type')->get();

        $topItems = DB::table('restaurant_order_items as i')->join('restaurant_orders as o', 'o.id', '=', 'i.order_id')
            ->where('o.shop_id', $shop->id)->where('o.status', 'paid')->whereNull('o.deleted_at')->whereDate('o.business_date', $today)
            ->select('i.name', DB::raw('SUM(i.quantity) qty'), DB::raw('SUM(i.line_total) amount'))
            ->groupBy('i.name')->orderByDesc('amount')->limit(6)->get();

        // Udhaar outstanding from restaurant bills (still unpaid in Customer Receipts)
        $udhaar = (float) DB::table('sales')->where('shop_id', $shop->id)->whereNull('deleted_at')
            ->whereIn('id', Order::where('shop_id', $shop->id)->whereNotNull('sale_id')->pluck('sale_id'))
            ->sum('balance');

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
}
