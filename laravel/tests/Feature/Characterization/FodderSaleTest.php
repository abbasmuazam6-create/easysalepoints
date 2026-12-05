<?php

namespace Tests\Feature\Characterization;

use Illuminate\Support\Facades\DB;
use Tests\MysqlFeatureTestCase;

/**
 * CHARACTERIZATION TESTS - Feed & Fodder.
 *
 * These document what the live code does TODAY. They are a safety net, not a
 * wish list: if one fails after a change, behavior for live fodder clients
 * changed and that must be a deliberate decision.
 *
 * Fodder is detected by products.shop_type === 'feed-fodder' (not by the shop).
 * Bags = stock_quantity_1, Kgs = stock_quantity_2, stock_quantity mirrors Kgs.
 * Fodder never creates stock_movements batches.
 */
class FodderSaleTest extends MysqlFeatureTestCase
{
    public function test_bags_only_sale_deducts_bags_and_leaves_kg_untouched(): void
    {
        $shopId = $this->makeShop('feed-fodder');
        $this->actAsAdminFor($shopId);
        $productId = $this->makeFodderProduct($shopId);

        $response = $this->postJson('/api/sales', $this->salePayload([
            $this->fodderItem($productId, 2, 0, 1000),
        ]));

        $response->assertStatus(201)->assertJsonPath('success', true);

        $this->assertEqualsWithDelta(8.0, $this->productValue($productId, 'stock_quantity_1'), 0.001);
        $this->assertEqualsWithDelta(100.0, $this->productValue($productId, 'stock_quantity_2'), 0.001);
        $this->assertEqualsWithDelta(100.0, $this->productValue($productId, 'stock_quantity'), 0.001);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_kg_only_sale_deducts_kg_and_mirrors_into_stock_quantity(): void
    {
        $shopId = $this->makeShop('feed-fodder');
        $this->actAsAdminFor($shopId);
        $productId = $this->makeFodderProduct($shopId);

        $this->postJson('/api/sales', $this->salePayload([
            $this->fodderItem($productId, 0, 5, 400),
        ]))->assertStatus(201);

        $this->assertEqualsWithDelta(10.0, $this->productValue($productId, 'stock_quantity_1'), 0.001);
        $this->assertEqualsWithDelta(95.0, $this->productValue($productId, 'stock_quantity_2'), 0.001);
        $this->assertEqualsWithDelta(95.0, $this->productValue($productId, 'stock_quantity'), 0.001);
    }

    public function test_bags_and_kg_are_deducted_independently(): void
    {
        $shopId = $this->makeShop('feed-fodder');
        $this->actAsAdminFor($shopId);
        $productId = $this->makeFodderProduct($shopId);

        $this->postJson('/api/sales', $this->salePayload([
            $this->fodderItem($productId, 1, 3, 1500),
        ]))->assertStatus(201);

        $this->assertEqualsWithDelta(9.0, $this->productValue($productId, 'stock_quantity_1'), 0.001);
        $this->assertEqualsWithDelta(97.0, $this->productValue($productId, 'stock_quantity_2'), 0.001);
        $this->assertEqualsWithDelta(97.0, $this->productValue($productId, 'stock_quantity'), 0.001);
    }

    public function test_sale_records_invoice_item_units_cost_and_payment(): void
    {
        $shopId = $this->makeShop('feed-fodder');
        $this->actAsAdminFor($shopId);
        $productId = $this->makeFodderProduct($shopId);

        $response = $this->postJson('/api/sales', $this->salePayload([
            $this->fodderItem($productId, 2, 0, 1000),
        ]))->assertStatus(201);

        $saleId = $response->json('data.id');
        $expectedInvoice = 'SAL-' . str_pad((string) $shopId, 2, '0', STR_PAD_LEFT) . '-1001';
        $this->assertSame($expectedInvoice, $response->json('data.invoice_number'));

        $sale = DB::table('sales')->where('id', $saleId)->first();
        $this->assertSame('completed', $sale->status);
        $this->assertEqualsWithDelta(1000.0, (float) $sale->total, 0.001);
        $this->assertEqualsWithDelta(1000.0, (float) $sale->paid, 0.001);

        $item = DB::table('sale_items')->where('sale_id', $saleId)->first();
        $this->assertEqualsWithDelta(2.0, (float) $item->quantity_1, 0.001);
        $this->assertSame('Bags', $item->unit_1);
        $this->assertNull($item->location_id);
        // No cost sent by the client -> falls back to the product purchase price.
        $this->assertEqualsWithDelta(60.0, (float) $item->cost_price, 0.001);

        $payment = DB::table('payments')->where('payable_id', $saleId)->first();
        $this->assertNotNull($payment);
        $this->assertEqualsWithDelta(1000.0, (float) $payment->amount, 0.001);
        $this->assertSame('cash', $payment->payment_method);
        $this->assertSame('SALE-' . $expectedInvoice, $payment->reference_number);
    }

    public function test_selling_more_bags_than_in_stock_is_rejected_and_nothing_changes(): void
    {
        $shopId = $this->makeShop('feed-fodder');
        $this->actAsAdminFor($shopId);
        $productId = $this->makeFodderProduct($shopId);

        $response = $this->postJson('/api/sales', $this->salePayload([
            $this->fodderItem($productId, 11, 0, 5500),
        ]));

        $response->assertStatus(422);
        $this->assertStringContainsString('Insufficient', $response->json('message'));
        $this->assertEqualsWithDelta(10.0, $this->productValue($productId, 'stock_quantity_1'), 0.001);
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_selling_more_kg_than_in_stock_is_rejected(): void
    {
        $shopId = $this->makeShop('feed-fodder');
        $this->actAsAdminFor($shopId);
        $productId = $this->makeFodderProduct($shopId);

        $response = $this->postJson('/api/sales', $this->salePayload([
            $this->fodderItem($productId, 0, 101, 5000),
        ]));

        $response->assertStatus(422);
        $this->assertEqualsWithDelta(100.0, $this->productValue($productId, 'stock_quantity_2'), 0.001);
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_fodder_line_with_no_bags_and_no_kg_is_rejected(): void
    {
        $shopId = $this->makeShop('feed-fodder');
        $this->actAsAdminFor($shopId);
        $productId = $this->makeFodderProduct($shopId);

        $response = $this->postJson('/api/sales', $this->salePayload([
            $this->fodderItem($productId, 0, 0, 100),
        ]));

        $response->assertStatus(422);
        $this->assertStringContainsString('Bags or KG', $response->json('message'));
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_deleting_a_fodder_sale_restores_bags_and_kg(): void
    {
        $shopId = $this->makeShop('feed-fodder');
        $this->actAsAdminFor($shopId);
        $productId = $this->makeFodderProduct($shopId);

        $saleId = $this->postJson('/api/sales', $this->salePayload([
            $this->fodderItem($productId, 2, 5, 1400),
        ]))->assertStatus(201)->json('data.id');

        $this->assertEqualsWithDelta(8.0, $this->productValue($productId, 'stock_quantity_1'), 0.001);
        $this->assertEqualsWithDelta(95.0, $this->productValue($productId, 'stock_quantity_2'), 0.001);

        $this->deleteJson("/api/sales/{$saleId}")->assertStatus(200);

        $this->assertEqualsWithDelta(10.0, $this->productValue($productId, 'stock_quantity_1'), 0.001);
        $this->assertEqualsWithDelta(100.0, $this->productValue($productId, 'stock_quantity_2'), 0.001);
        $this->assertEqualsWithDelta(100.0, $this->productValue($productId, 'stock_quantity'), 0.001);
        $this->assertSoftDeleted('sales', ['id' => $saleId]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_credit_sale_adds_to_customer_balance_and_delete_reverses_it(): void
    {
        $shopId = $this->makeShop('feed-fodder');
        $this->actAsAdminFor($shopId);
        $productId = $this->makeFodderProduct($shopId);
        $customerId = $this->makeCustomer($shopId);

        $saleId = $this->postJson('/api/sales', $this->salePayload(
            [$this->fodderItem($productId, 2, 0, 1000)],
            ['customer_id' => $customerId, 'amount_paid' => 400]
        ))->assertStatus(201)->json('data.id');

        $balance = (float) DB::table('customers')->where('id', $customerId)->value('balance');
        $this->assertEqualsWithDelta(600.0, $balance, 0.001);

        $this->deleteJson("/api/sales/{$saleId}")->assertStatus(200);

        $balance = (float) DB::table('customers')->where('id', $customerId)->value('balance');
        $this->assertEqualsWithDelta(0.0, $balance, 0.001);
    }
}
