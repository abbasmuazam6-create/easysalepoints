<?php

namespace App\Services\Inventory;

use App\Models\Product;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * General inventory engine (works for any shop type).
 *
 * Inventory items are `products` rows flagged with metadata.inventory = true, so the
 * existing purchases / suppliers screens can show and pay their bills. All stock
 * changes go through move(), which keeps a decimal ledger (inventory_movements) and
 * updates products.stock_quantity (DECIMAL 15,3) and the average cost.
 *
 * It never touches fodder (stock_quantity_1/2) or auto-parts batch logic.
 */
class InventoryService
{
    public static function preset(?string $shopTypeSlug): array
    {
        $all = config('inventory', []);
        return array_replace($all['default'] ?? [], $all[$shopTypeSlug] ?? []);
    }

    public static function shopTypeSlug(int $shopId): ?string
    {
        return optional(optional(Shop::find($shopId))->shopType)->slug;
    }

    public static function items(int $shopId): Builder
    {
        return Product::where('shop_id', $shopId)->where('metadata->inventory', true);
    }

    public static function findItem(int $shopId, int $productId, bool $lock = false): ?Product
    {
        $q = self::items($shopId)->where('id', $productId);
        if ($lock) $q->lockForUpdate();
        return $q->first();
    }

    public static function createItem(int $shopId, array $data): Product
    {
        $min = (float) ($data['min_stock'] ?? 0);

        return Product::create([
            'shop_id' => $shopId,
            'name' => $data['name'],
            'sku' => 'INV-' . $shopId . '-' . Str::upper(Str::random(8)),
            'description' => $data['description'] ?? null,
            'purchase_price' => (float) ($data['cost'] ?? 0),
            'selling_price' => 0,
            'stock_quantity' => 0,
            'minimum_stock' => (int) ceil($min),
            'unit' => $data['unit'] ?? 'pcs',
            'shop_type' => self::shopTypeSlug($shopId) ?: 'general',
            'category_id' => null,
            'is_active' => $data['is_active'] ?? true,
            'metadata' => [
                'inventory' => true,
                'group' => $data['group'] ?? null,
                'min_stock' => $min,
            ],
        ]);
    }

    /**
     * Change stock of one item. $qty is signed (+ in, - out).
     * Must be called inside a DB transaction.
     */
    public static function move(int $shopId, int $productId, string $type, float $qty, array $attrs = [], bool $allowNegative = false): array
    {
        $item = self::findItem($shopId, $productId, true);
        if (!$item) {
            throw new \RuntimeException('Stock item not found.');
        }

        $before = (float) $item->stock_quantity;
        $after = round($before + $qty, 3);
        if (!$allowNegative && $qty < 0 && $after < -0.0005) {
            throw new \RuntimeException("Not enough {$item->name} in stock (available " . self::fmt($before) . " {$item->unit}).");
        }

        $unitCost = (float) ($attrs['unit_cost'] ?? $item->purchase_price ?? 0);
        $updates = ['stock_quantity' => $after];

        // Weighted average cost on stock-in
        if (in_array($type, ['stock_in', 'opening'], true) && $qty > 0) {
            $oldValue = max(0, $before) * (float) $item->purchase_price;
            $newQty = max(0, $before) + $qty;
            $updates['purchase_price'] = $newQty > 0 ? round(($oldValue + $qty * $unitCost) / $newQty, 2) : $unitCost;
        }
        $item->update($updates);

        DB::table('inventory_movements')->insert([
            'shop_id' => $shopId,
            'product_id' => $item->id,
            'type' => $type,
            'quantity' => $qty,
            'unit_cost' => $unitCost,
            'stock_after' => $after,
            'purchase_id' => $attrs['purchase_id'] ?? null,
            'reference_type' => $attrs['reference_type'] ?? null,
            'reference_id' => $attrs['reference_id'] ?? null,
            'reason' => $attrs['reason'] ?? null,
            'notes' => $attrs['notes'] ?? null,
            'date' => $attrs['date'] ?? now()->toDateString(),
            'user_id' => $attrs['user_id'] ?? (auth()->id() ?: null),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ['item' => $item, 'before' => $before, 'after' => $after, 'unit_cost' => $unitCost];
    }

    // ============================================================
    // RECIPES (bill of materials) - polymorphic owner
    // ============================================================

    /** Deduct ingredients for $units of an owner (e.g. 2 plates of karahi). Allows negative stock. */
    public static function consumeRecipe(int $shopId, string $ownerType, int $ownerId, float $units, string $refType, int $refId, string $date): float
    {
        $lines = DB::table('inventory_recipe_lines')
            ->where('shop_id', $shopId)->where('owner_type', $ownerType)->where('owner_id', $ownerId)->get();

        $cost = 0.0;
        foreach ($lines as $line) {
            $qty = round((float) $line->quantity * $units, 3);
            if ($qty <= 0) continue;
            $r = self::move($shopId, (int) $line->product_id, 'recipe', -$qty, [
                'reference_type' => $refType,
                'reference_id' => $refId,
                'date' => $date,
            ], true);
            $cost += $qty * $r['unit_cost'];
        }
        return round($cost, 2);
    }

    /** Put back everything a reference (e.g. a cancelled order) took through recipes. */
    public static function reverseReference(int $shopId, string $refType, int $refId): void
    {
        $taken = DB::table('inventory_movements')
            ->where('shop_id', $shopId)->where('reference_type', $refType)->where('reference_id', $refId)
            ->selectRaw('product_id, SUM(quantity) as qty')
            ->groupBy('product_id')->get();

        foreach ($taken as $t) {
            $net = round((float) $t->qty, 3);
            if (abs($net) < 0.0005) continue;
            self::move($shopId, (int) $t->product_id, 'recipe_reversal', -$net, [
                'reference_type' => $refType,
                'reference_id' => $refId,
            ], true);
        }
    }

    /** Cost of one unit of an owner from its recipe (current average costs). */
    public static function recipeCost(int $shopId, string $ownerType, int $ownerId): ?float
    {
        $lines = DB::table('inventory_recipe_lines as r')
            ->join('products as p', 'p.id', '=', 'r.product_id')
            ->where('r.shop_id', $shopId)->where('r.owner_type', $ownerType)->where('r.owner_id', $ownerId)
            ->get(['r.quantity', 'p.purchase_price']);

        if ($lines->isEmpty()) return null;
        return round($lines->sum(fn ($l) => (float) $l->quantity * (float) $l->purchase_price), 2);
    }

    public static function fmt(float $n): string
    {
        return rtrim(rtrim(number_format($n, 3, '.', ''), '0'), '.');
    }
}
