<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. UPDATE SALES TABLE
        Schema::table('sales', function (Blueprint $table) {
            $table->date('sale_date')->nullable()->after('invoice_number');
            $table->enum('sale_type', ['retail', 'wholesale'])->default('retail')->after('sale_date');
            $table->boolean('is_bulk')->default(false)->after('sale_type');
            $table->integer('bulk_quantity')->nullable()->after('is_bulk');
            
            $table->index('sale_date');
            $table->index('sale_type');
            $table->index('is_bulk');
        });

        // 2. UPDATE PURCHASES TABLE
        Schema::table('purchases', function (Blueprint $table) {
            $table->date('purchase_date')->nullable()->after('purchase_order_number');
            
            $table->index('purchase_date');
        });

        // 3. UPDATE EXPENSES TABLE
        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('expense_category_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            
            $table->index('expense_category_id');
        });
    }

    public function down(): void
    {
        // 1. REVERT SALES TABLE
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['sale_date', 'sale_type', 'is_bulk', 'bulk_quantity']);
        });

        // 2. REVERT PURCHASES TABLE
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropColumn('purchase_date');
        });

        // 3. REVERT EXPENSES TABLE
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropForeign(['expense_category_id']);
            $table->dropColumn('expense_category_id');
        });
    }
};