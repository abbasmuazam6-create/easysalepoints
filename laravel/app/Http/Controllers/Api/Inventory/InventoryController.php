<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * General Inventory module: stock items, opening stock, usage, wastage, stock-in through
 * supplier bills (normal `purchases` rows), movement history, recipes.
 * Works for every shop type; presets per type come from config/inventory.php.
 */
class InventoryController extends Controller
{
    /** Recipe owners other modules can attach recipes to: owner_type => table. */
    public const RECIPE_OWNERS = [
        'restaurant_menu_item' => 'restaurant_menu_items',
    ];

    // ------------------------------------------------------------
    protected function shopOr422(Request $request)
    {
        $shop = $this->resolveShop($request);
        return $shop ?: response()->json(['success' => false, 'message' => 'No shop selected'], 422);
    }

    protected function ok($data = null, string $message = 'OK', int $status = 200)
    {
        return response()->json(['success' => true, 'message' => $message, 'data' => $data], $status);
    }

    protected function fail(string $message, int $status = 422, $errors = null)
    {
        return response()->json(array_filter(['success' => false, 'message' => $message, 'errors' => $errors], fn ($v) => $v !== null), $status);
    }

    protected function present(Product $p): array
    {
        $meta = $p->metadata ?? [];
        $stock = (float) $p->stock_quantity;
        $min = (float) ($meta['min_stock'] ?? $p->minimum_stock ?? 0);

        return [
            'id' => $p->id,
            'name' => $p->name,
            'group' => $meta['group'] ?? null,
            'unit' => $p->unit,
            'stock' => $stock,
            'min_stock' => $min,
            'is_low' => $min > 0 && $stock <= $min,
            'avg_cost' => (float) $p->purchase_price,
            'stock_value' => round(max(0, $stock) * (float) $p->purchase_price, 2),
            'is_active' => (bool) $p->is_active,
            'description' => $p->description,
        ];
    }

    // ============================================================
    // META + ITEMS
    // ============================================================
    public function meta(Request $request)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $preset = InventoryService::preset(InventoryService::shopTypeSlug($shop->id));
        $usedGroups = InventoryService::items($shop->id)->get(['metadata'])
            ->map(fn ($p) => $p->metadata['group'] ?? null)->filter()->unique()->values()->all();

