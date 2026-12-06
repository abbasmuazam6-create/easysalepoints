<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * General Inventory module (raw stock, stock-in through supplier bills, usage, wastage,
 * recipes) - ADDITIVE ONLY. Inventory items are normal `products` rows (flag in
 * products.metadata), so supplier bills are normal `purchases` rows and the existing
 * Purchases / Suppliers pay screens keep working. Decimal quantities live in the new
 * inventory_movements ledger and in products.stock_quantity (already DECIMAL 15,3).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            // opening, stock_in, usage, wastage, adjustment, recipe, recipe_reversal, stock_in_reversal
            $table->string('type', 30);
            $table->decimal('quantity', 15, 3);            // + in, - out
            $table->decimal('unit_cost', 15, 4)->default(0);
            $table->decimal('stock_after', 15, 3)->default(0);
            $table->foreignId('purchase_id')->nullable()->constrained('purchases')->nullOnDelete();
            $table->string('reference_type', 60)->nullable(); // e.g. restaurant_order
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('reason', 100)->nullable();         // wastage reason (spoiled, burnt, ...)
            $table->string('notes')->nullable();
            $table->date('date');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['shop_id', 'product_id']);
            $table->index(['shop_id', 'type', 'date']);
            $table->index(['reference_type', 'reference_id']);
            $table->index('purchase_id');
        });

        // Recipe / bill of materials: which stock items one unit of something uses.
        // Polymorphic owner so any module can have recipes (restaurant menu item today).
        Schema::create('inventory_recipe_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('owner_type', 60);                // e.g. restaurant_menu_item
            $table->unsignedBigInteger('owner_id');
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->decimal('quantity', 15, 3);              // per 1 unit sold, in the item's stock unit
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index(['shop_id', 'owner_type', 'owner_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_recipe_lines');
        Schema::dropIfExists('inventory_movements');
    }
};
