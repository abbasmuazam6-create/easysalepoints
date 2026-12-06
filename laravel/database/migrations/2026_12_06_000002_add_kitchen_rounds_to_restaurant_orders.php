<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kitchen add-ons - ADDITIVE ONLY (restaurant tables only).
 * done_quantity: how much of a line the kitchen already finished, so when the cashier adds
 * items to a ready order, the kitchen sees the same order again with finished items marked.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurant_order_items', function (Blueprint $table) {
            $table->decimal('done_quantity', 10, 3)->default(0)->after('quantity');
        });
        Schema::table('restaurant_orders', function (Blueprint $table) {
            $table->unsignedSmallInteger('kitchen_round')->default(1)->after('kitchen_status');
        });
    }

    public function down(): void
    {
        Schema::table('restaurant_order_items', fn (Blueprint $t) => $t->dropColumn('done_quantity'));
        Schema::table('restaurant_orders', fn (Blueprint $t) => $t->dropColumn('kitchen_round'));
    }
};
