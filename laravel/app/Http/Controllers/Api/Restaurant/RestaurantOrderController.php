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

        $q = Order::where('shop_id', $shop->id)->with(['items', 'user:id,name']);
        if ($request->boolean('deleted')) {
            // Deleted orders (hidden from everything else), newest deletions first
            $q = Order::onlyTrashed()->where('shop_id', $shop->id)->with(['items', 'user:id,name']);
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
            ->with(['items', 'user:id,name', 'paidByUser:id,name'])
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

                $this->writeItemsAndTotals($order, $shop, $settings, $data['items'], (float) ($data['discount_amount'] ?? 0));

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

        return $this->ok($order->fresh(['items', 'user:id,name', 'paidByUser:id,name']), 'Order saved - token ' . $order->token_label, 201);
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
                $this->writeItemsAndTotals($locked, $shop, $settings, $data['items'], (float) ($data['discount_amount'] ?? 0));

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

        return $this->ok($order->fresh(['items', 'user:id,name']), 'Order updated');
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

        return $this->ok($order->fresh(['items', 'user:id,name', 'paidByUser:id,name']), 'Payment received');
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

        $v = Validator::make($request->all(), ['reason' => 'required|string|min:3|max:255']);
        if ($v->fails()) return $this->fail('Please give a reason for reverting the payment.', 422, $v->errors());

        $order = Order::where('shop_id', $shop->id)->findOrFail($id);
        $before = $order->only(['status', 'total', 'paid_amount', 'payment_method', 'payment_reference', 'sale_id', 'paid_at']);

        try {
            DB::transaction(function () use ($order) {
                $locked = Order::where('id', $order->id)->lockForUpdate()->first();
                if ($locked->status !== 'paid') {
                    throw new \RuntimeException('Only paid bills can be reverted (this one is ' . $locked->status . ').');
                }
                $this->reverseCredit($locked);
                if (\Illuminate\Support\Facades\Schema::hasTable('inventory_movements')) {
                    InventoryService::reverseReference($locked->shop_id, 'restaurant_order', $locked->id);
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
        $this->audit($request, $shop, 'restaurant_order.payment_reverted', $order->fresh(), $before, ['reason' => $request->reason]);

        return $this->ok($order->fresh(['items', 'user:id,name']), 'Payment reverted. The bill is open again.');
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
            'payment.method' => 'required_with:payment|in:' . implode(',', array_unique($methods)),
            'payment.reference' => 'nullable|string|max:100',
            'payment.amount_received' => 'nullable|numeric|min:0',
            'payment.customer_id' => 'nullable|integer',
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

    protected function hasRiderColumns(): bool
    {
        static $has = null;
        return $has ??= \Illuminate\Support\Facades\Schema::hasColumn('restaurant_orders', 'rider_id');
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

        return $this->ok($order->fresh(['items', 'user:id,name']), "Token #{$order->token_label} restored");
    }

    protected function hasAmountColumn(): bool
    {
        static $has = null;
        return $has ??= \Illuminate\Support\Facades\Schema::hasColumn('restaurant_order_items', 'amount_entered');
    }

    /** Re-price every line from the menu (server is the source of truth) and recompute totals. */
    protected function writeItemsAndTotals(Order $order, Shop $shop, array $settings, array $lines, float $discount): void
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
        $taxPercent = (float) $settings['tax_percent'];
        $tax = round(($afterDiscount + $service) * $taxPercent / 100, 2);
        $deliveryFee = $order->order_type === 'delivery' ? (float) $settings['delivery_fee'] : 0.0;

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

    protected function applyPayment(Order $order, array $settings, array $payment, int $userId): void
    {
        if (($payment['method'] ?? null) === self::CREDIT) {
            $this->applyCredit($order, (int) ($payment['customer_id'] ?? 0), $userId);
            $this->consumeStock($order, $settings);
            return;
        }

        $method = collect($settings['payment_methods'])->firstWhere('key', $payment['method']);
        $reference = trim((string) ($payment['reference'] ?? ''));
        if ($method && !empty($method['requires_reference']) && $reference === '') {
            throw new \RuntimeException('Please enter the transaction reference for ' . $method['label'] . '.');
        }

        $total = (float) $order->total;
        $received = isset($payment['amount_received']) && $payment['amount_received'] !== null
            ? (float) $payment['amount_received']
            : $total;

        if ($received + 0.001 < $total) {
            throw new \RuntimeException('Amount received is less than the bill total.');
        }

        $order->update([
            'status' => 'paid',
            'paid_amount' => $total,
            'change_amount' => round($received - $total, 2),
            'payment_method' => $payment['method'],
            'payment_reference' => $reference !== '' ? $reference : null,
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
    protected function applyCredit(Order $order, int $customerId, int $userId): void
    {
        $customerId = $customerId ?: (int) $order->customer_id; // the customer found/saved from the phone number
        $customer = $customerId
            ? Customer::where('shop_id', $order->shop_id)->where('id', $customerId)->lockForUpdate()->first()
            : null;
        if (!$customer) {
            throw new \RuntimeException('Select a customer to put this bill on udhaar (khata).');
        }

        $total = (float) $order->total;

        $sale = Sale::create([
            'shop_id' => $order->shop_id,
            'customer_id' => $customer->id,
            'user_id' => $userId,
            'sale_date' => now()->toDateString(),
            'subtotal' => $order->subtotal,
            'discount_type' => 'fixed',
            'discount_value' => $order->discount_amount,
            'total' => $total,
            'paid' => 0,
            'balance' => $total,
            'payment_method' => self::CREDIT,
            'notes' => "Restaurant token #{$order->token_label} ({$order->order_no})",
            'status' => 'completed',
            'created_by' => $userId,
            'updated_by' => $userId,
        ]);

        $customer->balance = (float) ($customer->balance ?? 0) + $total;
        $customer->save();

        $order->update([
            'status' => 'paid', // bill is closed; the money is owed on the khata
            'paid_amount' => 0,
            'change_amount' => 0,
            'payment_method' => self::CREDIT,
            'payment_reference' => $sale->invoice_number,
            'customer_id' => $customer->id,
            'customer_name' => $order->customer_name ?: $customer->name,
            'customer_phone' => $order->customer_phone ?: $customer->phone,
            'sale_id' => $sale->id,
            'paid_by' => $userId,
            'paid_at' => now(),
        ]);
    }

    /** Undo an udhaar bill when it is cancelled. Refused once any khata payment was received. */
    protected function reverseCredit(Order $order): void
    {
        if (!$order->sale_id) {
            return;
        }
        $sale = Sale::where('shop_id', $order->shop_id)->lockForUpdate()->find($order->sale_id);
        if (!$sale) {
            return;
        }
        $hasPayments = (float) $sale->paid > 0
            || Payment::where('payable_type', Sale::class)->where('payable_id', $sale->id)->exists();
        if ($hasPayments) {
            throw new \RuntimeException('The customer already paid part of this udhaar bill in Customer Receipts. Reverse that payment first.');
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
