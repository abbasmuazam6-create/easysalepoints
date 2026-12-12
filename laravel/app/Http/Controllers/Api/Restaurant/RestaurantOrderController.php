<?php

namespace App\Http\Controllers\Api\Restaurant;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\Restaurant\MenuItem;
use App\Models\Restaurant\Order;
use App\Models\Shop;
use App\Services\Restaurant\RestaurantSettings;
use App\Services\Restaurant\TokenService;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * Restaurant orders. Completely separate from SaleController:
 * no products, no stock_movements, no sales rows are touched.
 *
 * Money rule: the client only sends menu item ids, quantities and a discount.
 * Prices, tax, service charge and totals are always computed here on the server.
 */
class RestaurantOrderController extends RestaurantBaseController
{
    /** Reserved payment method key: the whole bill goes on the customer's khata. */
    public const CREDIT = 'credit';

    // ============================================================
    // LIST
    // ============================================================
    public function index(Request $request)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $q = Order::where('shop_id', $shop->id)->with(['items', 'payments', 'user:id,name']);
        if ($request->boolean('deleted')) {
            // Deleted orders (hidden from everything else), newest deletions first
            $q = Order::onlyTrashed()->where('shop_id', $shop->id)->with(['items', 'payments', 'user:id,name']);
            if (\Illuminate\Support\Facades\Schema::hasColumn('restaurant_orders', 'deleted_by')) {
                $q->leftJoin('users as du', 'du.id', '=', 'restaurant_orders.deleted_by')
                    ->select('restaurant_orders.*', 'du.name as deleted_by_name');
            }
            return $this->ok($q->orderByDesc('restaurant_orders.deleted_at')->limit(500)->get());
        }

        if ($request->filled('from') || $request->filled('to')) {
            if ($request->filled('from')) $q->whereDate('business_date', '>=', $request->from);
            if ($request->filled('to')) $q->whereDate('business_date', '<=', $request->to);
        } elseif (!$request->boolean('all_dates')) {
            $q->whereDate('business_date', $request->input('date', now()->toDateString()));
        }

        if ($request->filled('status')) {
            $q->whereIn('status', explode(',', $request->status));
        }
        // Udhaar bills (on a customer's khata), any date
        if ($request->boolean('khata')) {
            $q->whereNotNull('sale_id')->where('status', 'paid');
        }
        if ($request->filled('kitchen_status')) {
            $q->whereIn('kitchen_status', explode(',', $request->kitchen_status));
        }
        // Kitchen screen of one station: orders that have items for it ('main' = items without a station)
        if ($request->filled('station') && $this->hasStationColumns()) {
            $st = $request->station;
            $q->whereHas('items', fn ($w) => $st === 'main' ? $w->whereNull('station') : $w->where('station', $st));
        }
        if ($request->filled('order_type')) {
            $q->where('order_type', $request->order_type);
        }
        if ($request->filled('rider_id') && $this->hasRiderColumns()) {
            $q->where('rider_id', (int) $request->rider_id);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $q->where(fn ($w) => $w->where('token_label', 'like', "%{$s}%")
                ->orWhere('order_no', 'like', "%{$s}%")
                ->orWhere('customer_name', 'like', "%{$s}%")
                ->orWhere('customer_phone', 'like', "%{$s}%")
                ->orWhere('table_label', 'like', "%{$s}%"));
        }

        $sort = $request->input('sort', 'desc') === 'asc' ? 'asc' : 'desc';
        $orders = $q->orderBy('id', $sort)->limit(500)->get();

        // Khata status of udhaar bills (from the mirrored sales row that Customer Receipts uses)
        $saleIds = $orders->pluck('sale_id')->filter()->values();
        if ($saleIds->isNotEmpty()) {
            // Due = total - paid. (Customer Receipts updates `paid` when money is received and
            // works the due amount out the same way; the stored `balance` column is not updated.)
            $sales = DB::table('sales')->whereIn('id', $saleIds)->get(['id', 'total', 'paid', 'deleted_at'])->keyBy('id');
            foreach ($orders as $o) {
                if ($o->sale_id && isset($sales[$o->sale_id])) {
                    $sale = $sales[$o->sale_id];
                    $o->setAttribute('khata_paid', round((float) $sale->paid, 2));
                    $o->setAttribute('khata_balance', $sale->deleted_at ? 0.0 : round(max(0, (float) $sale->total - (float) $sale->paid), 2));
                }
            }
        }
        if ($request->boolean('khata') && !$request->boolean('include_settled')) {
            $orders = $orders->filter(fn ($o) => (float) ($o->khata_balance ?? 0) > 0)->values();
        }