        return $this->ok([
            'groups' => array_values(array_unique(array_merge($preset['groups'] ?? [], $usedGroups))),
            'units' => $preset['units'] ?? [],
            'wastage_reasons' => $preset['wastage_reasons'] ?? [],
            'has_starter_items' => !empty($preset['starter_items']),
            'is_empty' => !InventoryService::items($shop->id)->exists(),
        ]);
    }

    public function items(Request $request)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $q = InventoryService::items($shop->id);
        if ($request->filled('search')) $q->where('name', 'like', '%' . $request->search . '%');
        if (!$request->boolean('include_inactive')) $q->where('is_active', true);

        $rows = $q->orderBy('name')->get()->map(fn ($p) => $this->present($p));
        if ($request->filled('group')) $rows = $rows->where('group', $request->group)->values();
        if ($request->boolean('low')) $rows = $rows->where('is_low', true)->values();

        return $this->ok([
            'items' => $rows,
            'totals' => [
                'items' => $rows->count(),
                'low' => $rows->where('is_low', true)->count(),
                'value' => round($rows->sum('stock_value'), 2),
            ],
        ]);
    }

    public function storeItem(Request $request)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $v = Validator::make($request->all(), $this->itemRules());
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());
        if (InventoryService::items($shop->id)->where('name', $request->name)->exists()) {
            return $this->fail('A stock item with this name already exists.');
        }

        $item = DB::transaction(function () use ($request, $shop) {
            $item = InventoryService::createItem($shop->id, $request->only(['name', 'group', 'unit', 'min_stock', 'description']) + ['cost' => $request->opening_cost]);
            if ((float) $request->opening_stock > 0) {
                InventoryService::move($shop->id, $item->id, 'opening', (float) $request->opening_stock, [
                    'unit_cost' => (float) $request->opening_cost, 'notes' => 'Opening stock', 'user_id' => $request->user()->id,
                ]);
            }
            return $item->fresh();
        });

        return $this->ok($this->present($item), 'Stock item added', 201);
    }

    public function updateItem(Request $request, $id)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $item = InventoryService::findItem($shop->id, (int) $id);
        if (!$item) return $this->fail('Stock item not found', 404);

        $v = Validator::make($request->all(), $this->itemRules(true));
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());

        $meta = $item->metadata ?? [];
        if ($request->has('group')) $meta['group'] = $request->group;
        if ($request->has('min_stock')) $meta['min_stock'] = (float) $request->min_stock;

        $updates = ['metadata' => $meta];
        foreach (['name', 'unit', 'description'] as $f) {
            if ($request->has($f)) $updates[$f] = $request->input($f);
        }
        if ($request->has('min_stock')) $updates['minimum_stock'] = (int) ceil((float) $request->min_stock);
        if ($request->has('is_active')) $updates['is_active'] = $request->boolean('is_active');
        $item->update($updates);

        return $this->ok($this->present($item->fresh()), 'Stock item updated');
    }

    public function destroyItem(Request $request, $id)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $item = InventoryService::findItem($shop->id, (int) $id);
        if (!$item) return $this->fail('Stock item not found', 404);
        if (DB::table('inventory_recipe_lines')->where('product_id', $item->id)->exists()) {
            return $this->fail('This item is used in a recipe. Remove it from recipes first, or mark it inactive.');
        }
        $item->update(['is_active' => false]);
        $item->delete(); // soft delete: history and old bills stay
        return $this->ok(null, 'Stock item removed');
    }

    protected function itemRules(bool $update = false): array
    {
        $req = $update ? 'sometimes|required' : 'required';
        return [
            'name' => "$req|string|max:150",
            'group' => 'nullable|string|max:60',
            'unit' => "$req|string|max:20",
            'min_stock' => 'nullable|numeric|min:0',
            'description' => 'nullable|string|max:500',
            'is_active' => 'nullable|boolean',
            'opening_stock' => 'nullable|numeric|min:0',
            'opening_cost' => 'nullable|numeric|min:0',
        ];
    }

    public function starterItems(Request $request)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        if (InventoryService::items($shop->id)->exists()) {
            return $this->fail('Starter items can only be added to an empty stock list.');
        }
        $preset = InventoryService::preset(InventoryService::shopTypeSlug($shop->id));
        $rows = $preset['starter_items'] ?? [];
        if (!$rows) return $this->fail('No starter list for this shop type.');

        DB::transaction(function () use ($rows, $shop) {
            foreach ($rows as [$name, $group, $unit, $min]) {
                InventoryService::createItem($shop->id, ['name' => $name, 'group' => $group, 'unit' => $unit, 'min_stock' => $min]);
            }
        });

        return $this->ok(['added' => count($rows)], count($rows) . ' stock items added. Enter opening stock or a stock-in bill.', 201);
    }

    // ============================================================
    // ADJUST: opening stock, usage, wastage, manual correction
    // ============================================================
    public function adjust(Request $request, $id)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $v = Validator::make($request->all(), [
            'type' => 'required|in:opening,usage,wastage,adjustment',
            'quantity' => 'required|numeric|not_in:0',
            'unit_cost' => 'nullable|numeric|min:0',
            'reason' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:255',
            'date' => 'nullable|date|before_or_equal:today',
        ]);
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());
        if ($request->type === 'wastage' && !$request->filled('reason')) {
            return $this->fail('Please choose a wastage reason.');
        }

        $qty = abs((float) $request->quantity);
        // usage / wastage take stock out; opening adds; adjustment keeps its sign (+ found, - missing)
        $signed = match ($request->type) {
            'usage', 'wastage' => -$qty,
            'opening' => $qty,
            default => (float) $request->quantity,
        };

        try {
            $r = DB::transaction(fn () => InventoryService::move($shop->id, (int) $id, $request->type, $signed, [
                'unit_cost' => $request->filled('unit_cost') ? (float) $request->unit_cost : null,
                'reason' => $request->reason,
                'notes' => $request->notes,
                'date' => $request->input('date', now()->toDateString()),
                'user_id' => $request->user()->id,
            ]));
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage());
        }

        return $this->ok($this->present($r['item']->fresh()), 'Stock updated');
    }

    // ============================================================
    // MOVEMENTS / HISTORY (incl. wastage report)
    // ============================================================
    public function movements(Request $request)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());

        $q = DB::table('inventory_movements as m')
            ->join('products as p', 'p.id', '=', 'm.product_id')
            ->leftJoin('users as u', 'u.id', '=', 'm.user_id')
            ->leftJoin('purchases as pu', 'pu.id', '=', 'm.purchase_id')
            ->where('m.shop_id', $shop->id)
            ->whereBetween('m.date', [$from, $to]);
        if ($request->filled('type')) $q->whereIn('m.type', explode(',', $request->type));
        if ($request->filled('product_id')) $q->where('m.product_id', $request->product_id);

        $rows = $q->orderByDesc('m.id')->limit(1000)->get([
            'm.id', 'm.date', 'm.type', 'm.quantity', 'm.unit_cost', 'm.stock_after', 'm.reason', 'm.notes',
            'm.reference_type', 'm.reference_id', 'm.purchase_id', 'pu.purchase_order_number',
            'p.name as item', 'p.unit', 'u.name as user',
        ])->map(function ($r) {
            $r->value = round(abs((float) $r->quantity) * (float) $r->unit_cost, 2);
            return $r;
        });

        $wastage = $rows->where('type', 'wastage');
        return $this->ok([
            'from' => $from,
            'to' => $to,
            'rows' => $rows->values(),
            'wastage_total' => round($wastage->sum('value'), 2),
            'wastage_by_reason' => $wastage->groupBy('reason')->map(fn ($g, $k) => ['reason' => $k ?: 'Other', 'value' => round($g->sum('value'), 2)])->values(),
        ]);
    }

    // ============================================================
    // STOCK-IN = supplier bill (a normal `purchases` row)
    // ============================================================
    public function stockIns(Request $request)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $ids = DB::table('inventory_movements')->where('shop_id', $shop->id)->whereNotNull('purchase_id')
            ->where('type', 'stock_in')->distinct()->pluck('purchase_id');

        $q = Purchase::where('shop_id', $shop->id)->whereIn('id', $ids)->with(['supplier:id,name', 'items.product:id,name,unit']);
        if ($request->filled('from')) $q->whereDate('purchase_date', '>=', $request->from);
        if ($request->filled('to')) $q->whereDate('purchase_date', '<=', $request->to);

        return $this->ok($q->orderByDesc('id')->limit(300)->get());
    }

    public function storeStockIn(Request $request)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $v = Validator::make($request->all(), [
            'supplier_id' => 'nullable|integer',
            'date' => 'nullable|date|before_or_equal:today',
            'bill_number' => 'nullable|string|max:60',
            'discount' => 'nullable|numeric|min:0',
            'amount_paid' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string|max:40',
            'notes' => 'nullable|string|max:500',
            'items' => 'required|array|min:1|max:200',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.unit_cost' => 'required|numeric|min:0',
        ]);
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());

        $supplier = $request->supplier_id ? Supplier::where('shop_id', $shop->id)->find($request->supplier_id) : null;
        if ($request->supplier_id && !$supplier) return $this->fail('Supplier not found.');

        $subtotal = 0.0;
        foreach ($request->items as $l) {
            $subtotal += round((float) $l['quantity'] * (float) $l['unit_cost'], 2);
        }
        $discount = min((float) $request->discount, $subtotal);
        $total = round($subtotal - $discount, 2);
        $paid = round((float) $request->amount_paid, 2);
        if ($paid > $total + 0.001) return $this->fail('Amount paid is more than the bill total.');
        if (!$supplier && $paid + 0.001 < $total) return $this->fail('Select a supplier for an unpaid or partly paid bill (it goes on the supplier khata).');

        try {
            $purchase = DB::transaction(function () use ($request, $shop, $supplier, $subtotal, $discount, $total, $paid) {
                $date = $request->input('date', now()->toDateString());
                $purchase = Purchase::create([
                    'shop_id' => $shop->id,
                    'supplier_id' => $supplier?->id,
                    'user_id' => $request->user()->id,
                    'purchase_date' => $date,
                    'purchase_order_number' => $this->nextPurchaseNumber($shop->id),
                    'subtotal' => $subtotal,
                    'discount_type' => 'fixed',
                    'discount_value' => $discount,
                    'total' => $total,
                    'paid' => $paid,
                    'balance' => round($total - $paid, 2),
                    'payment_method' => $request->payment_method ?: 'cash',
                    'notes' => trim(($request->bill_number ? 'Supplier bill ' . $request->bill_number . '. ' : '') . ($request->notes ?? '')) ?: 'Stock-in',
                    'status' => 'completed',
                    'created_by' => $request->user()->id,
                    'updated_by' => $request->user()->id,
                ]);

                foreach ($request->items as $l) {
                    $item = InventoryService::findItem($shop->id, (int) $l['product_id']);
                    if (!$item) throw new \RuntimeException('A stock item in this bill was not found.');
                    $qty = round((float) $l['quantity'], 3);
                    $cost = (float) $l['unit_cost'];

                    PurchaseItem::create([
                        'purchase_id' => $purchase->id,
                        'product_id' => $item->id,
                        'shop_id' => $shop->id,
                        'quantity' => (int) round($qty),   // legacy integer column (display only)
                        'quantity_1' => $qty,              // exact decimal quantity
                        'quantity_2' => 0,
                        'unit_1' => $item->unit,
                        'unit_2' => null,
                        'cost_price' => $cost,
                        'unit_price' => 0,
                        'total' => round($qty * $cost, 2),
                    ]);

                    InventoryService::move($shop->id, $item->id, 'stock_in', $qty, [
                        'unit_cost' => $cost,
                        'purchase_id' => $purchase->id,
                        'date' => $date,
                        'notes' => 'Stock-in ' . $purchase->purchase_order_number,
                        'user_id' => $request->user()->id,
                    ]);
                }

                // Same as PurchaseController: unpaid part goes on the supplier's khata, paid part is a Payment row
                if ($supplier && $total - $paid > 0) {
                    $s = Supplier::where('id', $supplier->id)->lockForUpdate()->first();
                    $s->balance = (float) ($s->balance ?? 0) + round($total - $paid, 2);
                    $s->save();
                }
                if ($paid > 0) {
                    Payment::create([
                        'shop_id' => $shop->id,
                        'supplier_id' => $supplier?->id,
                        'user_id' => $request->user()->id,
                        'payment_type' => 'supplier_payment',
                        'status' => 'completed',
                        'payable_type' => Purchase::class,
                        'payable_id' => $purchase->id,
                        'amount' => $paid,
                        'payment_method' => $request->payment_method ?: 'cash',
                        'payment_date' => $date,
                        'reference_number' => 'PUR-' . $purchase->purchase_order_number,
                        'notes' => 'Payment made ' . $purchase->purchase_order_number,
                    ]);
                }

                return $purchase;
            });
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage());
        }

        return $this->ok($purchase->load(['supplier:id,name', 'items.product:id,name,unit']), 'Stock-in saved: ' . $purchase->purchase_order_number, 201);
    }

    /** Undo a stock-in bill. Refused once any payment exists (revert it in Supplier Bills first). */
    public function destroyStockIn(Request $request, $purchaseId)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        try {
            DB::transaction(function () use ($shop, $purchaseId, $request) {
                $purchase = Purchase::where('shop_id', $shop->id)->lockForUpdate()->findOrFail($purchaseId);
                $moves = DB::table('inventory_movements')->where('purchase_id', $purchase->id)->where('type', 'stock_in')->get();
                if ($moves->isEmpty()) throw new \RuntimeException('This bill was not created from Inventory.');
                if ((float) $purchase->paid > 0 || Payment::where('payable_type', Purchase::class)->where('payable_id', $purchase->id)->exists()) {
                    throw new \RuntimeException('This bill has payments. Revert them in Supplier Bills first.');
                }
                foreach ($moves as $m) {
                    InventoryService::move($shop->id, (int) $m->product_id, 'stock_in_reversal', -(float) $m->quantity, [
                        'unit_cost' => (float) $m->unit_cost,
                        'purchase_id' => $purchase->id,
                        'notes' => 'Deleted ' . $purchase->purchase_order_number,
                        'user_id' => $request->user()->id,
                    ]);
                }
                if ($purchase->supplier_id && (float) $purchase->balance > 0) {
                    $s = Supplier::where('id', $purchase->supplier_id)->lockForUpdate()->first();
                    if ($s) {
                        $s->balance = max(0, (float) ($s->balance ?? 0) - (float) $purchase->balance);
                        $s->save();
                    }
                }
                $purchase->delete();
            });
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage());
        }

        return $this->ok(null, 'Stock-in bill deleted and stock reversed');
    }

    /** Same number format as PurchaseController (PUR-xxxx), but never collides (number is globally unique). */
    protected function nextPurchaseNumber(int $shopId): string
    {
        $last = Purchase::withoutGlobalScopes()->where('shop_id', $shopId)->orderByDesc('id')->value('purchase_order_number');
        $n = $last ? ((int) substr($last, 4)) + 1 : 1001;
        do {
            $number = 'PUR-' . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
            $n++;
        } while (Purchase::withoutGlobalScopes()->where('purchase_order_number', $number)->exists());
        return $number;
    }

    // ============================================================
    // RECIPES
    // ============================================================
    public function recipe(Request $request)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $v = Validator::make($request->all(), [
            'owner_type' => 'required|in:' . implode(',', array_keys(self::RECIPE_OWNERS)),
            'owner_id' => 'required|integer',
        ]);
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());

        $lines = DB::table('inventory_recipe_lines as r')
            ->join('products as p', 'p.id', '=', 'r.product_id')
            ->where('r.shop_id', $shop->id)->where('r.owner_type', $request->owner_type)->where('r.owner_id', $request->owner_id)
            ->get(['r.id', 'r.product_id', 'r.quantity', 'r.notes', 'p.name', 'p.unit', 'p.purchase_price']);

        return $this->ok([
            'lines' => $lines,
            'cost' => InventoryService::recipeCost($shop->id, $request->owner_type, (int) $request->owner_id),
        ]);
    }

    public function saveRecipe(Request $request)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $v = Validator::make($request->all(), [
            'owner_type' => 'required|in:' . implode(',', array_keys(self::RECIPE_OWNERS)),
            'owner_id' => 'required|integer',
            'lines' => 'present|array|max:50',
            'lines.*.product_id' => 'required|integer',
            'lines.*.quantity' => 'required|numeric|min:0.001',
            'lines.*.notes' => 'nullable|string|max:255',
            'update_cost_price' => 'nullable|boolean',
        ]);
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());

        $table = self::RECIPE_OWNERS[$request->owner_type];
        if (!DB::table($table)->where('shop_id', $shop->id)->where('id', $request->owner_id)->exists()) {
            return $this->fail('Item not found.');
        }
        foreach ($request->lines as $l) {
            if (!InventoryService::findItem($shop->id, (int) $l['product_id'])) return $this->fail('A stock item in the recipe was not found.');
        }

        DB::transaction(function () use ($request, $shop, $table) {
            DB::table('inventory_recipe_lines')->where('shop_id', $shop->id)
                ->where('owner_type', $request->owner_type)->where('owner_id', $request->owner_id)->delete();
            foreach ($request->lines as $l) {
                DB::table('inventory_recipe_lines')->insert([
                    'shop_id' => $shop->id,
                    'owner_type' => $request->owner_type,
                    'owner_id' => (int) $request->owner_id,
                    'product_id' => (int) $l['product_id'],
                    'quantity' => round((float) $l['quantity'], 3),
                    'notes' => $l['notes'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            // Keep the item's cost price in step with its recipe (for margin and food cost)
            if ($request->boolean('update_cost_price', true) && $table === 'restaurant_menu_items') {
                $cost = InventoryService::recipeCost($shop->id, $request->owner_type, (int) $request->owner_id);
                if ($cost !== null) {
                    DB::table($table)->where('id', $request->owner_id)->update(['cost_price' => $cost, 'updated_at' => now()]);
                }
            }
        });

        return $this->ok([
            'cost' => InventoryService::recipeCost($shop->id, $request->owner_type, (int) $request->owner_id),
        ], 'Recipe saved');
    }
}
