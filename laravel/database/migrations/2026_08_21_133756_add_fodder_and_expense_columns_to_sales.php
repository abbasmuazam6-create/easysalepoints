<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('sales', function (Blueprint $table) {
            // ✅ Expense columns (for Auto Parts)
            $table->decimal('expense_total', 15, 2)->default(0)->after('subtotal');
            $table->json('expenses')->nullable()->after('expense_total');
            $table->boolean('apply_expense_to_price')->default(false)->after('expenses');
            
            // ✅ Discount columns
            $table->string('discount_type')->nullable()->after('discount');
            $table->decimal('discount_value', 15, 2)->default(0)->after('discount_type');
            
            // ✅ Notes
            $table->text('notes')->nullable()->after('payment_method');
            
            // ✅ Created/Updated by
            $table->unsignedBigInteger('created_by')->nullable()->after('notes');
            $table->unsignedBigInteger('updated_by')->nullable()->after('created_by');
            
            // ✅ Foreign keys for created_by and updated_by
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
            
            $table->dropColumn([
                'expense_total',
                'expenses',
                'apply_expense_to_price',
                'discount_type',
                'discount_value',
                'notes',
                'created_by',
                'updated_by',
            ]);
        });
    }
};