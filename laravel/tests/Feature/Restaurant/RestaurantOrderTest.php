<?php

namespace Tests\Feature\Restaurant;

use Illuminate\Support\Facades\DB;
use Tests\MysqlFeatureTestCase;

/**
 * Restaurant module: tokens, server-side totals, isolation from other shop types.
 */
class RestaurantOrderTest extends MysqlFeatureTestCase
{
    private function makeMenuItem(int $shopId, float $price, float $cost = 0, array $overrides = []): int
    {
        $catId = DB::table('restaurant_menu_categories')->insertGetId([
            'shop_id' => $shopId, 'name' => 'Cat ' . uniqid(), 'is_active' => true,
        ] + $this->ts());

        return DB::table('restaurant_menu_items')->insertGetId(array_merge([
            'shop_id' => $shopId,
            'category_id' => $catId,
            'name' => 'Item ' . uniqid(),
            'price' => $price,
            'cost_price' => $cost,
            'unit' => 'plate',
            'allow_decimal_qty' => false,
            'is_available' => true,
        ], $overrides) + $this->ts());
    }

    public function test_restaurant_routes_refuse_a_fodder_shop(): void
    {
        $shopId = $this->makeShop('feed-fodder');
        $this->actAsAdminFor($shopId);

        $this->getJson('/api/restaurant/pos/menu')->assertStatus(422);
        $this->getJson('/api/restaurant/orders')->assertStatus(422);
    }

    public function test_tokens_start_at_one_and_increase_per_shop(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $itemId = $this->makeMenuItem($shopId, 500);

        $payload = ['order_type' => 'takeaway', 'items' => [['menu_item_id' => $itemId, 'quantity' => 1]]];

        $this->postJson('/api/restaurant/orders', $payload)->assertStatus(201)->assertJsonPath('data.token_no', 1);
        $this->postJson('/api/restaurant/orders', $payload)->assertStatus(201)->assertJsonPath('data.token_no', 2)
            ->assertJsonPath('data.token_label', '002');
    }

    public function test_server_ignores_client_prices_and_computes_totals(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $itemId = $this->makeMenuItem($shopId, 450, 280);

        $this->putJson('/api/restaurant/settings', ['settings' => ['tax_percent' => 10, 'service_charge_percent' => 0]])
            ->assertOk();

        $res = $this->postJson('/api/restaurant/orders', [
            'order_type' => 'dine_in',
            'table_label' => 'T1',
            'items' => [['menu_item_id' => $itemId, 'quantity' => 2, 'unit_price' => 1]],
            'total' => 1,
        ])->assertStatus(201);

        $this->assertEquals(900, (float) $res->json('data.subtotal'));
        $this->assertEquals(90, (float) $res->json('data.tax_amount'));
        $this->assertEquals(990, (float) $res->json('data.total'));
        $this->assertEquals(560, (float) $res->json('data.cost_total'));
    }

    public function test_pay_requires_reference_for_qr_methods_and_full_amount(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $itemId = $this->makeMenuItem($shopId, 1000);

        $orderId = $this->postJson('/api/restaurant/orders', [
            'order_type' => 'takeaway',
            'items' => [['menu_item_id' => $itemId, 'quantity' => 1]],
        ])->json('data.id');

        $this->postJson("/api/restaurant/orders/{$orderId}/pay", ['payment' => ['method' => 'easypaisa']])
            ->assertStatus(422);
        $this->postJson("/api/restaurant/orders/{$orderId}/pay", ['payment' => ['method' => 'cash', 'amount_received' => 500]])
            ->assertStatus(422);
        $this->postJson("/api/restaurant/orders/{$orderId}/pay", ['payment' => ['method' => 'cash', 'amount_received' => 1500]])
            ->assertOk()
            ->assertJsonPath('data.status', 'paid');

        $this->assertEquals(500, (float) DB::table('restaurant_orders')->where('id', $orderId)->value('change_amount'));
        // Paying twice is refused
        $this->postJson("/api/restaurant/orders/{$orderId}/pay", ['payment' => ['method' => 'cash']])->assertStatus(422);
    }

    public function test_sold_out_item_and_fractional_qty_are_refused(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $soldOut = $this->makeMenuItem($shopId, 300, 0, ['is_available' => false]);
        $plate = $this->makeMenuItem($shopId, 300);
        $fish = $this->makeMenuItem($shopId, 2800, 0, ['unit' => 'kg', 'allow_decimal_qty' => true]);

        $this->postJson('/api/restaurant/orders', ['order_type' => 'takeaway', 'items' => [['menu_item_id' => $soldOut, 'quantity' => 1]]])
            ->assertStatus(422);
        $this->postJson('/api/restaurant/orders', ['order_type' => 'takeaway', 'items' => [['menu_item_id' => $plate, 'quantity' => 1.5]]])
            ->assertStatus(422);
        $res = $this->postJson('/api/restaurant/orders', ['order_type' => 'takeaway', 'items' => [['menu_item_id' => $fish, 'quantity' => 1.5]]])
            ->assertStatus(201);
        $this->assertEquals(4200, (float) $res->json('data.total'));
    }

