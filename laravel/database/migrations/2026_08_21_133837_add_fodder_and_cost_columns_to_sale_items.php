<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('sale_items', function (Blueprint $table) {
            // ✅ Cost price (FIFO)
            $table->decimal('cost_price', 15, 2)->default(0)->after('unit_price');
            
            // ✅ Location and stock movement (FIFO)
            $table->unsignedBigInteger('location_id')->nullable()->after('product_id');
            $table->unsignedBigInteger('stock_movement_id')->nullable()->after('location_id');
            
            // ✅ Feed & Fodder fields
            $table->decimal('quantity_1', 15, 2)->default(0)->after('quantity');
            $table->decimal('quantity_2', 15, 2)->default(0)->after('quantity_1');
            $table->string('unit_1')->nullable()->after('quantity_2');
            $table->string('unit_2')->nullable()->after('unit_1');
            
            // ✅ Line total (to avoid confusion with total column)
            $table->decimal('line_total', 15, 2)->default(0)->after('total');
            
            // ✅ Foreign keys
            $table->foreign('location_id')->references('id')->on('locations')->onDelete('set null');
            $table->foreign('stock_movement_id')->references('id')->on('stock_movements')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropForeign(['location_id']);
            $table->dropForeign(['stock_movement_id']);
            
            $table->dropColumn([
                'cost_price',
                'location_id',
                'stock_movement_id',
                'quantity_1',
                'quantity_2',
                'unit_1',
                'unit_2',
                'line_total',
            ]);
        });
    }
};