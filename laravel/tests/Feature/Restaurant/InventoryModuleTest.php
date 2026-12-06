<?php

namespace Tests\Feature\Restaurant;

use Illuminate\Support\Facades\DB;
use Tests\MysqlFeatureTestCase;

/**
 * Inventory module: decimal stock, stock-in as a normal purchase (supplier khata),
 * wastage, recipes deducted on paid restaurant bills and reversed on cancel.
 */
class InventoryModuleTest extends MysqlFeatureTestCase
{
    private function makeSupplier(int $shopId): int
    {
        return DB::table('suppliers')->insertGetId([
            'shop_id' => $shopId, 'name' => 'Meat Supplier', 'phone' => '0300-2222222', 'address' => 'Mandi',
            'balance' => 0, 'is_active' => true,
        ] + $this->ts());
    }

    private function addItem(string $name, string $unit = 'kg'): int
    {
        return $this->postJson('/api/inventory/items', ['name' => $name, 'unit' => $unit, 'group' => 'Chicken', 'min_stock' => 2])
            ->assertStatus(201)->json('data.id');
    }

    public function test_stock_in_creates_a_normal_purchase_with_supplier_khata(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $supplierId = $this->makeSupplier($shopId);
        $chicken = $this->addItem('Chicken boneless');

        $res = $this->postJson('/api/inventory/stock-ins', [
            'supplier_id' => $supplierId,
            'amount_paid' => 2000,
            'items' => [['product_id' => $chicken, 'quantity' => 12.5, 'unit_cost' => 800]],
        ])->assertStatus(201);

        $purchaseId = $res->json('data.id');
        $purchase = DB::table('purchases')->where('id', $purchaseId)->first();
        $this->assertEquals(10000, (float) $purchase->total);
        $this->assertEquals(2000, (float) $purchase->paid);
        $this->assertEquals(8000, (float) $purchase->balance);
        $this->assertEquals(8000, (float) DB::table('suppliers')->where('id', $supplierId)->value('balance'));
        $this->assertDatabaseHas('payments', ['payable_id' => $purchaseId, 'amount' => 2000]);
        $this->assertEquals(12.5, (float) DB::table('products')->where('id', $chicken)->value('stock_quantity'));
        $this->assertEquals(12.5, (float) DB::table('purchase_items')->where('purchase_id', $purchaseId)->value('quantity_1'));
        $this->assertDatabaseCount('stock_movements', 0); // fodder / auto-parts ledger untouched

        // The old Purchases screen may pay it, but may not edit or delete it
        $this->deleteJson("/api/purchases/{$purchaseId}")->assertStatus(422);
        // Inventory refuses to delete it while it has payments
        $this->deleteJson("/api/inventory/stock-ins/{$purchaseId}")->assertStatus(422);
    }

    public function test_unpaid_stock_in_can_be_deleted_and_reverses_stock(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $supplierId = $this->makeSupplier($shopId);
        $oil = $this->addItem('Cooking oil', 'litre');

        $id = $this->postJson('/api/inventory/stock-ins', [
            'supplier_id' => $supplierId,
            'items' => [['product_id' => $oil, 'quantity' => 10, 'unit_cost' => 500]],
        ])->assertStatus(201)->json('data.id');

        $this->deleteJson("/api/inventory/stock-ins/{$id}")->assertOk();
        $this->assertEquals(0, (float) DB::table('products')->where('id', $oil)->value('stock_quantity'));
        $this->assertEquals(0, (float) DB::table('suppliers')->where('id', $supplierId)->value('balance'));
    }

    public function test_wastage_needs_reason_cannot_go_negative_and_shows_in_profit(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $fish = $this->addItem('Fish');

        $this->postJson("/api/inventory/items/{$fish}/adjust", ['type' => 'opening', 'quantity' => 5, 'unit_cost' => 1000])->assertOk();
        $this->postJson("/api/inventory/items/{$fish}/adjust", ['type' => 'wastage', 'quantity' => 1.5])->assertStatus(422);
        $this->postJson("/api/inventory/items/{$fish}/adjust", ['type' => 'wastage', 'quantity' => 10, 'reason' => 'Spoiled'])->assertStatus(422);
        $this->postJson("/api/inventory/items/{$fish}/adjust", ['type' => 'wastage', 'quantity' => 1.5, 'reason' => 'Spoiled'])
            ->assertOk();
        $this->assertEquals(3.5, (float) DB::table('products')->where('id', $fish)->value('stock_quantity'));

        $sum = $this->getJson('/api/restaurant/reports/summary')->assertOk();
        $this->assertEquals(1500, (float) $sum->json('data.totals.wastage'));
        $this->assertEquals(-1500, (float) $sum->json('data.totals.net_profit'));
    }

    public function test_recipe_is_deducted_on_paid_bill_and_reversed_on_cancel(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $chicken = $this->addItem('Chicken');
        $this->postJson("/api/inventory/items/{$chicken}/adjust", ['type' => 'opening', 'quantity' => 10, 'unit_cost' => 800])->assertOk();

        $menuItem = DB::table('restaurant_menu_items')->insertGetId([
            'shop_id' => $shopId, 'name' => 'Chicken Karahi (Half)', 'price' => 1300, 'unit' => 'half',
            'allow_decimal_qty' => false, 'is_available' => true,
        ] + $this->ts());

        $this->putJson('/api/inventory/recipes', [
            'owner_type' => 'restaurant_menu_item', 'owner_id' => $menuItem,
            'lines' => [['product_id' => $chicken, 'quantity' => 0.5]],
        ])->assertOk();
        $this->assertEquals(400, (float) DB::table('restaurant_menu_items')->where('id', $menuItem)->value('cost_price'));

        $orderId = $this->postJson('/api/restaurant/orders', [
            'order_type' => 'takeaway',
            'items' => [['menu_item_id' => $menuItem, 'quantity' => 2]],
            'payment' => ['method' => 'cash'],
        ])->assertStatus(201)->json('data.id');

        $this->assertEquals(9, (float) DB::table('products')->where('id', $chicken)->value('stock_quantity'));

        $this->postJson("/api/restaurant/orders/{$orderId}/cancel", ['reason' => 'Mistake'])->assertOk();
        $this->assertEquals(10, (float) DB::table('products')->where('id', $chicken)->value('stock_quantity'));
    }
}
