<?php

namespace Tests\Feature\Characterization;

use Illuminate\Support\Facades\DB;
use Tests\MysqlFeatureTestCase;

/**
 * CHARACTERIZATION TESTS - rules shared by every shop type:
 * payment rules, invoice numbering, shop isolation and the hold flow.
 */
class SaleRulesTest extends MysqlFeatureTestCase
{
    public function test_walk_in_customer_must_pay_in_full(): void
    {
        $shopId = $this->makeShop('feed-fodder');
        $this->actAsAdminFor($shopId);
        $productId = $this->makeFodderProduct($shopId);

        $response = $this->postJson('/api/sales', $this->salePayload(
            [$this->fodderItem($productId, 2, 0, 1000)],
            ['amount_paid' => 500]
        ));

        $response->assertStatus(422);
        $this->assertSame('Walk-in customers must pay the full amount', $response->json('message'));
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_amount_paid_cannot_exceed_grand_total(): void
    {
        $shopId = $this->makeShop('feed-fodder');
        $this->actAsAdminFor($shopId);
        $productId = $this->makeFodderProduct($shopId);
        $customerId = $this->makeCustomer($shopId);

        $response = $this->postJson('/api/sales', $this->salePayload(
            [$this->fodderItem($productId, 2, 0, 1000)],
            ['customer_id' => $customerId, 'amount_paid' => 1500]
        ));

        $response->assertStatus(422);
        $this->assertSame('Amount paid cannot exceed grand total', $response->json('message'));
    }

    public function test_a_sale_without_items_fails_validation(): void
    {
        $shopId = $this->makeShop('feed-fodder');
        $this->actAsAdminFor($shopId);

        $this->postJson('/api/sales', $this->salePayload([]))
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => ['items']]);
    }

    public function test_invoice_numbers_start_at_1001_per_shop_and_increase(): void
    {
        $shopId = $this->makeShop('feed-fodder');
        $this->actAsAdminFor($shopId);
        $productId = $this->makeFodderProduct($shopId);
        $prefix = 'SAL-' . str_pad((string) $shopId, 2, '0', STR_PAD_LEFT) . '-';

        $first = $this->postJson('/api/sales', $this->salePayload([
            $this->fodderItem($productId, 1, 0, 500),
        ]))->assertStatus(201)->json('data.invoice_number');

        $second = $this->postJson('/api/sales', $this->salePayload([
            $this->fodderItem($productId, 1, 0, 500),
        ]))->assertStatus(201)->json('data.invoice_number');

        $this->assertSame($prefix . '1001', $first);
        $this->assertSame($prefix . '1002', $second);
    }

    public function test_a_product_from_another_shop_cannot_be_sold(): void
    {
        $shopA = $this->makeShop('feed-fodder');
        $shopB = $this->makeShop('feed-fodder');
        $this->actAsAdminFor($shopA);
        $productInB = $this->makeFodderProduct($shopB);

        $response = $this->postJson('/api/sales', $this->salePayload([
            $this->fodderItem($productInB, 1, 0, 500),
        ]));

        $response->assertStatus(422);
        $this->assertStringContainsString('Product not found', $response->json('message'));
        $this->assertEqualsWithDelta(10.0, $this->productValue($productInB, 'stock_quantity_1'), 0.001);
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_hold_saves_a_sale_without_touching_stock_and_can_be_listed_and_deleted(): void
    {
        $shopId = $this->makeShop('auto-parts');
        $admin = $this->actAsAdminFor($shopId);
        $productId = $this->makeAutoPartsProduct($shopId, $admin->id, [
            ['qty' => 10, 'cost' => 100, 'age' => 1],
        ]);

        $holdId = $this->postJson('/api/sales/hold', [
            'sale_date' => now()->toDateString(),
            'items' => [[
                'product_id' => $productId,
                'quantity' => 2,
                'unit_price' => 200,
                'line_total' => 400,
            ]],
            'subtotal' => 400,
            'grand_total' => 400,
        ])->assertStatus(201)->json('data.id');

        $held = DB::table('sales')->where('id', $holdId)->first();
        $this->assertSame('hold', $held->status);
        $this->assertEqualsWithDelta(0.0, (float) $held->paid, 0.001);
        $this->assertEqualsWithDelta(10.0, $this->productValue($productId, 'stock_quantity'), 0.001);
        $this->assertSame([10.0], $this->batchQuantities($productId));
        $this->assertDatabaseCount('payments', 0);

        $this->getJson('/api/sales/held')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $this->deleteJson("/api/sales/held/{$holdId}")->assertStatus(200);
        $this->assertSoftDeleted('sales', ['id' => $holdId]);

        $this->getJson('/api/sales/held')->assertJsonCount(0, 'data');
    }
}
