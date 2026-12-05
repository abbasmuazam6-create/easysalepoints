<?php

namespace Tests\Feature\Characterization;

use Illuminate\Support\Facades\DB;
use Tests\MysqlFeatureTestCase;

/**
 * CHARACTERIZATION TESTS - Auto Parts (and every non-fodder product).
 *
 * Anything whose products.shop_type is not 'feed-fodder' takes the FIFO path:
 * stock lives in stock_movements batches (quantity > 0), consumed oldest first.
 *
 * Fixture: two batches, 4 units @ 100 (older) and 6 units @ 120 (newer).
 */
class AutoPartsSaleTest extends MysqlFeatureTestCase
{
    private function setUpProduct(): array
    {
        $shopId = $this->makeShop('auto-parts');
        $admin = $this->actAsAdminFor($shopId);
        $productId = $this->makeAutoPartsProduct($shopId, $admin->id, [
            ['qty' => 4, 'cost' => 100, 'age' => 2],
            ['qty' => 6, 'cost' => 120, 'age' => 1],
        ]);

        return [$shopId, $productId];
    }

    public function test_sale_consumes_oldest_batch_first_and_spans_batches(): void
    {
        [, $productId] = $this->setUpProduct();

        $this->postJson('/api/sales', $this->salePayload([
            $this->autoPartsItem($productId, 6),
        ]))->assertStatus(201);

        // 4 from the older batch, 2 from the newer one.
        $this->assertSame([0.0, 4.0], $this->batchQuantities($productId));
        $this->assertEqualsWithDelta(4.0, $this->productValue($productId, 'stock_quantity'), 0.001);

        $saleMovements = DB::table('stock_movements')
            ->where('product_id', $productId)
            ->where('type', 'sale')
            ->orderBy('id')
            ->pluck('quantity')
            ->map(fn ($q) => (float) $q)
            ->all();
        $this->assertSame([-4.0, -2.0], $saleMovements);
    }

    public function test_sale_item_cost_is_the_fifo_weighted_average(): void
    {
        [, $productId] = $this->setUpProduct();

        $saleId = $this->postJson('/api/sales', $this->salePayload([
            $this->autoPartsItem($productId, 6),
        ]))->assertStatus(201)->json('data.id');

        // (4 * 100 + 2 * 120) / 6 = 106.666...
        $item = DB::table('sale_items')->where('sale_id', $saleId)->first();
        $this->assertEqualsWithDelta(106.67, (float) $item->cost_price, 0.01);
        $this->assertEqualsWithDelta(6.0, (float) $item->quantity, 0.001);
    }

    public function test_selling_more_than_available_is_rejected_and_batches_are_untouched(): void
    {
        [, $productId] = $this->setUpProduct();

        $response = $this->postJson('/api/sales', $this->salePayload([
            $this->autoPartsItem($productId, 11),
        ]));

        $response->assertStatus(422);
        $this->assertStringContainsString('Insufficient stock', $response->json('message'));
        $this->assertSame([4.0, 6.0], $this->batchQuantities($productId));
        $this->assertEqualsWithDelta(10.0, $this->productValue($productId, 'stock_quantity'), 0.001);
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_deleting_a_sale_restores_stock_as_a_new_batch_with_the_original_cost(): void
    {
        [, $productId] = $this->setUpProduct();

        $saleId = $this->postJson('/api/sales', $this->salePayload([
            $this->autoPartsItem($productId, 6),
        ]))->assertStatus(201)->json('data.id');

        $this->deleteJson("/api/sales/{$saleId}")->assertStatus(200);

        $this->assertEqualsWithDelta(10.0, $this->productValue($productId, 'stock_quantity'), 0.001);
        $this->assertSoftDeleted('sales', ['id' => $saleId]);

        $reversal = DB::table('stock_movements')
            ->where('product_id', $productId)
            ->where('type', 'sale_reversal')
            ->first();
        $this->assertNotNull($reversal);
        $this->assertEqualsWithDelta(6.0, (float) $reversal->quantity, 0.001);
        $this->assertEqualsWithDelta(106.67, (float) $reversal->cost_price, 0.01);

        // Original batches are NOT refilled; the 6 units come back as a new batch (0 + 4 + 6 = 10).
        $positive = (float) DB::table('stock_movements')
            ->where('product_id', $productId)
            ->where('quantity', '>', 0)
            ->sum('quantity');
        $this->assertEqualsWithDelta(10.0, $positive, 0.001);
    }

    public function test_deleting_a_sale_leaves_its_payment_row_in_place(): void
    {
        // KNOWN QUIRK, recorded as-is: destroy() restores stock and customer balance
        // but no code removes the Payment row. If this is fixed on purpose, update this test.
        [, $productId] = $this->setUpProduct();

        $saleId = $this->postJson('/api/sales', $this->salePayload([
            $this->autoPartsItem($productId, 2),
        ]))->assertStatus(201)->json('data.id');

        $this->deleteJson("/api/sales/{$saleId}")->assertStatus(200);

        $this->assertSame(1, DB::table('payments')->where('payable_id', $saleId)->count());
    }
}
