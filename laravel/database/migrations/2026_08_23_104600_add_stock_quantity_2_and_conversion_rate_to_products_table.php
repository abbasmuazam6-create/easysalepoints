<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('stock_quantity_2', 15, 2)->default(0)->nullable()->after('stock_quantity');
            $table->decimal('conversion_rate', 10, 2)->default(40)->nullable()->after('stock_quantity_2');
        });
    }

    public function down()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('stock_quantity_2');
            $table->dropColumn('conversion_rate');
        });
    }
};