        return $this->ok($orders);
    }

    public function show(Request $request, $id)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $order = Order::where('shop_id', $shop->id)
            ->with(['items', 'payments', 'user:id,name', 'paidByUser:id,name'])
            ->findOrFail($id);

        return $this->ok($order);
    }

    // ============================================================
    // CREATE (sends to kitchen; optionally pays at once)
    // ============================================================
    public function store(Request $request)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $settings = RestaurantSettings::get($shop->id);
        $v = Validator::make($request->all(), $this->orderRules($settings) + $this->paymentRules($settings, true));
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());
        $data = $v->validated();

        if (($data['discount_amount'] ?? 0) > 0 && !$request->user()->hasPermission('restaurant-orders.discount', $shop->id)) {
            return $this->fail('You are not allowed to give discounts.', 403);
        }

        try {
            $order = DB::transaction(function () use ($shop, $settings, $data, $request) {
                $date = now()->toDateString();
                $tokenNo = TokenService::next($shop->id, $date);
                $tokenLabel = TokenService::label($tokenNo, $settings);

                $order = Order::create([
                    'shop_id' => $shop->id,
                    'user_id' => $request->user()->id,
                    'order_no' => 'RO-' . now()->format('ymd') . '-' . str_pad((string) $tokenNo, 4, '0', STR_PAD_LEFT),
                    'business_date' => $date,
                    'token_no' => $tokenNo,
                    'token_label' => $tokenLabel,
                    'source' => 'pos',
                    'order_type' => $data['order_type'],
                    'table_label' => $data['order_type'] === 'dine_in' ? ($data['table_label'] ?? null) : null,
                    'customer_name' => $data['customer_name'] ?? null,
                    'customer_phone' => $data['customer_phone'] ?? null,
                    'customer_address' => $data['customer_address'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'status' => 'open',
                    // Kitchen flow off (busy counter): the KOT is printed and the order counts as served at once
                    'kitchen_status' => empty($settings['kitchen_flow']) ? 'served' : 'pending',
                    'ready_at' => empty($settings['kitchen_flow']) ? now() : null,
                ] + $this->customerAndRider($shop->id, $data));

                $this->writeItemsAndTotals($order, $shop, $settings, $data['items'], (float) ($data['discount_amount'] ?? 0), $this->chargeOverrides($data));
                $this->assignStationTokens($order, $settings);

                if (!empty($data['payment'])) {
                    $this->applyPayment($order, $settings, $data['payment'], $request->user()->id);
                }

                return $order;
            });
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Restaurant order create failed: ' . $e->getMessage(), ['shop_id' => $shop->id]);
            return $this->fail('Could not save the order. Please try again.', 500);
        }

        $order = $order->fresh(['items', 'payments', 'user:id,name', 'paidByUser:id,name']);
        if ($order->status === 'paid') $this->auditPaid($request, $shop, $order);
        return $this->ok($order, 'Order saved - token ' . $order->token_label, 201);
    }

    // ============================================================
    // UPDATE ITEMS of an open (unpaid) order, e.g. table orders more
    // ============================================================
    public function update(Request $request, $id)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $settings = RestaurantSettings::get($shop->id);
        $order = Order::where('shop_id', $shop->id)->findOrFail($id);
        if ($order->status !== 'open') {
            return $this->fail('Only open (unpaid) orders can be changed.');
        }

        $v = Validator::make($request->all(), $this->orderRules($settings));
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());
        $data = $v->validated();

        if (($data['discount_amount'] ?? 0) > 0 && !$request->user()->hasPermission('restaurant-orders.discount', $shop->id)) {
            return $this->fail('You are not allowed to give discounts.', 403);
        }

        try {
            DB::transaction(function () use ($order, $shop, $settings, $data) {
                $locked = Order::where('id', $order->id)->lockForUpdate()->first();
                if ($locked->status !== 'open') {
                    throw new \RuntimeException('This order was already paid or cancelled.');
                }

                $locked->update([
                    'order_type' => $data['order_type'],
                    'table_label' => $data['order_type'] === 'dine_in' ? ($data['table_label'] ?? null) : null,
                    'customer_name' => $data['customer_name'] ?? null,
                    'customer_phone' => $data['customer_phone'] ?? null,
                    'customer_address' => $data['customer_address'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ] + $this->customerAndRider($shop->id, $data));

                // Remember what the kitchen already finished, line by line.
                // Kitchen flow off: everything already on the order was sent on an earlier KOT.
                $flowOff = empty($settings['kitchen_flow']);
                $done = [];
                foreach ($locked->items()->get() as $old) {
                    $k = $old->menu_item_id . '|' . trim((string) $old->notes);
                    $done[$k] = ($done[$k] ?? 0) + (float) ($flowOff ? $old->quantity : $old->done_quantity);
                }

                $locked->items()->delete();
                $this->writeItemsAndTotals($locked, $shop, $settings, $data['items'], (float) ($data['discount_amount'] ?? 0), $this->chargeOverrides($data));
                $this->assignStationTokens($locked, $settings);

                $hasNew = false;
                foreach ($locked->items()->get() as $line) {
                    $k = $line->menu_item_id . '|' . trim((string) $line->notes);
                    $carry = min((float) $line->quantity, $done[$k] ?? 0);
                    $done[$k] = max(0, ($done[$k] ?? 0) - $carry);
                    if ($carry > 0) $line->update(['done_quantity' => $carry]);
                    if ((float) $line->quantity - $carry > 0.0005) $hasNew = true;
                }

                // New items go back to the kitchen as an add-on round; finished items stay marked
                if ($hasNew && $flowOff) {
                    $locked->update(['kitchen_round' => (int) $locked->kitchen_round + 1]); // KOT says ADD-ON; stays served
                } elseif ($hasNew && $locked->kitchen_status !== 'pending') {
                    $locked->update([
                        'kitchen_status' => 'pending',
                        'kitchen_round' => (int) $locked->kitchen_round + 1,
                        'ready_at' => null,
                    ]);
                }
            });
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage());
        }

        return $this->ok($order->fresh(['items', 'payments', 'user:id,name']), 'Order updated');
    }

    // ============================================================
    // PAY
    // ============================================================
    public function pay(Request $request, $id)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $settings = RestaurantSettings::get($shop->id);
        $v = Validator::make($request->all(), $this->paymentRules($settings, false));
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());

        try {
            $order = DB::transaction(function () use ($shop, $id, $settings, $v, $request) {
                $order = Order::where('shop_id', $shop->id)->lockForUpdate()->findOrFail($id);
                if ($order->status !== 'open') {
                    throw new \RuntimeException('This order is already ' . $order->status . '.');
                }
                $this->applyPayment($order, $settings, $v->validated()['payment'], $request->user()->id);
                return $order;
            });
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage());
        }

        $order = $order->fresh(['items', 'payments', 'user:id,name', 'paidByUser:id,name']);
        $this->auditPaid($request, $shop, $order);
        return $this->ok($order, 'Payment received');
    }

    /**
     * Pay several open orders with ONE payment (e.g. one table, several tokens).
     * The payment (one method or split, with udhaar) is shared out over the orders in token order,
     * so every order is saved as paid with its own payment lines; change comes from the last cash share.
     */
    public function payMany(Request $request)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $settings = RestaurantSettings::get($shop->id);
        $v = Validator::make($request->all(), array_merge($this->paymentRules($settings, false), [
            'ids' => 'required|array|min:1|max:30',
            'ids.*' => 'integer',
        ]));
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());
        $data = $v->validated();
        $payment = $data['payment'];
        $userId = $request->user()->id;

        try {
            $orders = DB::transaction(function () use ($shop, $data, $payment, $settings, $userId) {
                $orders = Order::where('shop_id', $shop->id)->whereIn('id', array_unique($data['ids']))
                    ->orderBy('id')->lockForUpdate()->get();
                if ($orders->count() !== count(array_unique($data['ids']))) {
                    throw new \RuntimeException('Some selected orders were not found.');
                }
                foreach ($orders as $o) {
                    if ($o->status !== 'open') {
                        throw new \RuntimeException('Token #' . $o->token_label . ' is already ' . $o->status . '. Unselect it and try again.');
                    }
                }
                $grand = round((float) $orders->sum('total'), 2);

                // the whole payment as parts (one method = one part for the whole amount)
                $pool = !empty($payment['parts'])
                    ? array_values(array_filter(array_map(fn ($p) => [
                        'method' => $p['method'], 'amount' => round((float) $p['amount'], 2), 'reference' => $p['reference'] ?? null,
                    ], $payment['parts']), fn ($p) => $p['amount'] > 0))
                    : [['method' => $payment['method'], 'amount' => $grand, 'reference' => $payment['reference'] ?? null]];
                $sum = round(array_sum(array_column($pool, 'amount')), 2);
                if (abs($sum - $grand) > 1.0) {
                    $left = round($grand - $sum, 2);
                    throw new \RuntimeException($left > 0
                        ? 'Payments are ' . number_format($left, 2) . ' short of the total of the selected bills.'
                        : 'Payments are ' . number_format(-$left, 2) . ' more than the total of the selected bills.');
                }

                // share out: each order takes what it needs from the parts, in order
                $shares = [];
                $i = 0;
                foreach ($orders as $n => $o) {
                    $need = round((float) $o->total, 2);
                    $mine = [];
                    $last = $n === $orders->count() - 1;
                    while ($i < count($pool) && ($need > 0.009 || $last)) {
                        $take = $last ? $pool[$i]['amount'] : min($pool[$i]['amount'], $need);
                        if ($take > 0.009) {
                            $mine[] = ['method' => $pool[$i]['method'], 'amount' => round($take, 2), 'reference' => $pool[$i]['reference']];
                        }
                        $pool[$i]['amount'] = round($pool[$i]['amount'] - $take, 2);
                        $need = round($need - $take, 2);
                        if ($pool[$i]['amount'] <= 0.009) $i++;
                        else if (!$last) break;
                    }
                    $shares[] = $mine;
                }

                // cash handed over: each cash share is exact, the last one with cash also gets the change
                $cashTotal = 0.0;
                foreach ($shares as $mine) foreach ($mine as $p) if ($p['method'] === 'cash') $cashTotal += $p['amount'];
                $received = isset($payment['amount_received']) && $payment['amount_received'] !== null ? (float) $payment['amount_received'] : null;
                if ($received !== null && $cashTotal > 0 && $received + 1.0 < $cashTotal) {
                    throw new \RuntimeException('Cash received is less than the cash part of the bills.');
                }
                $extra = $received !== null ? max(0, round($received - $cashTotal, 2)) : 0.0;
                $lastCash = null;
                foreach ($shares as $k => $mine) foreach ($mine as $p) if ($p['method'] === 'cash') $lastCash = $k;

                foreach ($orders as $k => $o) {
                    $mine = $shares[$k];
                    $cash = array_sum(array_map(fn ($p) => $p['method'] === 'cash' ? $p['amount'] : 0, $mine));
                    $this->applyPayment($o, $settings, [
                        'parts' => $mine,
                        'amount_received' => $cash > 0 ? round($cash + ($k === $lastCash ? $extra : 0), 2) : null,
                        'customer_id' => $payment['customer_id'] ?? null,
                        'customer_phone' => $payment['customer_phone'] ?? null,
                        'customer_name' => $payment['customer_name'] ?? null,
                    ], $userId);
                }
                return $orders;
            });
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage());
        }

        $fresh = Order::whereIn('id', $orders->pluck('id'))->with(['items', 'payments', 'user:id,name', 'paidByUser:id,name'])->orderBy('id')->get();
        foreach ($fresh as $o) $this->auditPaid($request, $shop, $o);
        return $this->ok($fresh, $fresh->count() . ' bills paid');
    }

    // ============================================================
    // REVERT PAYMENT - a bill paid by mistake goes back to "open" (unpaid)
    // Same permission as cancelling, needs a reason, always audited.
    // Udhaar is taken off the khata and recipe stock is put back.
    // ============================================================
    public function revertPayment(Request $request, $id)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $v = Validator::make($request->all(), ['reason' => 'required|string|min:3|max:255', 'undo_received' => 'nullable|boolean']);
        if ($v->fails()) return $this->fail('Please give a reason for reverting the payment.', 422, $v->errors());
        $undoReceived = $request->boolean('undo_received');

        $order = Order::where('shop_id', $shop->id)->findOrFail($id);
        $before = $order->only(['status', 'total', 'paid_amount', 'payment_method', 'payment_reference', 'sale_id', 'paid_at', 'customer_name']);
        $before['lines'] = $order->payments()->get()->map(fn ($p) => ['method' => $p->method, 'amount' => (float) $p->amount])->values()->all();
        $undone = 0.0;

        try {
            DB::transaction(function () use ($order, $undoReceived, &$undone) {
                $locked = Order::where('id', $order->id)->lockForUpdate()->first();
                if ($locked->status !== 'paid') {
                    throw new \RuntimeException('Only paid bills can be reverted (this one is ' . $locked->status . ').');
                }
                $undone = $this->reverseCredit($locked, $undoReceived);
                if (\Illuminate\Support\Facades\Schema::hasTable('inventory_movements')) {
                    InventoryService::reverseReference($locked->shop_id, 'restaurant_order', $locked->id);
                }
                if (\Illuminate\Support\Facades\Schema::hasTable('restaurant_order_payments')) {
                    $locked->payments()->delete();
                }
                $locked->update([
                    'status' => 'open',
                    'paid_amount' => 0,
                    'change_amount' => 0,
                    'payment_method' => null,
                    'payment_reference' => null,
                    'sale_id' => null,
                    'paid_by' => null,
                    'paid_at' => null,
                ]);
            });
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage());
        }
        $this->audit($request, $shop, 'restaurant_order.payment_reverted', $order->fresh(), $before, ['reason' => $request->reason, 'udhaar_received_undone' => $undone, 'receipts' => $this->lastUndoneReceipts]);

        return $this->ok($order->fresh(['items', 'payments', 'user:id,name']), 'Payment reverted. The bill is open again.');
    }

    // ============================================================
    // CANCEL (void) - needs its own permission, always audited
    // ============================================================
    public function cancel(Request $request, $id)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $v = Validator::make($request->all(), ['reason' => 'required|string|min:3|max:255']);
        if ($v->fails()) return $this->fail('Please give a reason for cancelling.', 422, $v->errors());

        $order = Order::where('shop_id', $shop->id)->findOrFail($id);
        if ($order->status === 'cancelled') {
            return $this->fail('Order is already cancelled.');
        }

        $before = $order->only(['status', 'total', 'paid_amount', 'payment_method', 'sale_id']);
        try {
            DB::transaction(function () use ($order, $request) {
                $this->reverseCredit($order);
                if (\Illuminate\Support\Facades\Schema::hasTable('inventory_movements')) {
                    InventoryService::reverseReference($order->shop_id, 'restaurant_order', $order->id);
                }
                $order->update([
                    'status' => 'cancelled',
                    'cancelled_by' => $request->user()->id,
                    'cancelled_at' => now(),
                    'cancel_reason' => $request->reason,
                ]);
            });
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage());
        }
        $this->audit($request, $shop, 'restaurant_order.cancelled', $order, $before, ['reason' => $request->reason]);

        return $this->ok($order->fresh(['items']), 'Order cancelled');
    }

    // ============================================================
    // KITCHEN STATUS
    // ============================================================
    public function kitchenStatus(Request $request, $id)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $v = Validator::make($request->all(), ['kitchen_status' => 'required|in:pending,ready,served']);
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());

        $order = Order::where('shop_id', $shop->id)->findOrFail($id);
        DB::transaction(function () use ($order, $request) {
            $order->update([
                'kitchen_status' => $request->kitchen_status,
                'ready_at' => $request->kitchen_status === 'ready' ? now() : $order->ready_at,
            ]);
            if (in_array($request->kitchen_status, ['ready', 'served'], true)) {
                // Everything on the ticket is now finished
                $order->items()->update(['done_quantity' => DB::raw('quantity')]);
            }
        });

        return $this->ok($order->fresh(), 'Kitchen status updated');
    }

    // ============================================================
    // "FOOD READY" FEED for cashier / admin alerts (polled every few seconds)
    // ============================================================
    public function readyFeed(Request $request)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $since = $request->filled('since') ? \Carbon\Carbon::parse($request->since) : now()->subMinutes(2);
        $rows = Order::where('shop_id', $shop->id)
            ->where('kitchen_status', 'ready')
            ->whereIn('status', ['open', 'paid'])
            ->where('ready_at', '>', $since)
            ->orderBy('ready_at')
            ->get(['id', 'token_label', 'order_type', 'table_label', 'customer_name', 'status', 'ready_at', 'kitchen_round']);

        return $this->ok(['server_time' => now()->toIso8601String(), 'ready' => $rows]);
    }

    // ============================================================
    // PRINT COUNTER (so reprints show "DUPLICATE" and are audited)
    // ============================================================
    public function markPrinted(Request $request, $id)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $v = Validator::make($request->all(), ['type' => 'required|in:receipt,kot']);
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());

        $column = $request->type === 'kot' ? 'kot_print_count' : 'receipt_print_count';
        $order = Order::where('shop_id', $shop->id)->findOrFail($id);
        $order->increment($column);

        if ($order->fresh()->{$column} > 1) {
            $this->audit($request, $shop, "restaurant_order.reprint_{$request->type}", $order, null, ['count' => $order->fresh()->{$column}]);
        }

        return $this->ok(['count' => $order->fresh()->{$column}]);
    }

    // ============================================================
    // HELPERS
    // ============================================================
    protected function orderRules(array $settings): array
    {
        $types = RestaurantSettings::activeKeys($settings, 'order_types') ?: ['dine_in', 'takeaway', 'delivery'];

        return [
            'order_type' => 'required|in:' . implode(',', $types),
            'table_label' => 'nullable|string|max:50',
            'customer_name' => 'nullable|string|max:150',
            'customer_phone' => 'nullable|string|max:30',
            'customer_address' => 'nullable|string|max:255',
            'rider_id' => 'nullable|integer',
            'notes' => 'nullable|string|max:500',
            'discount_amount' => 'nullable|numeric|min:0',
            // typed in by the cashier on this order (empty = worked out from Settings)
            'service_charge_amount' => 'nullable|numeric|min:0|max:9999999',
            'delivery_fee' => 'nullable|numeric|min:0|max:9999999',
            'items' => 'required|array|min:1|max:200',
            'items.*.menu_item_id' => 'required|integer',
            'items.*.quantity' => 'required|numeric|min:0.001|max:9999',
            'items.*.amount' => 'nullable|numeric|min:1|max:9999999', // sell by amount (e.g. Rs 200 worth)
            'items.*.notes' => 'nullable|string|max:255',
        ];
    }

    protected function paymentRules(array $settings, bool $optional): array
    {
        $methods = RestaurantSettings::activeKeys($settings, 'payment_methods') ?: ['cash'];
        if (!empty($settings['allow_credit'])) {
            $methods[] = self::CREDIT; // udhaar / khata
        }

        return [
            'payment' => ($optional ? 'nullable' : 'required') . '|array',
            'payment.method' => 'exclude_without:payment|required_without:payment.parts|nullable|in:' . implode(',', array_unique($methods)),
            'payment.reference' => 'nullable|string|max:100',
            'payment.amount_received' => 'nullable|numeric|min:0',
            'payment.customer_id' => 'nullable|integer',
            'payment.customer_phone' => 'nullable|string|max:30', // udhaar: finds or saves the customer
            'payment.customer_name' => 'nullable|string|max:150',
            // Split / partial payment: several methods on one bill (udhaar = 'credit')
            'payment.parts' => 'nullable|array|max:6',
            'payment.parts.*.method' => 'required_with:payment.parts|in:' . implode(',', array_unique($methods)),
            'payment.parts.*.amount' => 'required_with:payment.parts|numeric|min:0.01',
            'payment.parts.*.reference' => 'nullable|string|max:100',
        ];
    }

    /**
     * Customer: a phone number finds the saved customer (last 10 digits match) or saves a new one.
     * Rider: only for delivery, from this shop's staff.
     */
    protected function customerAndRider(int $shopId, array $data): array
    {
        $out = [];
        $phone = trim((string) ($data['customer_phone'] ?? ''));
        $digits = preg_replace('/\D+/', '', $phone);
        if (strlen($digits) >= 7) {
            $tail = substr($digits, -10);
            $customer = Customer::where('shop_id', $shopId)
                ->whereRaw("RIGHT(REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', ''), '.', ''), ?) = ?", [strlen($tail), $tail])
                ->orderBy('id')->first();
            if (!$customer) {
                $name = trim((string) ($data['customer_name'] ?? '')) ?: 'Customer ' . $phone;
                $customer = Customer::create([
                    'shop_id' => $shopId,
                    'name' => $name,
                    'phone' => $phone,
                    'address' => $data['customer_address'] ?? null,
                    'is_active' => true,
                ]);
            }
            $out['customer_id'] = $customer->id;
        } else {
            $out['customer_id'] = null;
        }

        if ($this->hasRiderColumns()) {
            $out['rider_id'] = null;
            $out['rider_name'] = null;
            if (($data['order_type'] ?? '') === 'delivery' && !empty($data['rider_id'])) {
                $rider = DB::table('staff_members')->where('shop_id', $shopId)->where('id', (int) $data['rider_id'])->first(['id', 'name']);
                if (!$rider) throw new \RuntimeException('The selected rider was not found.');
                $out['rider_id'] = $rider->id;
                $out['rider_name'] = $rider->name;
            }
        }
        return $out;
    }

    protected function hasStationColumns(): bool
    {
        static $has = null;
        return $has ??= \Illuminate\Support\Facades\Schema::hasColumn('restaurant_order_items', 'station');
    }

    /** Kitchen station of a menu item: an item listed on a station first, then its category. null = main kitchen. */
    protected function stationFor(MenuItem $item, array $settings): ?string
    {
        $stations = array_filter($settings['kitchen_stations'] ?? [], fn ($s) => !empty($s['active']));
        foreach ($stations as $st) {
            if (in_array((int) $item->id, (array) ($st['item_ids'] ?? []), true)) return $st['key'];
        }
        foreach ($stations as $st) {
            if ($item->category_id && in_array((int) $item->category_id, (array) ($st['category_ids'] ?? []), true)) return $st['key'];
        }
        return null;
    }

    /** Give every station on the order its own token (once; add-ons keep the same token). */
    protected function assignStationTokens(Order $order, array $settings): void
    {
        if (!$this->hasStationColumns()) return;
        $used = $order->items()->whereNotNull('station')->distinct()->pluck('station')->all();
        $tokens = (array) ($order->station_tokens ?? []);
        $changed = false;
        foreach ($used as $key) {
            if (isset($tokens[$key])) continue;
            $st = collect($settings['kitchen_stations'] ?? [])->firstWhere('key', $key);
            if (!$st) continue;
            $n = TokenService::nextForStation($order->shop_id, $key, (string) ($order->business_date?->toDateString() ?? now()->toDateString()));
            $tokens[$key] = TokenService::stationLabel($n, $st, $settings);
            $changed = true;
        }
        if ($changed) $order->update(['station_tokens' => $tokens]);
    }

    protected function hasRiderColumns(): bool
    {
        static $has = null;
        return $has ??= \Illuminate\Support\Facades\Schema::hasColumn('restaurant_orders', 'rider_id');
    }

    /** Customer search for the POS and pay window: by name or phone (phone ignores spaces and dashes). */
    public function searchCustomers(Request $request)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();
        $term = trim((string) $request->input('q', ''));
        if (mb_strlen($term) < 2) return $this->ok([]);
        $digits = preg_replace('/\D+/', '', $term);
        $list = Customer::where('shop_id', $shop->id)
            ->where(function ($w) use ($term, $digits) {
                $w->where('name', 'like', '%' . $term . '%');
                if (strlen($digits) >= 3) {
                    $w->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', ''), '.', '') LIKE ?", ['%' . $digits . '%']);
                }
            })
            ->orderBy('name')->limit(8)
            ->get(['id', 'name', 'phone', 'address', 'balance']);
        return $this->ok($list);
    }

    /** Staff whose type is Rider (for the delivery rider list). */
    public function riders(Request $request)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();
        if (!\Illuminate\Support\Facades\Schema::hasTable('staff_members')) return $this->ok([]);

        $riders = DB::table('staff_members as m')
            ->join('staff_types as t', 't.id', '=', 'm.staff_type_id')
            ->where('m.shop_id', $shop->id)->where('m.is_active', true)
            ->where(fn ($w) => $w->where('t.slug', 'like', '%rider%')->orWhere('t.name', 'like', '%rider%'))
            ->orderBy('m.name')->get(['m.id', 'm.name', 'm.phone']);
        return $this->ok($riders);
    }

    // ============================================================
    // DELETE (hidden, not erased) and RESTORE. Only unpaid orders:
    // a paid bill must be reverted first, so cash and khata stay correct.
    // ============================================================
    public function destroy(Request $request, $id)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $v = Validator::make($request->all(), ['reason' => 'required|string|min:3|max:255']);
        if ($v->fails()) return $this->fail('Please give a reason for deleting.', 422, $v->errors());

        $order = Order::where('shop_id', $shop->id)->findOrFail($id);
        if ($order->status === 'paid') {
            return $this->fail("Token #{$order->token_label} is paid. Revert the payment first, then delete it.");
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('restaurant_orders', 'deleted_by')) {
            $order->forceFill(['deleted_by' => $request->user()->id, 'delete_reason' => $request->reason])->save();
        }
        $order->delete();
        $this->audit($request, $shop, 'restaurant_order.deleted', $order, $order->only(['status', 'total']), ['reason' => $request->reason]);

        return $this->ok(null, "Token #{$order->token_label} deleted");
    }

    public function restore(Request $request, $id)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $order = Order::onlyTrashed()->where('shop_id', $shop->id)->findOrFail($id);
        $order->restore();
        if (\Illuminate\Support\Facades\Schema::hasColumn('restaurant_orders', 'deleted_by')) {
            $order->forceFill(['deleted_by' => null, 'delete_reason' => null])->save();
        }
        $this->audit($request, $shop, 'restaurant_order.restored', $order, null, []);

        return $this->ok($order->fresh(['items', 'payments', 'user:id,name']), "Token #{$order->token_label} restored");
    }

    protected function hasAmountColumn(): bool
    {
        static $has = null;
        return $has ??= \Illuminate\Support\Facades\Schema::hasColumn('restaurant_order_items', 'amount_entered');
    }

    /** Re-price every line from the menu (server is the source of truth) and recompute totals. */
    /** Service charge / delivery fee typed on this order (null = use Settings). */
    protected function chargeOverrides(array $data): array
    {
        return [
            'service' => isset($data['service_charge_amount']) && $data['service_charge_amount'] !== null && $data['service_charge_amount'] !== '' ? round((float) $data['service_charge_amount'], 2) : null,
            'delivery' => isset($data['delivery_fee']) && $data['delivery_fee'] !== null && $data['delivery_fee'] !== '' ? round((float) $data['delivery_fee'], 2) : null,
        ];
    }

    protected function writeItemsAndTotals(Order $order, Shop $shop, array $settings, array $lines, float $discount, array $overrides = []): void
    {
        $ids = array_unique(array_map(fn ($l) => (int) $l['menu_item_id'], $lines));
        $menu = MenuItem::where('shop_id', $shop->id)->whereIn('id', $ids)->get()->keyBy('id');

        $subtotal = 0.0;
        $costTotal = 0.0;

        foreach ($lines as $line) {
            $item = $menu->get((int) $line['menu_item_id']);
            if (!$item) {
                throw new \RuntimeException('A menu item in this order no longer exists. Refresh the menu.');
            }
            if (!$item->is_available) {
                throw new \RuntimeException("{$item->name} is sold out.");
            }
            $price = (float) $item->price;
            $cost = (float) ($item->cost_price ?? 0);
            $amount = isset($line['amount']) && $line['amount'] !== null && $line['amount'] !== '' ? round((float) $line['amount'], 2) : null;

            if ($amount !== null && $price > 0) {
                // Sold by amount: the bill shows exactly the typed amount; quantity = amount / price
                $qty = max(0.001, round($amount / $price, 3));
                $lineTotal = $amount;
            } else {
                $amount = null;
                $qty = (float) $line['quantity'];
                if (!$item->allow_decimal_qty && floor($qty) != $qty) {
                    throw new \RuntimeException("{$item->name} must be ordered in whole numbers.");
                }
                $lineTotal = round($price * $qty, 2);
            }

            $row = [
                'menu_item_id' => $item->id,
                'name' => $item->name,
                'name_ur' => $item->name_ur,
                'unit' => $item->unit,
                'unit_price' => $price,
                'unit_cost' => $cost,
                'quantity' => $qty,
                'line_total' => $lineTotal,
                'notes' => $line['notes'] ?? null,
            ];
            if ($this->hasAmountColumn()) {
                $row['amount_entered'] = $amount; // only after the 2026_12_08 migration has run
            }
            if ($this->hasStationColumns()) {
                $row['station'] = $this->stationFor($item, $settings);
            }
            $order->items()->create($row);

            $subtotal += $lineTotal;
            $costTotal += round($cost * $qty, 2);
        }

        $maxDiscount = round($subtotal * ((float) $settings['max_discount_percent']) / 100, 2);
        if ($discount > $maxDiscount) {
            throw new \RuntimeException('Discount is more than the allowed limit (' . $settings['max_discount_percent'] . '%).');
        }

        $afterDiscount = $subtotal - $discount;
        $servicePercent = $order->order_type === 'dine_in' ? (float) $settings['service_charge_percent'] : 0.0;
        $service = round($afterDiscount * $servicePercent / 100, 2);
        if ($order->order_type === 'dine_in' && ($overrides['service'] ?? null) !== null) {
            $service = $overrides['service'];
            $servicePercent = 0.0; // typed amount: the bill shows "Service charge" without a %
        }
        $taxPercent = (float) $settings['tax_percent'];
        $tax = round(($afterDiscount + $service) * $taxPercent / 100, 2);
        $deliveryFee = $order->order_type === 'delivery' ? (float) $settings['delivery_fee'] : 0.0;
        if ($order->order_type === 'delivery' && ($overrides['delivery'] ?? null) !== null) {
            $deliveryFee = $overrides['delivery'];
        }

        $order->update([
            'subtotal' => round($subtotal, 2),
            'discount_amount' => round($discount, 2),
            'service_charge_percent' => $servicePercent,
            'service_charge_amount' => $service,
            'tax_percent' => $taxPercent,
            'tax_amount' => $tax,
            'delivery_fee' => $deliveryFee,
            'total' => round($afterDiscount + $service + $tax + $deliveryFee, 2),
            'cost_total' => round($costTotal, 2),
        ]);
    }

    /**
     * Take payment for a bill: one method, or several (split), and/or part on udhaar (partial).
     *   payment.method + amount_received        -> single method (as before)
     *   payment.parts = [{method, amount, reference}] -> split; method 'credit' = udhaar on the khata
     * The parts must add up to the bill total. Cash may be handed over in excess (change).
     */
    protected function applyPayment(Order $order, array $settings, array $payment, int $userId): void
    {
        $total = round((float) $order->total, 2);
        $cashReceived = isset($payment['amount_received']) && $payment['amount_received'] !== null ? (float) $payment['amount_received'] : null;

        if (!empty($payment['parts'])) {
            $parts = array_values(array_filter($payment['parts'], fn ($p) => (float) ($p['amount'] ?? 0) > 0));
        } else {
            $parts = [['method' => $payment['method'], 'amount' => $total, 'reference' => $payment['reference'] ?? null]];
        }
        if (!$parts) {
            throw new \RuntimeException('Add at least one payment.');
        }

        // merge same method twice into one line
        $merged = [];
        foreach ($parts as $p) {
            $m = $p['method'];
            if (!isset($merged[$m])) $merged[$m] = ['method' => $m, 'amount' => 0.0, 'reference' => null];
            $merged[$m]['amount'] = round($merged[$m]['amount'] + (float) $p['amount'], 2);
            $ref = trim((string) ($p['reference'] ?? ''));
            if ($ref !== '') $merged[$m]['reference'] = $ref;
        }
        $parts = array_values($merged);

        $sum = round(array_sum(array_column($parts, 'amount')), 2);
        // The till shows an estimate; absorb a tiny rounding difference (max Rs 1) in the largest part
        if (abs($sum - $total) > 0.01 && abs($sum - $total) <= 1.0) {
            usort($parts, fn ($a, $b) => $b['amount'] <=> $a['amount']);
            $parts[0]['amount'] = round($parts[0]['amount'] + ($total - $sum), 2);
            $sum = $total;
        }
        if (abs($sum - $total) > 0.01) {
            $left = round($total - $sum, 2);
            throw new \RuntimeException($left > 0
                ? 'Payments are ' . number_format($left, 2) . ' short of the bill total. Add another payment or put the rest on udhaar.'
                : 'Payments are ' . number_format(-$left, 2) . ' more than the bill total.');
        }

        foreach ($parts as $p) {
            if ($p['method'] === self::CREDIT) continue;
            $method = collect($settings['payment_methods'])->firstWhere('key', $p['method']);
            if ($method && !empty($method['requires_reference']) && empty($p['reference'])) {
                throw new \RuntimeException('Please enter the transaction reference for ' . $method['label'] . '.');
            }
        }

        // Cash handed over (for change): only the cash part can give change
        $cashPart = (float) (collect($parts)->firstWhere('method', 'cash')['amount'] ?? 0);
        $change = 0.0;
        if ($cashPart > 0 && $cashReceived !== null) {
            // up to Rs 1 short = the till's estimate vs the final total (rounding): take it as exact
            if ($cashReceived + 0.001 < $cashPart && $cashPart - $cashReceived <= 1.0) {
                $cashReceived = $cashPart;
            }
            if ($cashReceived + 0.001 < $cashPart) {
                throw new \RuntimeException('Cash received is less than the cash part of the bill.');
            }
            $change = round($cashReceived - $cashPart, 2);
        }

        // Udhaar part goes on the customer's khata
        $creditPart = (float) (collect($parts)->firstWhere('method', self::CREDIT)['amount'] ?? 0);
        $sale = null;
        if ($creditPart > 0) {
            // customer picked or typed in the pay window: link it (a new phone number is saved as a customer)
            $customerId = (int) ($payment['customer_id'] ?? 0);
            if ($customerId && !Customer::where('shop_id', $order->shop_id)->whereKey($customerId)->exists()) {
                $customerId = 0;
            }
            if (!$customerId && !empty($payment['customer_phone'])) {
                $linked = $this->customerAndRider($order->shop_id, [
                    'customer_phone' => $payment['customer_phone'],
                    'customer_name' => $payment['customer_name'] ?? $order->customer_name,
                    'customer_address' => $order->customer_address,
                ]);
                $customerId = (int) ($linked['customer_id'] ?? 0);
            }
            if ($customerId) {
                $c = Customer::find($customerId);
                $order->update([
                    'customer_id' => $customerId,
                    'customer_phone' => ($payment['customer_phone'] ?? null) ?: ($order->customer_phone ?: $c?->phone),
                    'customer_name' => ($payment['customer_name'] ?? null) ?: ($order->customer_name ?: $c?->name),
                ]);
            }
            $sale = $this->applyCredit($order, $customerId, $userId, $creditPart);
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('restaurant_order_payments')) {
            $order->payments()->delete();
            foreach ($parts as $p) {
                $order->payments()->create([
                    'shop_id' => $order->shop_id,
                    'method' => $p['method'],
                    'amount' => $p['amount'],
                    'received' => $p['method'] === 'cash' ? round($p['amount'] + $change, 2) : null,
                    'reference' => $p['method'] === self::CREDIT ? ($sale->invoice_number ?? null) : $p['reference'],
                ]);
            }
        }

        $single = count($parts) === 1 ? $parts[0] : null;
        $order->update([
            'status' => 'paid',
            'paid_amount' => round($total - $creditPart, 2), // received now; the udhaar part is owed
            'change_amount' => $change,
            'payment_method' => $single ? $single['method'] : 'split',
            'payment_reference' => $single
                ? ($single['method'] === self::CREDIT ? ($sale->invoice_number ?? null) : $single['reference'])
                : null,
            'paid_by' => $userId,
            'paid_at' => now(),
        ]);

        $this->consumeStock($order, $settings);
    }

    /** Deduct recipe ingredients for every line of a paid bill (Inventory module). */
    protected function consumeStock(Order $order, array $settings): void
    {
        if (empty($settings['deduct_stock_on_sale']) || !\Illuminate\Support\Facades\Schema::hasTable('inventory_recipe_lines')) {
            return;
        }
        foreach ($order->items()->get() as $line) {
            if (!$line->menu_item_id) continue;
            InventoryService::consumeRecipe(
                $order->shop_id, 'restaurant_menu_item', (int) $line->menu_item_id, (float) $line->quantity,
                'restaurant_order', $order->id, now()->toDateString()
            );
        }
    }

    /**
     * Udhaar: put the WHOLE bill on a customer's khata.
     * Mirrors exactly what SaleController does for a credit sale (a `sales` row with
     * balance = total, and customer.balance += total), but with NO sale items and NO
     * stock change. The existing Customer Receipts screen then shows it as unpaid and
     * takes full / partial payments the normal way.
     */
    /**
     * Put (part of) a bill on the customer's khata: a sales row for the udhaar amount,
     * which Customer Receipts collects later (due = total - paid). Returns the sale.
     */
    protected function applyCredit(Order $order, int $customerId, int $userId, ?float $amount = null): Sale
    {
        $customerId = $customerId ?: (int) $order->customer_id; // the customer found/saved from the phone number
        $customer = $customerId
            ? Customer::where('shop_id', $order->shop_id)->where('id', $customerId)->lockForUpdate()->first()
            : null;
        if (!$customer) {
            throw new \RuntimeException('Enter the customer phone (or select a customer) to put this bill on udhaar.');
        }

        $credit = round($amount ?? (float) $order->total, 2);
        $whole = abs($credit - (float) $order->total) < 0.01;

        $sale = Sale::create([
            'shop_id' => $order->shop_id,
            'customer_id' => $customer->id,
            'user_id' => $userId,
            'sale_date' => now()->toDateString(),
            'subtotal' => $whole ? $order->subtotal : $credit,
            'discount_type' => 'fixed',
            'discount_value' => $whole ? $order->discount_amount : 0,
            'total' => $credit,
            'paid' => 0,
            'balance' => $credit,
            'payment_method' => self::CREDIT,
            'notes' => "Restaurant token #{$order->token_label} ({$order->order_no})" . ($whole ? '' : ' - udhaar part of ' . number_format((float) $order->total, 2)),
            'status' => 'completed',
            'created_by' => $userId,
            'updated_by' => $userId,
        ]);

        $customer->balance = (float) ($customer->balance ?? 0) + $credit;
        $customer->save();

        $order->update([
            'customer_id' => $customer->id,
            'customer_name' => $order->customer_name ?: $customer->name,
            'customer_phone' => $order->customer_phone ?: $customer->phone,
            'sale_id' => $sale->id,
        ]);

        return $sale;
    }

    /**
     * Take an udhaar bill off the khata. If money was already received against it (Orders > Receive
     * udhaar), $undoReceived first cancels those receipts too; otherwise the revert is refused.
     * Returns the amount of received udhaar that was cancelled.
     */
    protected function reverseCredit(Order $order, bool $undoReceived = false): float
    {
        if (!$order->sale_id) {
            return 0.0;
        }
        $sale = Sale::where('shop_id', $order->shop_id)->lockForUpdate()->find($order->sale_id);
        if (!$sale) {
            return 0.0;
        }
        [$received, $receipts] = $this->khataReceipts($sale);
        $undone = 0.0;
        if ($received > 0.009) {
            if (!$undoReceived) {
                $when = $receipts->first()?->created_at?->format('d M Y');
                throw new \RuntimeException('Rs ' . number_format($received) . ' of this udhaar was already received' . ($when ? ' on ' . $when : '')
                    . '. Tick "Also cancel the udhaar already received" to revert it.');
            }
            $undone = $this->undoKhataReceipts($sale, $received, $receipts);
        }

        if ($sale->customer_id) {
            $customer = Customer::where('shop_id', $order->shop_id)->lockForUpdate()->find($sale->customer_id);
            if ($customer) {
                $due = max(0, (float) $sale->total - (float) $sale->paid);
                $customer->balance = (float) ($customer->balance ?? 0) - $due;
                $customer->save();
            }
        }
        $sale->delete(); // soft delete, same as deleting a sale today
        return $undone;
    }

    /** Money received against an udhaar entry: [amount, receipt rows]. Only this shop's receipts made after the entry. */
    protected function khataReceipts(Sale $sale): array
    {
        $receipts = Payment::where('shop_id', $sale->shop_id)
            ->where('payable_id', $sale->id)
            ->where(fn ($w) => $w->where('payable_type', Sale::class)->orWhere('payable_type', 'sale')->orWhere('payable_type', 'like', '%Sale'))
            ->when($sale->created_at, fn ($w) => $w->where('created_at', '>=', $sale->created_at->copy()->subMinute()))
            ->orderBy('created_at')
            ->get();
        return [round(max((float) $sale->paid, (float) $receipts->sum('amount')), 2), $receipts];
    }

    /** Cancel the receipts of an udhaar entry: the amount goes back on the khata (same as Customer Receipts > Revert). */
    /** Receipts cancelled by the last undo (for the payment history): amount, method, who took it, when. */
    protected array $lastUndoneReceipts = [];

    protected function undoKhataReceipts(Sale $sale, float $received, $receipts): float
    {
        $this->lastUndoneReceipts = $receipts->map(fn ($r) => [
            'amount' => (float) $r->amount, 'method' => $r->payment_method, 'user_id' => $r->user_id,
            'at' => optional($r->created_at)->toDateTimeString(),
        ])->values()->all();
        foreach ($receipts as $r) {
            $r->delete();
        }
        $sale->paid = 0;
        $sale->save();
        if ($sale->customer_id) {
            $customer = Customer::where('shop_id', $sale->shop_id)->lockForUpdate()->find($sale->customer_id);
            if ($customer) {
                $customer->balance = (float) ($customer->balance ?? 0) + $received;
                $customer->save();
            }
        }
        return $received;
    }

    /**
     * Orders > Udhaar: receive money against one or several udhaar bills of the same customer.
     * Any amount up to what is due: full or part. Oldest bills are settled first. Recorded the same way
     * as Customer Receipts (payments row per bill, sale.paid up, customer khata down).
     */
    public function receiveKhata(Request $request)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();
        $v = Validator::make($request->all(), [
            'order_ids' => 'required|array|min:1|max:50',
            'order_ids.*' => 'integer',
            'amount' => 'required|numeric|min:1',
            'method' => 'required|string|max:30',
            'reference' => 'nullable|string|max:100',
        ]);
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());
        $data = $v->validated();
        $userId = $request->user()->id;

        try {
            $result = DB::transaction(function () use ($shop, $data, $userId) {
                $orders = Order::where('shop_id', $shop->id)->whereIn('id', array_unique($data['order_ids']))->whereNotNull('sale_id')->get();
                $sales = Sale::where('shop_id', $shop->id)->whereIn('id', $orders->pluck('sale_id'))->orderBy('created_at')->orderBy('id')->lockForUpdate()->get();
                if ($sales->isEmpty()) {
                    throw new \RuntimeException('The selected bills are not on udhaar.');
                }
                if ($sales->pluck('customer_id')->unique()->count() > 1) {
                    throw new \RuntimeException('Select udhaar bills of one customer at a time.');
                }
                $due = round((float) $sales->sum(fn ($s) => max(0, (float) $s->total - (float) $s->paid)), 2);
                $amount = round((float) $data['amount'], 2);
                if ($due <= 0.009) {
                    throw new \RuntimeException('Nothing is due on the selected bills.');
                }
                if ($amount > $due + 0.009) {
                    throw new \RuntimeException('Amount is more than what is due (' . number_format($due) . ').');
                }

                $left = $amount;
                $lines = [];
                foreach ($sales as $sale) {
                    if ($left <= 0.009) break;
                    $open = round(max(0, (float) $sale->total - (float) $sale->paid), 2);
                    if ($open <= 0.009) continue;
                    $take = min($open, $left);
                    Payment::create([
                        'shop_id' => $shop->id,
                        'user_id' => $userId,
                        'customer_id' => $sale->customer_id,
                        'payable_type' => Sale::class,
                        'payable_id' => $sale->id,
                        'amount' => $take,
                        'payment_method' => $data['method'],
                        'payment_type' => 'customer_receipt',
                        'payment_date' => now()->format('Y-m-d H:i:s'),
                        'reference_number' => ($data['reference'] ?? null) ?: 'PAY-' . time() . '-' . $sale->id,
                        'notes' => 'Restaurant udhaar received',
                        'status' => 'completed',
                    ]);
                    $sale->paid = round((float) $sale->paid + $take, 2);
                    $sale->save();
                    $lines[] = ['sale_id' => $sale->id, 'amount' => $take, 'still_due' => round($open - $take, 2)];
                    $left = round($left - $take, 2);
                }

                $customerId = $sales->first()->customer_id;
                if ($customerId) {
                    $customer = Customer::where('shop_id', $shop->id)->lockForUpdate()->find($customerId);
                    if ($customer) {
                        $customer->balance = max(0, (float) ($customer->balance ?? 0) - $amount);
                        $customer->save();
                    }
                }
                return ['received' => $amount, 'still_due' => round($due - $amount, 2), 'bills' => $lines];
            });
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage());
        }
        return $this->ok($result, 'Received Rs ' . number_format($result['received']) . ($result['still_due'] > 0 ? ' · Rs ' . number_format($result['still_due']) . ' still due' : ' · fully settled'));
    }

    /** Orders > Udhaar: cancel the money received against a bill's udhaar (the bill stays on the khata). */
    public function undoReceived(Request $request, $id)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();
        $v = Validator::make($request->all(), ['reason' => 'required|string|min:3|max:255']);
        if ($v->fails()) return $this->fail('Please give a reason.', 422, $v->errors());

        $order = Order::where('shop_id', $shop->id)->findOrFail($id);
        try {
            $undone = DB::transaction(function () use ($order) {
                $sale = $order->sale_id ? Sale::where('shop_id', $order->shop_id)->lockForUpdate()->find($order->sale_id) : null;
                if (!$sale) {
                    throw new \RuntimeException('This bill is not on udhaar.');
                }
                [$received, $receipts] = $this->khataReceipts($sale);
                if ($received <= 0.009) {
                    throw new \RuntimeException('Nothing has been received on this udhaar yet.');
                }
                return $this->undoKhataReceipts($sale, $received, $receipts);
            });
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage());
        }
        $this->audit($request, $shop, 'restaurant_order.udhaar_received_undone', $order, null, ['reason' => $request->reason, 'amount' => $undone, 'receipts' => $this->lastUndoneReceipts, 'customer' => $order->customer_name]);
        return $this->ok(['amount' => $undone], 'Rs ' . number_format($undone) . ' received is cancelled; it is back on the khata.');
    }

    /** Payment history: who received the payment and how it was split. */
    protected function auditPaid(Request $request, Shop $shop, Order $order): void
    {
        $order->loadMissing('payments');
        $this->audit($request, $shop, 'restaurant_order.paid', $order, null, [
            'lines' => $order->payments->map(fn ($p) => ['method' => $p->method, 'amount' => (float) $p->amount])->values()->all(),
            'payment_method' => $order->payment_method,
            'paid_amount' => (float) $order->paid_amount,
            'change' => (float) $order->change_amount,
            'customer' => $order->customer_name,
        ]);
    }

    protected function audit(Request $request, Shop $shop, string $action, Order $order, ?array $before, array $extra = []): void
    {
        try {
            AuditLog::create([
                'shop_id' => $shop->id,
                'user_id' => $request->user()->id,
                'action' => $action,
                'entity_type' => 'RestaurantOrder',
                'entity_id' => $order->id,
                'old_values' => $before,
                'new_values' => array_merge($order->only(['status', 'total', 'token_label']), $extra),
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            ]);
        } catch (\Throwable $e) {
            // Never block the cashier because of an audit write; just log it.
            Log::warning('Restaurant audit log failed: ' . $e->getMessage());
        }
    }
}
