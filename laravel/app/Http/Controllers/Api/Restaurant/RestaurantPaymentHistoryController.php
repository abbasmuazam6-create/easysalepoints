<?php

namespace App\Http\Controllers\Api\Restaurant;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Payment history: every bill paid, every payment reverted, every udhaar collected or undone,
 * with who did it and when. Built from what is already stored:
 *  - audit_logs: restaurant_order.paid / payment_reverted / udhaar_received_undone
 *  - restaurant_orders paid before payments were logged (paid_by + paid_at)
 *  - payments: udhaar received against the restaurant's khata entries (Orders > Receive udhaar)
 * Read only; nothing is changed here.
 */
class RestaurantPaymentHistoryController extends RestaurantBaseController
{
    public function index(Request $request)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $from = Carbon::parse($request->input('from', now()->toDateString()))->startOfDay();
        $to = Carbon::parse($request->input('to', $from->toDateString()))->endOfDay();
        $type = (string) $request->input('type', '');
        $userId = (int) $request->input('user_id', 0);
        $search = trim((string) $request->input('search', ''));

        $users = DB::table('users')->pluck('name', 'id');
        $events = collect();

        // 1. Logged events
        $logged = DB::table('audit_logs')
            ->where('shop_id', $shop->id)
            ->where('entity_type', 'RestaurantOrder')
            ->whereIn('action', ['restaurant_order.paid', 'restaurant_order.payment_reverted', 'restaurant_order.udhaar_received_undone'])
            ->whereBetween('created_at', [$from, $to])
            ->get(['id', 'user_id', 'action', 'entity_id', 'old_values', 'new_values', 'created_at']);
        $orderInfo = DB::table('restaurant_orders')
            ->whereIn('id', $logged->pluck('entity_id')->filter()->unique()->values())
            ->get(['id', 'token_label', 'order_no', 'customer_name', 'table_label'])->keyBy('id');

        foreach ($logged as $a) {
            $new = json_decode((string) $a->new_values, true) ?: [];
            $old = json_decode((string) $a->old_values, true) ?: [];
            $o = $orderInfo[$a->entity_id] ?? null;
            $base = [
                'at' => (string) $a->created_at,
                'order_id' => $a->entity_id,
                'token' => $new['token_label'] ?? $o->token_label ?? null,
                'order_no' => $o->order_no ?? null,
                'by_id' => $a->user_id,
                'by' => $users[$a->user_id] ?? '—',
            ];
            if ($a->action === 'restaurant_order.paid') {
                $lines = $new['lines'] ?? [];
                $events->push($base + [
                    'type' => 'paid',
                    'amount' => (float) ($new['total'] ?? array_sum(array_column($lines, 'amount'))),
                    'received' => (float) ($new['paid_amount'] ?? 0),
                    'udhaar' => (float) collect($lines)->where('method', 'credit')->sum('amount'),
                    'lines' => $lines,
                    'customer' => $new['customer'] ?? $o->customer_name ?? null,
                    'note' => !empty($new['change']) ? 'Change ' . number_format((float) $new['change']) : null,
                ]);
            } elseif ($a->action === 'restaurant_order.payment_reverted') {
                $lines = $old['lines'] ?? [];
                $undone = (float) ($new['udhaar_received_undone'] ?? 0);
                $events->push($base + [
                    'type' => 'reverted',
                    'amount' => (float) ($old['total'] ?? $new['total'] ?? 0),
                    'received' => (float) ($old['paid_amount'] ?? 0),
                    'udhaar' => (float) collect($lines)->where('method', 'credit')->sum('amount'),
                    'lines' => $lines ?: (!empty($old['payment_method']) ? [['method' => $old['payment_method'], 'amount' => (float) ($old['total'] ?? 0)]] : []),
                    'customer' => $old['customer_name'] ?? $o->customer_name ?? null,
                    'note' => trim(($new['reason'] ?? '') . ($undone > 0 ? ' · also cancelled Rs ' . number_format($undone) . ' udhaar received' : ''), ' ·'),
                ]);
            } else {
                $receipts = $new['receipts'] ?? [];
                $takenBy = collect($receipts)->pluck('user_id')->filter()->unique()->map(fn ($id) => $users[$id] ?? null)->filter()->implode(', ');
                $events->push($base + [
                    'type' => 'udhaar_undone',
                    'amount' => (float) ($new['amount'] ?? 0),
                    'received' => 0.0,
                    'udhaar' => 0.0,
                    'lines' => collect($receipts)->map(fn ($r) => ['method' => $r['method'] ?? 'cash', 'amount' => (float) ($r['amount'] ?? 0)])->all(),
                    'customer' => $new['customer'] ?? $o->customer_name ?? null,
                    'note' => trim(($new['reason'] ?? '') . ($takenBy ? ' · received earlier by ' . $takenBy : ''), ' ·'),
                ]);
            }
        }

