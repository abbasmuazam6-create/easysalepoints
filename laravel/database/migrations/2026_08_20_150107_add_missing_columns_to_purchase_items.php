<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            // ✅ Add missing columns
            if (!Schema::hasColumn('purchase_items', 'shop_id')) {
                $table->unsignedBigInteger('shop_id')->after('id')->nullable();
            }
            if (!Schema::hasColumn('purchase_items', 'location_id')) {
                $table->unsignedBigInteger('location_id')->after('product_id')->nullable();
            }
            if (!Schema::hasColumn('purchase_items', 'cost_price')) {
                $table->decimal('cost_price', 15, 2)->after('quantity')->default(0);
            }
            if (!Schema::hasColumn('purchase_items', 'unit_price')) {
                $table->decimal('unit_price', 15, 2)->after('cost_price')->default(0);
            }
            if (!Schema::hasColumn('purchase_items', 'deleted_at')) {
                $table->softDeletes();
            }
        });
    }

    public function down()
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropColumn(['shop_id', 'location_id', 'cost_price', 'unit_price', 'deleted_at']);
        });
    }
};