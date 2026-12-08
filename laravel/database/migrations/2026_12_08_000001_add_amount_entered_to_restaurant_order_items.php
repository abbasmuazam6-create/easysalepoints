<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Sell by amount": the cashier types Rs 200 and the quantity is worked out (200 / price).
 * amount_entered keeps the typed amount so the bill shows exactly Rs 200. Additive, nullable.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('restaurant_order_items') && !Schema::hasColumn('restaurant_order_items', 'amount_entered')) {
            Schema::table('restaurant_order_items', function (Blueprint $table) {
                $table->decimal('amount_entered', 12, 2)->nullable()->after('line_total');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('restaurant_order_items', 'amount_entered')) {
            Schema::table('restaurant_order_items', function (Blueprint $table) {
                $table->dropColumn('amount_entered');
            });
        }
    }
};
