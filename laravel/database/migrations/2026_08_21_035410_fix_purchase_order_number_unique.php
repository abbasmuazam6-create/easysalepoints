<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // ✅ Drop the existing unique constraint
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropUnique(['purchase_order_number']);
        });

        // ✅ Add composite unique constraint (shop_id + purchase_order_number)
        Schema::table('purchases', function (Blueprint $table) {
            $table->unique(['shop_id', 'purchase_order_number']);
        });
    }

    public function down()
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropUnique(['shop_id', 'purchase_order_number']);
            $table->unique('purchase_order_number');
        });
    }
};