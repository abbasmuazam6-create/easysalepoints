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
            ->groupBy('i.name')->orderByDesc('amount')->limit(15)->get();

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
            'expenses_by_category' => $expensesByCategory,
            'cancelled' => ['orders' => (int) $cancelled->orders, 'amount' => (float) $cancelled->amount],
            'open' => ['orders' => (int) $open->orders, 'amount' => (float) $open->amount],
        ]);
    }
}
