<?php

namespace Tests\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

/**
 * Fixture helpers for characterization tests.
 *
 * Rows are inserted with the query builder (not Eloquent) so model events,
 * global scopes and fillable lists cannot change what a fixture looks like.
 * All quantities used by the tests are whole numbers so they behave the same
 * whether a column is INT or DECIMAL.
 */
trait BuildsFixtures
{
    protected function ts(): array
    {
        return ['created_at' => now(), 'updated_at' => now()];
    }

    /** Creates (or reuses) a shop type by slug and a new shop of that type. */
    protected function makeShop(string $typeSlug = 'feed-fodder'): int
    {
        $typeId = DB::table('shop_types')->where('slug', $typeSlug)->value('id')
            ?? DB::table('shop_types')->insertGetId([
                'name' => $typeSlug,
                'slug' => $typeSlug,
                'is_active' => true,
            ] + $this->ts());

        $unique = uniqid();

        return DB::table('shops')->insertGetId([
            'shop_type_id' => $typeId,
            'name' => 'Test Shop ' . $unique,
            'slug' => 'shop-' . $unique,
            'email' => "shop-{$unique}@example.test",
            'phone' => '0300-0000000',
            'address' => 'Test address',
            'is_active' => true,
        ] + $this->ts());
    }

    protected function makeSuperAdmin(): User
    {
        $roleId = DB::table('roles')->where('slug', 'super_admin')->value('id')
            ?? DB::table('roles')->insertGetId([
                'name' => 'Super Admin',
                'slug' => 'super_admin',
                'is_system' => true,
                'is_active' => true,
            ] + $this->ts());

        $userId = DB::table('users')->insertGetId([
            'name' => 'Test Admin',
            'email' => 'admin-' . uniqid() . '@example.test',
            'password' => bcrypt('password'),
            'is_active' => true,
        ] + $this->ts());

        DB::table('user_role')->insert([
            'user_id' => $userId,
            'role_id' => $roleId,
        ] + $this->ts());

        return User::findOrFail($userId);
    }

    /** Logs in a super admin and points every later request at the given shop. */
    protected function actAsAdminFor(int $shopId): User
    {
        $user = $this->makeSuperAdmin();
        Sanctum::actingAs($user, ['*']);
        $this->withHeaders(['X-Shop-Id' => (string) $shopId]);

        return $user;
    }

    /** Feed & Fodder product: 10 Bags and 100 Kgs in stock by default. */
    protected function makeFodderProduct(int $shopId, array $overrides = []): int
    {
        return DB::table('products')->insertGetId(array_merge([
            'shop_id' => $shopId,
            'name' => 'Test Feed',
            'sku' => 'FD-' . uniqid(),
            'selling_price' => 500,
            'purchase_price' => 60,
            'shop_type' => 'feed-fodder',
            'unit' => 'piece',
            'unit_1' => 'Bags',
            'unit_2' => 'Kgs',
            'stock_quantity' => 100,
            'stock_quantity_1' => 10,
            'stock_quantity_2' => 100,
            'minimum_stock' => 0,
            'is_active' => true,
        ], $overrides) + $this->ts());
    }

    /**
     * Auto Parts product whose stock lives in FIFO batches (stock_movements).
     *
     * @param array<int, array{qty:int, cost:float, age:int}> $batches oldest = largest age (days)
     */
    protected function makeAutoPartsProduct(int $shopId, int $userId, array $batches, array $overrides = []): int
    {
        $total = array_sum(array_column($batches, 'qty'));

        $productId = DB::table('products')->insertGetId(array_merge([
            'shop_id' => $shopId,
            'name' => 'Test Part',
            'sku' => 'AP-' . uniqid(),
            'selling_price' => 200,
            'purchase_price' => 100,
            'shop_type' => 'auto-parts',
            'unit' => 'piece',
            'stock_quantity' => $total,
            'minimum_stock' => 0,
            'is_active' => true,
        ], $overrides) + $this->ts());

        foreach ($batches as $batch) {
            $when = now()->subDays($batch['age']);

            DB::table('stock_movements')->insert([
                'shop_id' => $shopId,
                'product_id' => $productId,
                'user_id' => $userId,
                'type' => 'purchase',
                'quantity' => $batch['qty'],
                'cost_price' => $batch['cost'],
                'created_at' => $when,
                'updated_at' => $when,
            ]);
        }

        return $productId;
    }

    protected function makeCustomer(int $shopId): int
    {
        return DB::table('customers')->insertGetId([
            'shop_id' => $shopId,
            'name' => 'Test Customer',
            'phone' => '0300-1111111',
            'balance' => 0,
            'is_active' => true,
        ] + $this->ts());
    }

    protected function fodderItem(int $productId, int $bags, int $kg, float $lineTotal = 1000): array
    {
        return [
            'product_id' => $productId,
            // The generic "quantity" is not real fodder stock; the API only requires min 1.
            'quantity' => max(1, $bags > 0 ? $bags : $kg),
            'quantity_1' => $bags,
            'quantity_2' => $kg,
            'unit_price' => 500,
            'line_total' => $lineTotal,
        ];
    }

    protected function autoPartsItem(int $productId, int $qty, float $unitPrice = 200): array
    {
        return [
            'product_id' => $productId,
            'quantity' => $qty,
            'unit_price' => $unitPrice,
            'line_total' => $qty * $unitPrice,
        ];
    }

    /** Builds a full sale request; paid in full by default. */
    protected function salePayload(array $items, array $overrides = []): array
    {
        $subtotal = array_sum(array_column($items, 'line_total'));

        return array_merge([
            'sale_date' => now()->toDateString(),
            'items' => $items,
            'subtotal' => $subtotal,
            'grand_total' => $subtotal,
            'amount_paid' => $subtotal,
            'payment_method' => 'cash',
        ], $overrides);
    }

    protected function productValue(int $productId, string $column): float
    {
        return (float) DB::table('products')->where('id', $productId)->value($column);
    }

    /** Remaining quantity of each purchase batch, oldest first. */
    protected function batchQuantities(int $productId): array
    {
        return DB::table('stock_movements')
            ->where('product_id', $productId)
            ->where('type', 'purchase')
            ->orderBy('id')
            ->pluck('quantity')
            ->map(fn ($q) => (float) $q)
            ->all();
    }
}