        // 2. Bills paid before payments were logged: from the order itself (last payment only)
        $loggedPaid = DB::table('audit_logs')->where('shop_id', $shop->id)->where('entity_type', 'RestaurantOrder')
            ->where('action', 'restaurant_order.paid')->pluck('entity_id')->unique()->flip();
        $old = DB::table('restaurant_orders')
            ->where('shop_id', $shop->id)->whereNull('deleted_at')
            ->where('status', 'paid')->whereBetween('paid_at', [$from, $to])
            ->get(['id', 'token_label', 'order_no', 'customer_name', 'total', 'paid_amount', 'change_amount', 'payment_method', 'paid_by', 'paid_at']);
        $old = $old->filter(fn ($o) => !isset($loggedPaid[$o->id]));
        $oldLines = Schema::hasTable('restaurant_order_payments')
            ? DB::table('restaurant_order_payments')->whereIn('order_id', $old->pluck('id'))->get(['order_id', 'method', 'amount'])->groupBy('order_id')
            : collect();
        foreach ($old as $o) {
            $lines = isset($oldLines[$o->id])
                ? $oldLines[$o->id]->map(fn ($l) => ['method' => $l->method, 'amount' => (float) $l->amount])->values()->all()
                : [['method' => $o->payment_method, 'amount' => (float) $o->total]];
            $events->push([
                'at' => (string) $o->paid_at, 'order_id' => $o->id, 'token' => $o->token_label, 'order_no' => $o->order_no,
                'by_id' => $o->paid_by, 'by' => $users[$o->paid_by] ?? '—',
                'type' => 'paid', 'amount' => (float) $o->total, 'received' => (float) $o->paid_amount,
                'udhaar' => (float) collect($lines)->where('method', 'credit')->sum('amount'),
                'lines' => $lines, 'customer' => $o->customer_name,
                'note' => (float) $o->change_amount > 0 ? 'Change ' . number_format((float) $o->change_amount) : null,
            ]);
        }

        // 3. Udhaar collected (Orders > Receive udhaar): receipts against the restaurant's khata entries
        $collected = DB::table('payments as p')
            ->join('sales as s', 's.id', '=', 'p.payable_id')
            ->leftJoin('customers as c', 'c.id', '=', 's.customer_id')
            ->where('p.shop_id', $shop->id)
            ->where('s.shop_id', $shop->id)
            ->where(fn ($w) => $w->where('p.payable_type', 'like', '%Sale')->orWhere('p.payable_type', 'sale'))
            ->where('s.notes', 'like', 'Restaurant token%')
            ->whereBetween('p.created_at', [$from, $to])
            ->get(['p.id', 'p.user_id', 'p.amount', 'p.payment_method', 'p.reference_number', 'p.created_at', 's.id as sale_id', 's.notes', 'c.name as customer']);
        $bySale = DB::table('restaurant_orders')->where('shop_id', $shop->id)->whereIn('sale_id', $collected->pluck('sale_id')->unique())
            ->get(['id', 'sale_id'])->keyBy('sale_id');
        foreach ($collected as $p) {
            preg_match('/Restaurant token #(\S+)\s*\(([^)]+)\)/', (string) $p->notes, $m);
            $events->push([
                'at' => (string) $p->created_at, 'order_id' => $bySale[$p->sale_id]->id ?? null,
                'token' => $m[1] ?? null, 'order_no' => $m[2] ?? null,
                'by_id' => $p->user_id, 'by' => $users[$p->user_id] ?? '—',
                'type' => 'udhaar_collected', 'amount' => (float) $p->amount, 'received' => (float) $p->amount, 'udhaar' => 0.0,
                'lines' => [['method' => $p->payment_method ?: 'cash', 'amount' => (float) $p->amount]],
                'customer' => $p->customer, 'note' => $p->reference_number ?: null,
            ]);
        }

        // Filters
        if ($type !== '') $events = $events->where('type', $type);
        if ($userId) $events = $events->where('by_id', $userId);
        if ($search !== '') {
            $q = mb_strtolower($search);
            $events = $events->filter(fn ($e) => str_contains(mb_strtolower(($e['token'] ?? '') . ' ' . ($e['order_no'] ?? '') . ' ' . ($e['customer'] ?? '') . ' ' . ($e['by'] ?? '')), $q));
        }
        $events = $events->sortByDesc('at')->values();

        // Totals and per person
        $sum = fn ($t, $k) => round((float) $events->where('type', $t)->sum($k), 2);
        $people = $events->groupBy('by_id')->map(fn ($g) => [
            'user_id' => $g->first()['by_id'],
            'name' => $g->first()['by'],
            'bills_paid' => $g->where('type', 'paid')->count(),
            'received' => round((float) $g->where('type', 'paid')->sum('received'), 2),
            'udhaar_collected' => round((float) $g->where('type', 'udhaar_collected')->sum('amount'), 2),
            'reverted' => $g->where('type', 'reverted')->count(),
            'undone' => $g->where('type', 'udhaar_undone')->count(),
        ])->sortByDesc('received')->values();

        return $this->ok([
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'totals' => [
                'bills_paid' => $events->where('type', 'paid')->count(),
                'received' => $sum('paid', 'received'),
                'udhaar_given' => $sum('paid', 'udhaar'),
                'udhaar_collected' => $sum('udhaar_collected', 'amount'),
                'reverted_count' => $events->where('type', 'reverted')->count(),
                'reverted_amount' => $sum('reverted', 'amount'),
                'undone_amount' => $sum('udhaar_undone', 'amount'),
            ],
            'people' => $people,
            'users' => $people->map(fn ($p) => ['id' => $p['user_id'], 'name' => $p['name']])->values(),
            'events' => $events->take(1000)->values(),
        ]);
    }
}
