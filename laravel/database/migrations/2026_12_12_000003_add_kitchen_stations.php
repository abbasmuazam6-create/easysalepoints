<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kitchen stations (e.g. Fish counter) with their own KOT and their own daily token numbers.
 * Additive: a station on each order line, the station tokens of an order, and a token counter per station.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('restaurant_order_items', 'station')) {
            Schema::table('restaurant_order_items', function (Blueprint $table) {
                $table->string('station', 40)->nullable(); // null = main kitchen
            });
        }
        if (!Schema::hasColumn('restaurant_orders', 'station_tokens')) {
            Schema::table('restaurant_orders', function (Blueprint $table) {
                $table->json('station_tokens')->nullable(); // {"fish": "F-012"}
            });
        }
        if (!Schema::hasTable('restaurant_station_token_counters')) {
            Schema::create('restaurant_station_token_counters', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
                $table->string('station', 40);
                $table->date('counter_date');
                $table->unsignedInteger('last_number')->default(0);
                $table->timestamps();
                $table->unique(['shop_id', 'station', 'counter_date'], 'rstc_shop_station_date_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_station_token_counters');
        if (Schema::hasColumn('restaurant_orders', 'station_tokens')) {
            Schema::table('restaurant_orders', fn (Blueprint $t) => $t->dropColumn('station_tokens'));
        }
        if (Schema::hasColumn('restaurant_order_items', 'station')) {
            Schema::table('restaurant_order_items', fn (Blueprint $t) => $t->dropColumn('station'));
        }
    }
};
