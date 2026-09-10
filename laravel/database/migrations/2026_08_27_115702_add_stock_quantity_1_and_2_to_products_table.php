<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // ✅ Add stock_quantity_1 (Bags, Bales, etc.)
            if (!Schema::hasColumn('products', 'stock_quantity_1')) {
                $table->integer('stock_quantity_1')->default(0)->after('stock_quantity');
            }
            
            // ✅ Add stock_quantity_2 (KG)
            if (!Schema::hasColumn('products', 'stock_quantity_2')) {
                $table->decimal('stock_quantity_2', 15, 2)->default(0)->after('stock_quantity_1');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'stock_quantity_1')) {
                $table->dropColumn('stock_quantity_1');
            }
            if (Schema::hasColumn('products', 'stock_quantity_2')) {
                $table->dropColumn('stock_quantity_2');
            }
        });
    }
};