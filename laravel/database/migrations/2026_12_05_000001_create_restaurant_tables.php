<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Restaurant module - ADDITIVE ONLY.
 *
 * Creates new tables used only by shops whose shop type is "restaurant".
 * No existing table or column is created, altered or touched here, so
 * Feed & Fodder and Auto Parts shops are unaffected.
 *
 * Rollback: php artisan migrate:rollback --step=1 (drops only these new tables).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurant_menu_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('name_ur')->nullable();
            $table->string('color', 20)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['shop_id', 'is_active']);
        });

        Schema::create('restaurant_menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()
                ->constrained('restaurant_menu_categories')->nullOnDelete();
            $table->string('name');
            $table->string('name_ur')->nullable();
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->decimal('cost_price', 12, 2)->nullable();
            // "plate", "kg", "piece", "half", ... free text, configurable per item
            $table->string('unit', 30)->default('plate');
            // true for items sold by weight (e.g. fish by kg) -> decimal quantities
            $table->boolean('allow_decimal_qty')->default(false);
            $table->string('image')->nullable();
            $table->string('kitchen_station', 50)->nullable();
            $table->boolean('is_available')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['shop_id', 'category_id']);
            $table->index(['shop_id', 'is_available']);
        });

        Schema::create('restaurant_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('order_no', 40);
            $table->date('business_date');
            $table->unsignedInteger('token_no');
            $table->string('token_label', 30);
            $table->string('source', 20)->default('pos');          // pos, phone, web, app, qr
            $table->string('order_type', 20)->default('dine_in');  // dine_in, takeaway, delivery
            $table->string('table_label', 50)->nullable();
            $table->string('customer_name')->nullable();
            $table->string('customer_phone', 30)->nullable();
            $table->string('customer_address')->nullable();
            // Udhaar (khata): the customer, and the mirrored row in `sales` that makes the
            // bill appear in the existing Customer Receipts / ledger screens.
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained('sales')->nullOnDelete();
            $table->string('status', 20)->default('open');          // open, paid, cancelled
            $table->string('kitchen_status', 20)->default('pending'); // pending, ready, served
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('service_charge_percent', 5, 2)->default(0);
            $table->decimal('service_charge_amount', 12, 2)->default(0);
            $table->decimal('tax_percent', 5, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('delivery_fee', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->decimal('cost_total', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('change_amount', 12, 2)->default(0);
            $table->string('payment_method', 40)->nullable();
            $table->string('payment_reference', 100)->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->unsignedInteger('receipt_print_count')->default(0);
            $table->unsignedInteger('kot_print_count')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['shop_id', 'order_no']);
            $table->index(['shop_id', 'business_date', 'status']);
            $table->index(['shop_id', 'kitchen_status']);
        });

        Schema::create('restaurant_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('restaurant_orders')->cascadeOnDelete();
            $table->foreignId('menu_item_id')->nullable()
                ->constrained('restaurant_menu_items')->nullOnDelete();
            // Snapshot at sale time: later menu edits never change old bills or reports
            $table->string('name');
            $table->string('name_ur')->nullable();
            $table->string('unit', 30)->nullable();
            $table->decimal('unit_price', 12, 2);
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->decimal('quantity', 10, 3);
            $table->decimal('line_total', 12, 2);
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        // Atomic daily token counter (one row per shop per day)
        Schema::create('restaurant_token_counters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->date('counter_date');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['shop_id', 'counter_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_token_counters');
        Schema::dropIfExists('restaurant_order_items');
        Schema::dropIfExists('restaurant_orders');
        Schema::dropIfExists('restaurant_menu_items');
        Schema::dropIfExists('restaurant_menu_categories');
    }
};