    public function test_restaurant_orders_do_not_touch_sales_or_stock(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $itemId = $this->makeMenuItem($shopId, 500);

        $this->postJson('/api/restaurant/orders', [
            'order_type' => 'takeaway',
            'items' => [['menu_item_id' => $itemId, 'quantity' => 1]],
            'payment' => ['method' => 'cash'],
        ])->assertStatus(201);

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_cancel_needs_reason_and_is_excluded_from_summary(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $itemId = $this->makeMenuItem($shopId, 500, 200);

        $keep = $this->postJson('/api/restaurant/orders', [
            'order_type' => 'takeaway', 'items' => [['menu_item_id' => $itemId, 'quantity' => 2]], 'payment' => ['method' => 'cash'],
        ])->json('data.id');
        $void = $this->postJson('/api/restaurant/orders', [
            'order_type' => 'takeaway', 'items' => [['menu_item_id' => $itemId, 'quantity' => 1]], 'payment' => ['method' => 'cash'],
        ])->json('data.id');

        $this->postJson("/api/restaurant/orders/{$void}/cancel", [])->assertStatus(422);
        $this->postJson("/api/restaurant/orders/{$void}/cancel", ['reason' => 'Customer left'])->assertOk();
        $this->assertDatabaseHas('audit_logs', ['entity_type' => 'RestaurantOrder', 'entity_id' => $void, 'action' => 'restaurant_order.cancelled']);

        $sum = $this->getJson('/api/restaurant/reports/summary')->assertOk();
        $this->assertEquals(1, $sum->json('data.totals.orders'));
        $this->assertEquals(1000, (float) $sum->json('data.totals.sales'));
        $this->assertEquals(400, (float) $sum->json('data.totals.food_cost'));
        $this->assertEquals(1, $sum->json('data.cancelled.orders'));
        $this->assertNotNull($keep);
    }

    public function test_udhaar_bill_goes_to_customer_khata_and_cancel_reverses_it(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $itemId = $this->makeMenuItem($shopId, 700);
        $customerId = $this->makeCustomer($shopId);
        $balanceBefore = (float) DB::table('customers')->where('id', $customerId)->value('balance');

        // customer is required
        $this->postJson('/api/restaurant/orders', [
            'order_type' => 'takeaway', 'items' => [['menu_item_id' => $itemId, 'quantity' => 2]],
            'payment' => ['method' => 'credit'],
        ])->assertStatus(422);
        $this->assertDatabaseCount('restaurant_orders', 0);

        $res = $this->postJson('/api/restaurant/orders', [
            'order_type' => 'takeaway', 'items' => [['menu_item_id' => $itemId, 'quantity' => 2]],
            'payment' => ['method' => 'credit', 'customer_id' => $customerId],
        ])->assertStatus(201)->assertJsonPath('data.payment_method', 'credit');

        $saleId = $res->json('data.sale_id');
        $this->assertNotNull($saleId);
        $sale = DB::table('sales')->where('id', $saleId)->first();
        $this->assertEquals(1400, (float) $sale->total);
        $this->assertEquals(1400, (float) $sale->balance);
        $this->assertEquals(0, (float) $sale->paid);
        $this->assertDatabaseCount('sale_items', 0);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertEquals($balanceBefore + 1400, (float) DB::table('customers')->where('id', $customerId)->value('balance'));

        // the mirrored sale cannot be edited or deleted from Customer Receipts
        $this->deleteJson("/api/customer-receipts/{$saleId}")->assertStatus(422);

        // cancelling the restaurant bill reverses the khata
        $orderId = $res->json('data.id');
        $this->postJson("/api/restaurant/orders/{$orderId}/cancel", ['reason' => 'Wrong customer'])->assertOk();
        $this->assertEquals($balanceBefore, (float) DB::table('customers')->where('id', $customerId)->value('balance'));
        $this->assertNotNull(DB::table('sales')->where('id', $saleId)->value('deleted_at'));
    }

    public function test_paid_bill_can_be_reverted_to_unpaid_and_paid_again(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $itemId = $this->makeMenuItem($shopId, 600, 250);
        $customerId = $this->makeCustomer($shopId);
        $balanceBefore = (float) DB::table('customers')->where('id', $customerId)->value('balance');

        // Cash bill paid by mistake -> revert needs a reason, then it is open again
        $cash = $this->postJson('/api/restaurant/orders', [
            'order_type' => 'takeaway', 'items' => [['menu_item_id' => $itemId, 'quantity' => 2]], 'payment' => ['method' => 'cash'],
        ])->assertStatus(201)->json('data.id');

        $this->postJson("/api/restaurant/orders/{$cash}/revert-payment", [])->assertStatus(422);
        $this->postJson("/api/restaurant/orders/{$cash}/revert-payment", ['reason' => 'Paid by mistake'])
            ->assertOk()->assertJsonPath('data.status', 'open')->assertJsonPath('data.payment_method', null);
        $this->assertDatabaseHas('audit_logs', ['entity_type' => 'RestaurantOrder', 'entity_id' => $cash, 'action' => 'restaurant_order.payment_reverted']);

        // an open bill cannot be reverted again
        $this->postJson("/api/restaurant/orders/{$cash}/revert-payment", ['reason' => 'Twice'])->assertStatus(422);

        // it is not counted as a sale while unpaid, and can be paid again
        $this->assertEquals(0, $this->getJson('/api/restaurant/reports/summary')->json('data.totals.orders'));
        $this->postJson("/api/restaurant/orders/{$cash}/pay", ['payment' => ['method' => 'cash']])->assertOk()->assertJsonPath('data.status', 'paid');
        $this->assertEquals(1200, (float) $this->getJson('/api/restaurant/reports/summary')->json('data.totals.sales'));

        // Udhaar bill reverted -> taken off the khata
        $credit = $this->postJson('/api/restaurant/orders', [
            'order_type' => 'takeaway', 'items' => [['menu_item_id' => $itemId, 'quantity' => 1]],
            'payment' => ['method' => 'credit', 'customer_id' => $customerId],
        ])->assertStatus(201);
        $saleId = $credit->json('data.sale_id');
        $this->postJson("/api/restaurant/orders/{$credit->json('data.id')}/revert-payment", ['reason' => 'Wrong customer'])
            ->assertOk()->assertJsonPath('data.sale_id', null);
        $this->assertEquals($balanceBefore, (float) DB::table('customers')->where('id', $customerId)->value('balance'));
        $this->assertNotNull(DB::table('sales')->where('id', $saleId)->value('deleted_at'));
    }

    public function test_item_can_be_sold_by_amount(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $kabab = $this->makeMenuItem($shopId, 650, 300); // whole-number item, Rs 650 each
        $naan = $this->makeMenuItem($shopId, 40, 10);

        // "Give me Rs 200 of chapli kabab" + 2 naan the normal way
        $res = $this->postJson('/api/restaurant/orders', [
            'order_type' => 'takeaway',
            'items' => [
                ['menu_item_id' => $kabab, 'quantity' => 0.308, 'amount' => 200],
                ['menu_item_id' => $naan, 'quantity' => 2],
            ],
        ])->assertStatus(201);

        $line = collect($res->json('data.items'))->firstWhere('menu_item_id', $kabab);
        $this->assertEquals(200, (float) $line['line_total']);        // exactly the amount asked for
        $this->assertEquals(0.308, (float) $line['quantity']);         // 200 / 650
        $this->assertEquals(280, (float) $res->json('data.subtotal')); // 200 + 2 x 40

        // whole-number rule still applies to normal quantity lines
        $this->postJson('/api/restaurant/orders', [
            'order_type' => 'takeaway', 'items' => [['menu_item_id' => $kabab, 'quantity' => 0.5]],
        ])->assertStatus(422);
    }

    public function test_phone_links_or_saves_customer_and_rider_is_kept(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $item = $this->makeMenuItem($shopId, 500);

        // new phone -> customer saved; same number written differently -> same customer
        $a = $this->postJson('/api/restaurant/orders', [
            'order_type' => 'dine_in', 'customer_name' => 'Asad', 'customer_phone' => '0333-1234567',
            'items' => [['menu_item_id' => $item, 'quantity' => 1]],
        ])->assertStatus(201);
        $cid = $a->json('data.customer_id');
        $this->assertNotNull($cid);
        $this->assertDatabaseHas('customers', ['id' => $cid, 'shop_id' => $shopId, 'name' => 'Asad']);

        $b = $this->postJson('/api/restaurant/orders', [
            'order_type' => 'takeaway', 'customer_phone' => '+92 333 1234567',
            'items' => [['menu_item_id' => $item, 'quantity' => 1]],
        ])->assertStatus(201);
        $this->assertEquals($cid, $b->json('data.customer_id'));
        $this->assertEquals(1, DB::table('customers')->where('shop_id', $shopId)->count());

        // rider from staff of type Rider, only on delivery
        $typeId = DB::table('staff_types')->insertGetId(['shop_id' => $shopId, 'name' => 'Rider', 'slug' => 'rider'] + $this->ts());
        $riderId = DB::table('staff_members')->insertGetId(['shop_id' => $shopId, 'staff_type_id' => $typeId, 'name' => 'Bilal', 'is_active' => true] + $this->ts());
        $this->getJson('/api/restaurant/riders')->assertOk()->assertJsonPath('data.0.name', 'Bilal');

        $d = $this->postJson('/api/restaurant/orders', [
            'order_type' => 'delivery', 'rider_id' => $riderId, 'customer_address' => 'Street 1',
            'items' => [['menu_item_id' => $item, 'quantity' => 2]],
            'payment' => ['method' => 'cash'],
        ])->assertStatus(201)->assertJsonPath('data.rider_name', 'Bilal');
        $riders = $this->getJson('/api/restaurant/reports/summary')->json('data.by_rider');
        $this->assertEquals('Bilal', $riders[0]['rider']);
        $this->assertEquals(1000, (float) $riders[0]['cash']);
    }

    public function test_unpaid_order_can_be_deleted_and_restored_but_paid_cannot(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $item = $this->makeMenuItem($shopId, 300);

        $open = $this->postJson('/api/restaurant/orders', ['order_type' => 'takeaway', 'items' => [['menu_item_id' => $item, 'quantity' => 1]]])->json('data.id');
        $paid = $this->postJson('/api/restaurant/orders', ['order_type' => 'takeaway', 'items' => [['menu_item_id' => $item, 'quantity' => 1]], 'payment' => ['method' => 'cash']])->json('data.id');

        $this->deleteJson("/api/restaurant/orders/{$open}", [])->assertStatus(422); // reason required
        $this->deleteJson("/api/restaurant/orders/{$open}", ['reason' => 'Entered twice'])->assertOk();
        $this->deleteJson("/api/restaurant/orders/{$paid}", ['reason' => 'Oops'])->assertStatus(422); // revert first

        $this->assertCount(1, $this->getJson('/api/restaurant/orders')->json('data'));
        $deleted = $this->getJson('/api/restaurant/orders?deleted=1')->assertOk()->json('data');
        $this->assertEquals($open, $deleted[0]['id']);
        $this->assertEquals('Entered twice', $deleted[0]['delete_reason']);

        $this->postJson("/api/restaurant/orders/{$open}/restore")->assertOk();
        $this->assertCount(2, $this->getJson('/api/restaurant/orders')->json('data'));
    }

    public function test_kitchen_flow_off_saves_orders_as_served_and_kot_shows_only_new_items(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $this->putJson('/api/restaurant/settings', ['kitchen_flow' => false])->assertOk();
        $a = $this->makeMenuItem($shopId, 500);
        $b = $this->makeMenuItem($shopId, 100);

        $o = $this->postJson('/api/restaurant/orders', ['order_type' => 'dine_in', 'items' => [['menu_item_id' => $a, 'quantity' => 1]]])
            ->assertStatus(201)->assertJsonPath('data.kitchen_status', 'served');
        $id = $o->json('data.id');
        $this->assertCount(0, $this->getJson('/api/restaurant/kitchen/orders?kitchen_status=pending,ready&all_dates=1')->json('data'));

        // add-on: old item counts as already sent, only the new one is "to make"; order stays served
        $u = $this->putJson("/api/restaurant/orders/{$id}", ['order_type' => 'dine_in', 'items' => [
            ['menu_item_id' => $a, 'quantity' => 1], ['menu_item_id' => $b, 'quantity' => 2],
        ]])->assertOk()->assertJsonPath('data.kitchen_status', 'served')->assertJsonPath('data.kitchen_round', 2);
        $items = collect($u->json('data.items'))->keyBy('menu_item_id');
        $this->assertEquals(1, (float) $items[$a]['done_quantity']);
        $this->assertEquals(0, (float) $items[$b]['done_quantity']);
    }

    public function test_split_and_partial_udhaar_payment(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $item = $this->makeMenuItem($shopId, 1250);

        $id = $this->postJson('/api/restaurant/orders', ['order_type' => 'dine_in', 'items' => [['menu_item_id' => $item, 'quantity' => 2]]])
            ->assertStatus(201)->json('data.id'); // total 2500

        // parts must cover the bill
        $this->postJson("/api/restaurant/orders/{$id}/pay", ['payment' => ['parts' => [['method' => 'cash', 'amount' => 1000]]]])->assertStatus(422);
        // JazzCash needs a reference
        $this->postJson("/api/restaurant/orders/{$id}/pay", ['payment' => ['parts' => [
            ['method' => 'cash', 'amount' => 1000], ['method' => 'jazzcash', 'amount' => 1500],
        ]]])->assertStatus(422);

        // cash 1000 (customer hands 1100) + JazzCash 500 + rest (1000) on udhaar for a new phone number
        $paid = $this->postJson("/api/restaurant/orders/{$id}/pay", ['payment' => [
            'parts' => [
                ['method' => 'cash', 'amount' => 1000],
                ['method' => 'jazzcash', 'amount' => 500, 'reference' => 'TID123'],
                ['method' => 'credit', 'amount' => 1000],
            ],
            'amount_received' => 1100,
            'customer_phone' => '0345-7654321', 'customer_name' => 'Kamran',
        ]])->assertOk();

        $paid->assertJsonPath('data.status', 'paid')->assertJsonPath('data.payment_method', 'split');
        $this->assertEquals(1500, (float) $paid->json('data.paid_amount'));
        $this->assertEquals(100, (float) $paid->json('data.change_amount'));
        $this->assertCount(3, $paid->json('data.payments'));

        // udhaar part on the new customer's khata
        $customer = DB::table('customers')->where('shop_id', $shopId)->where('name', 'Kamran')->first();
        $this->assertNotNull($customer);
        $this->assertEquals(1000, (float) $customer->balance);
        $sale = DB::table('sales')->where('id', $paid->json('data.sale_id'))->first();
        $this->assertEquals(1000, (float) $sale->total);
        $khata = collect($this->getJson('/api/restaurant/orders?khata=1')->json('data'))->firstWhere('id', $id);
        $this->assertEquals(1000, (float) $khata['khata_balance']);

        // reports: each part under its own method; drawer counts only the cash part
        $sum = $this->getJson('/api/restaurant/reports/summary')->assertOk();
        $by = collect($sum->json('data.by_payment_method'))->pluck('amount', 'payment_method');
        $this->assertEquals(1000, (float) $by['cash']);
        $this->assertEquals(500, (float) $by['jazzcash']);
        $this->assertEquals(1000, (float) $by['credit']);
        $this->assertEquals(2500, (float) $sum->json('data.totals.sales'));
        $this->assertEquals(1000, (float) $sum->json('data.drawer.cash_sales'));

        // revert removes the lines and the udhaar
        $this->postJson("/api/restaurant/orders/{$id}/revert-payment", ['reason' => 'Wrong split'])->assertOk()->assertJsonCount(0, 'data.payments');
        $this->assertEquals(0, (float) DB::table('customers')->where('id', $customer->id)->value('balance'));
    }

    public function test_several_bills_paid_in_one_go_with_split_and_udhaar(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $item = $this->makeMenuItem($shopId, 500);
        $a = $this->postJson('/api/restaurant/orders', ['order_type' => 'dine_in', 'items' => [['menu_item_id' => $item, 'quantity' => 2]]])->json('data.id'); // 1000
        $b = $this->postJson('/api/restaurant/orders', ['order_type' => 'dine_in', 'items' => [['menu_item_id' => $item, 'quantity' => 3]]])->json('data.id'); // 1500

        // short of the 2500 total
        $this->postJson('/api/restaurant/orders/pay-many', ['ids' => [$a, $b], 'payment' => ['parts' => [['method' => 'cash', 'amount' => 2000]]]])->assertStatus(422);

        // cash 1800 (hands 2000) + 700 udhaar
        $r = $this->postJson('/api/restaurant/orders/pay-many', ['ids' => [$a, $b], 'payment' => [
            'parts' => [['method' => 'cash', 'amount' => 1800], ['method' => 'credit', 'amount' => 700]],
            'amount_received' => 2000, 'customer_phone' => '0333-1112223', 'customer_name' => 'Table 5',
        ]])->assertOk();
        $byId = collect($r->json('data'))->keyBy('id');
        $this->assertEquals('paid', $byId[$a]['status']);
        $this->assertEquals('cash', $byId[$a]['payment_method']); // first bill fully from cash
        $this->assertEquals('split', $byId[$b]['payment_method']); // 800 cash + 700 udhaar
        $this->assertEquals(800, (float) $byId[$b]['paid_amount']);
        $this->assertEquals(200, (float) $byId[$b]['change_amount']);
        $this->assertEquals(700, (float) DB::table('customers')->where('shop_id', $shopId)->where('name', 'Table 5')->value('balance'));

        // already paid now
        $this->postJson('/api/restaurant/orders/pay-many', ['ids' => [$a], 'payment' => ['method' => 'cash']])->assertStatus(422);

        // the split udhaar bill can be reverted
        $this->postJson("/api/restaurant/orders/{$b}/revert-payment", ['reason' => 'Test revert'])->assertOk();
        $this->assertEquals(0, (float) DB::table('customers')->where('shop_id', $shopId)->where('name', 'Table 5')->value('balance'));
    }

    public function test_kitchen_station_gets_own_token_and_items(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $fish = $this->makeMenuItem($shopId, 1200);
        $rice = $this->makeMenuItem($shopId, 300);
        $this->putJson('/api/restaurant/settings', ['kitchen_stations' => [
            ['name' => 'Fish counter', 'token_prefix' => 'F', 'item_ids' => [$fish], 'category_ids' => []],
        ]])->assertOk();

        $o1 = $this->postJson('/api/restaurant/orders', ['order_type' => 'dine_in', 'items' => [
            ['menu_item_id' => $fish, 'quantity' => 1], ['menu_item_id' => $rice, 'quantity' => 2],
        ]])->assertStatus(201);
        $items = collect($o1->json('data.items'))->keyBy('menu_item_id');
        $this->assertEquals('fish-counter', $items[$fish]['station']);
        $this->assertNull($items[$rice]['station']);
        $this->assertEquals('F-001', $o1->json('data.station_tokens.fish-counter'));

        // next fish order gets the next fish token; rice-only orders get none
        $o2 = $this->postJson('/api/restaurant/orders', ['order_type' => 'takeaway', 'items' => [['menu_item_id' => $fish, 'quantity' => 1]]])->assertStatus(201);
        $this->assertEquals('F-002', $o2->json('data.station_tokens.fish-counter'));
        $o3 = $this->postJson('/api/restaurant/orders', ['order_type' => 'takeaway', 'items' => [['menu_item_id' => $rice, 'quantity' => 1]]])->assertStatus(201);
        $this->assertEmpty($o3->json('data.station_tokens'));

        // add-on keeps the same fish token
        $id = $o1->json('data.id');
        $u = $this->putJson("/api/restaurant/orders/{$id}", ['order_type' => 'dine_in', 'items' => [
            ['menu_item_id' => $fish, 'quantity' => 2], ['menu_item_id' => $rice, 'quantity' => 2],
        ]])->assertOk();
        $this->assertEquals('F-001', $u->json('data.station_tokens.fish-counter'));

        // kitchen screen of the fish counter
        $this->assertCount(2, $this->getJson('/api/restaurant/kitchen/orders?station=fish-counter&kitchen_status=pending,ready&all_dates=1')->json('data'));
    }

    public function test_unpaid_order_saves_and_running_order_can_be_edited_then_paid(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $itemId = $this->makeMenuItem($shopId, 500);

        // no payment at all: a running order (this failed with "payment.method is required")
        $o = $this->postJson('/api/restaurant/orders', ['order_type' => 'dine_in', 'table_label' => 'T1', 'items' => [['menu_item_id' => $itemId, 'quantity' => 1]]])
            ->assertStatus(201);
        $this->assertEquals('open', $o->json('data.status'));
        $id = $o->json('data.id');

        // add an item (no payment), then pay with one method
        $this->putJson("/api/restaurant/orders/{$id}", ['order_type' => 'dine_in', 'table_label' => 'T1', 'items' => [['menu_item_id' => $itemId, 'quantity' => 2]]])->assertOk();
        $paid = $this->postJson("/api/restaurant/orders/{$id}/pay", ['payment' => ['method' => 'cash', 'amount_received' => 1000]])->assertOk();
        $this->assertEquals('paid', $paid->json('data.status'));
    }

    public function test_udhaar_customer_is_saved_and_searchable(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $itemId = $this->makeMenuItem($shopId, 500);
        $o = $this->postJson('/api/restaurant/orders', ['order_type' => 'takeaway', 'items' => [['menu_item_id' => $itemId, 'quantity' => 2]]])->assertStatus(201);
        $total = (float) $o->json('data.total');

        // part cash, part udhaar: the new phone is saved as a customer and linked
        $this->postJson('/api/restaurant/orders/' . $o->json('data.id') . '/pay', ['payment' => [
            'parts' => [['method' => 'cash', 'amount' => $total - 200], ['method' => 'credit', 'amount' => 200]],
            'customer_phone' => '0300-1234567', 'customer_name' => 'Asad Khan',
        ]])->assertOk();
        $customer = \App\Models\Customer::where('shop_id', $shopId)->where('name', 'Asad Khan')->first();
        $this->assertNotNull($customer);
        $this->assertEquals($customer->id, \App\Models\Restaurant\Order::find($o->json('data.id'))->customer_id);

        // search by part of the number (without the dash) and by name
        $this->assertEquals('Asad Khan', $this->getJson('/api/restaurant/customers/search?q=3001234')->json('data.0.name'));
        $this->assertEquals('Asad Khan', $this->getJson('/api/restaurant/customers/search?q=asad')->json('data.0.name'));
    }

    public function test_dashboard_returns_today_figures(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $itemId = $this->makeMenuItem($shopId, 500, 200);

        $this->postJson('/api/restaurant/orders', [
            'order_type' => 'takeaway', 'items' => [['menu_item_id' => $itemId, 'quantity' => 2]], 'payment' => ['method' => 'cash'],
        ])->assertStatus(201);
        $this->postJson('/api/restaurant/orders', [
            'order_type' => 'dine_in', 'table_label' => 'T3', 'items' => [['menu_item_id' => $itemId, 'quantity' => 1]],
        ])->assertStatus(201);

        $d = $this->getJson('/api/restaurant/dashboard')->assertOk();
        $this->assertTrue($d->json('data.can_see_money'));
        $this->assertEquals(1000, (float) $d->json('data.money.sales'));
        $this->assertEquals(600, (float) $d->json('data.money.profit'));
        $this->assertSame(1, $d->json('data.running.count'));
        $this->assertSame(['T3'], $d->json('data.running.tables_busy'));
        $this->assertCount(7, $d->json('data.last7'));
    }

    public function test_items_added_after_ready_go_back_to_kitchen_with_finished_items_marked(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $karahi = $this->makeMenuItem($shopId, 1300);
        $naan = $this->makeMenuItem($shopId, 50);

        $id = $this->postJson('/api/restaurant/orders', [
            'order_type' => 'dine_in', 'table_label' => 'T1',
            'items' => [['menu_item_id' => $karahi, 'quantity' => 1], ['menu_item_id' => $naan, 'quantity' => 2]],
        ])->assertStatus(201)->json('data.id');

        $this->postJson("/api/restaurant/orders/{$id}/kitchen-status", ['kitchen_status' => 'ready'])->assertOk();
        $this->getJson('/api/restaurant/kitchen/ready-feed?since=' . urlencode(now()->subMinute()->toIso8601String()))
            ->assertOk()->assertJsonPath('data.ready.0.id', $id);

        // Cashier adds 2 more naan to the same bill
        $this->putJson("/api/restaurant/orders/{$id}", [
            'order_type' => 'dine_in', 'table_label' => 'T1',
            'items' => [['menu_item_id' => $karahi, 'quantity' => 1], ['menu_item_id' => $naan, 'quantity' => 4]],
        ])->assertOk()
            ->assertJsonPath('data.kitchen_status', 'pending')
            ->assertJsonPath('data.kitchen_round', 2);

        $items = DB::table('restaurant_order_items')->where('order_id', $id)->get()->keyBy('menu_item_id');
        $this->assertEquals(1, (float) $items[$karahi]->done_quantity); // finished before
        $this->assertEquals(2, (float) $items[$naan]->done_quantity);   // 2 of 4 finished, 2 new
    }

    public function test_drawer_cash_subtracts_drawer_expenses_and_business_report_loads(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $itemId = $this->makeMenuItem($shopId, 1000, 400);

        $this->postJson('/api/restaurant/orders', [
            'order_type' => 'takeaway', 'items' => [['menu_item_id' => $itemId, 'quantity' => 3]], 'payment' => ['method' => 'cash'],
        ])->assertStatus(201);
        $this->postJson('/api/restaurant/orders', [
            'order_type' => 'takeaway', 'items' => [['menu_item_id' => $itemId, 'quantity' => 1]], 'payment' => ['method' => 'easypaisa', 'reference' => 'TID1'],
        ])->assertStatus(201);

        DB::table('expenses')->insert([
            'shop_id' => $shopId, 'user_id' => DB::table('users')->value('id'), 'name' => 'Sabzi', 'category' => 'Kitchen', 'amount' => 700,
            'expense_date' => now()->toDateString(), 'payment_method' => 'drawer_cash', 'status' => 'paid',
        ] + $this->ts());
        DB::table('expenses')->insert([
            'shop_id' => $shopId, 'user_id' => DB::table('users')->value('id'), 'name' => 'Rent', 'category' => 'Rent', 'amount' => 5000,
            'expense_date' => now()->toDateString(), 'payment_method' => 'bank_transfer', 'status' => 'paid',
        ] + $this->ts());

        $d = $this->getJson('/api/restaurant/reports/drawer')->assertOk();
        $this->assertEquals(3000, (float) $d->json('data.cash_sales'));
        $this->assertEquals(700, (float) $d->json('data.drawer_expenses'));
        $this->assertEquals(2300, (float) $d->json('data.expected_in_drawer'));

        $b = $this->getJson('/api/restaurant/reports/business')->assertOk();
        $this->assertEquals(4000, (float) $b->json('data.summary.totals.sales'));
        $this->assertEquals(2300, (float) $b->json('data.drawer.expected_in_drawer'));
        // 4000 sales - 1600 food cost - 5700 expenses
        $this->assertEquals(-3300, (float) $b->json('data.summary.totals.net_profit'));

        // expenses grouped by category (works with ONLY_FULL_GROUP_BY) and by day; previous period for comparison
        $cats = collect($b->json('data.summary.expenses_by_category'))->pluck('amount', 'category');
        $this->assertEquals(700, (float) $cats['Kitchen']);
        $this->assertEquals(5000, (float) $cats['Rent']);
        $this->assertEquals(5700, (float) $b->json('data.summary.expenses_by_day.' . now()->toDateString()));
        $this->assertNotNull($b->json('data.summary.previous.totals'));

        $today = now()->toDateString();
        $sum = $this->getJson("/api/restaurant/reports/summary?from={$today}&to={$today}")->assertOk();
        $this->assertEquals(now()->subDay()->toDateString(), $sum->json('data.previous.from'));
        $this->assertEquals(0, (int) $sum->json('data.previous.totals.orders'));
    }

    public function test_udhaar_received_in_customer_receipts_is_no_longer_due(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $itemId = $this->makeMenuItem($shopId, 1000);
        $customerId = $this->makeCustomer($shopId);

        $order = $this->postJson('/api/restaurant/orders', [
            'order_type' => 'takeaway', 'items' => [['menu_item_id' => $itemId, 'quantity' => 1]],
            'payment' => ['method' => 'credit', 'customer_id' => $customerId],
        ])->assertStatus(201)->json('data');

        $this->assertEquals(1000, (float) $this->getJson('/api/restaurant/dashboard')->json('data.money.udhaar_outstanding'));

        // Part payment, then the rest (existing Customer Receipts endpoints)
        $this->postJson('/api/customer-receipts/partial-pay', ['receiptPayments' => [['receiptId' => $order['sale_id'], 'amount' => 400]], 'paymentMethod' => 'cash'])->assertOk();
        $row = collect($this->getJson('/api/restaurant/orders?khata=1&all_dates=1')->json('data'))->firstWhere('id', $order['id']);
        $this->assertEquals(600, (float) $row['khata_balance']);

        $this->postJson('/api/customer-receipts/pay', ['receiptIds' => [$order['sale_id']], 'paymentMethod' => 'cash'])->assertOk();
        $this->assertCount(0, $this->getJson('/api/restaurant/orders?khata=1&all_dates=1')->json('data'));
        $this->assertEquals(0, (float) $this->getJson('/api/restaurant/dashboard')->json('data.money.udhaar_outstanding'));
        $this->assertEquals(0, (float) $this->getJson('/api/restaurant/reports/business')->json('data.udhaar.outstanding'));
    }

    public function test_received_udhaar_can_be_undone_and_bill_reverted_from_orders(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $itemId = $this->makeMenuItem($shopId, 1000);
        $customerId = $this->makeCustomer($shopId);
        $order = $this->postJson('/api/restaurant/orders', [
            'order_type' => 'takeaway', 'items' => [['menu_item_id' => $itemId, 'quantity' => 1]],
            'payment' => ['parts' => [['method' => 'cash', 'amount' => 200], ['method' => 'credit', 'amount' => 800]], 'customer_id' => $customerId],
        ])->assertStatus(201)->json('data');
        $balance = fn () => (float) DB::table('customers')->where('id', $customerId)->value('balance');
        $start = $balance();

        // 300 received on the udhaar (Orders > Receive udhaar uses these endpoints)
        $this->postJson('/api/customer-receipts/partial-pay', ['receiptPayments' => [['receiptId' => $order['sale_id'], 'amount' => 300]], 'paymentMethod' => 'cash'])->assertOk();
        $this->assertEquals($start - 300, $balance());

        // revert without the tick is refused and says how much was received
        $msg = $this->postJson("/api/restaurant/orders/{$order['id']}/revert-payment", ['reason' => 'Wrong bill'])->assertStatus(422)->json('message');
        $this->assertStringContainsString('300', $msg);

        // undo the receipt only: back on the khata, bill stays paid on udhaar
        $this->postJson("/api/restaurant/orders/{$order['id']}/undo-received", ['reason' => 'Entered twice'])->assertOk();
        $this->assertEquals($start, $balance());
        $row = collect($this->getJson('/api/restaurant/orders?khata=1&all_dates=1')->json('data'))->firstWhere('id', $order['id']);
        $this->assertEquals(800, (float) $row['khata_balance']);

        // receive again, then revert with the tick: receipt and udhaar both gone
        $this->postJson('/api/customer-receipts/partial-pay', ['receiptPayments' => [['receiptId' => $order['sale_id'], 'amount' => 100]], 'paymentMethod' => 'cash'])->assertOk();
        $this->postJson("/api/restaurant/orders/{$order['id']}/revert-payment", ['reason' => 'Wrong bill', 'undo_received' => true])
            ->assertOk()->assertJsonPath('data.status', 'open');
        $this->assertEquals($start - 800, $balance());
    }

    public function test_payment_history_shows_who_paid_collected_and_reverted(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $itemId = $this->makeMenuItem($shopId, 1000);
        $customerId = $this->makeCustomer($shopId);

        $cash = $this->postJson('/api/restaurant/orders', ['order_type' => 'takeaway', 'items' => [['menu_item_id' => $itemId, 'quantity' => 1]], 'payment' => ['method' => 'cash']])->json('data');
        $credit = $this->postJson('/api/restaurant/orders', [
            'order_type' => 'takeaway', 'items' => [['menu_item_id' => $itemId, 'quantity' => 1]],
            'payment' => ['parts' => [['method' => 'cash', 'amount' => 400], ['method' => 'credit', 'amount' => 600]], 'customer_id' => $customerId],
        ])->json('data');
        $this->postJson('/api/customer-receipts/partial-pay', ['receiptPayments' => [['receiptId' => $credit['sale_id'], 'amount' => 250]], 'paymentMethod' => 'cash'])->assertOk();
        $this->postJson("/api/restaurant/orders/{$cash['id']}/revert-payment", ['reason' => 'Paid by mistake'])->assertOk();

        $h = $this->getJson('/api/restaurant/payment-history')->assertOk();
        $types = collect($h->json('data.events'))->countBy('type');
        $this->assertEquals(2, $types['paid']);
        $this->assertEquals(1, $types['udhaar_collected']);
        $this->assertEquals(1, $types['reverted']);
        $this->assertEquals(1400, (float) $h->json('data.totals.received')); // 1000 cash + 400 cash part
        $this->assertEquals(600, (float) $h->json('data.totals.udhaar_given'));
        $this->assertEquals(250, (float) $h->json('data.totals.udhaar_collected'));
        $reverted = collect($h->json('data.events'))->firstWhere('type', 'reverted');
        $this->assertEquals('Paid by mistake', $reverted['note']);
        $this->assertNotEquals('—', $reverted['by']);
        $this->assertCount(1, $this->getJson('/api/restaurant/payment-history?type=udhaar_collected')->json('data.events'));
    }

    public function test_udhaar_can_be_received_in_part_over_several_bills_oldest_first(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $itemId = $this->makeMenuItem($shopId, 600);
        $customerId = $this->makeCustomer($shopId);
        $onKhata = fn ($qty) => $this->postJson('/api/restaurant/orders', [
            'order_type' => 'takeaway', 'items' => [['menu_item_id' => $itemId, 'quantity' => $qty]],
            'payment' => ['method' => 'credit', 'customer_id' => $customerId],
        ])->assertStatus(201)->json('data');
        $a = $onKhata(1); // 600
        $b = $onKhata(2); // 1200
        $balance = fn () => (float) DB::table('customers')->where('id', $customerId)->value('balance');
        $start = $balance();

        // more than due is refused
        $this->postJson('/api/restaurant/khata/receive', ['order_ids' => [$a['id'], $b['id']], 'amount' => 5000, 'method' => 'cash'])->assertStatus(422);

        // part payment of 800: bill A (oldest) fully settled, 200 goes to bill B
        $r = $this->postJson('/api/restaurant/khata/receive', ['order_ids' => [$b['id'], $a['id']], 'amount' => 800, 'method' => 'cash'])->assertOk();
        $this->assertEquals(1000, (float) $r->json('data.still_due'));
        $this->assertEquals(600, (float) DB::table('sales')->where('id', $a['sale_id'])->value('paid'));
        $this->assertEquals(200, (float) DB::table('sales')->where('id', $b['sale_id'])->value('paid'));
        $this->assertEquals($start - 800, $balance());

        // the rest later
        $r2 = $this->postJson('/api/restaurant/khata/receive', ['order_ids' => [$b['id']], 'amount' => 1000, 'method' => 'jazzcash'])->assertOk();
        $this->assertEquals(0, (float) $r2->json('data.still_due'));
        $this->assertEquals($start - 1800, $balance());

        // it shows in the payment history as udhaar collected (one line per bill: 600 + 200, then 1000)
        $this->assertCount(3, $this->getJson('/api/restaurant/payment-history?type=udhaar_collected')->json('data.events'));
    }

    public function test_service_charge_and_delivery_fee_can_be_typed_on_an_order(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $itemId = $this->makeMenuItem($shopId, 1000);
        $this->putJson('/api/restaurant/settings', ['service_charge_percent' => 10, 'delivery_fee' => 150, 'tax_percent' => 0])->assertOk();

        // from Settings: 10% service, Rs 150 delivery
        $dine = $this->postJson('/api/restaurant/orders', ['order_type' => 'dine_in', 'items' => [['menu_item_id' => $itemId, 'quantity' => 1]]])->json('data');
        $this->assertEquals(100, (float) $dine['service_charge_amount']);
        $this->assertEquals(1100, (float) $dine['total']);

        // typed on the order
        $dine2 = $this->postJson('/api/restaurant/orders', ['order_type' => 'dine_in', 'service_charge_amount' => 50, 'items' => [['menu_item_id' => $itemId, 'quantity' => 1]]])->json('data');
        $this->assertEquals(50, (float) $dine2['service_charge_amount']);
        $this->assertEquals(1050, (float) $dine2['total']);

        $del = $this->postJson('/api/restaurant/orders', ['order_type' => 'delivery', 'delivery_fee' => 0, 'items' => [['menu_item_id' => $itemId, 'quantity' => 1]]])->json('data');
        $this->assertEquals(0, (float) $del['delivery_fee']);
        $this->assertEquals(1000, (float) $del['total']);

        $del2 = $this->postJson('/api/restaurant/orders', ['order_type' => 'delivery', 'items' => [['menu_item_id' => $itemId, 'quantity' => 1]]])->json('data');
        $this->assertEquals(150, (float) $del2['delivery_fee']);
    }
}
