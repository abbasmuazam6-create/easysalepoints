<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('purchases', function (Blueprint $table) {
            // ✅ Check and add missing columns
            
            // Expense related
            if (!Schema::hasColumn('purchases', 'expense_total')) {
                $table->decimal('expense_total', 15, 2)->default(0)->after('subtotal');
            }
            
            if (!Schema::hasColumn('purchases', 'expenses')) {
                $table->json('expenses')->nullable()->after('expense_total');
            }
            
            if (!Schema::hasColumn('purchases', 'apply_expense_to_cost')) {
                $table->boolean('apply_expense_to_cost')->default(false)->after('expenses');
            }
            
            // Discount related
            if (!Schema::hasColumn('purchases', 'discount_type')) {
                $table->string('discount_type')->nullable()->after('apply_expense_to_cost');
            }
            
            if (!Schema::hasColumn('purchases', 'discount_value')) {
                $table->decimal('discount_value', 15, 2)->default(0)->after('discount_type');
            }
            
            // Payment related
            if (!Schema::hasColumn('purchases', 'amount_paid')) {
                // No 'grand_total' column exists on this table (the real total
                // column is 'total'; 'grand_total' is only ever a request
                // field name in the controllers). Postgres silently ignores
                // ->after() referencing a missing column, which is why this
                // never surfaced there; MySQL enforces it and fails outright.
                $table->decimal('amount_paid', 15, 2)->default(0)->after('total');
            }
            
            if (!Schema::hasColumn('purchases', 'payment_method')) {
                $table->string('payment_method')->nullable()->after('amount_paid');
            }
            
            if (!Schema::hasColumn('purchases', 'notes')) {
                $table->text('notes')->nullable()->after('payment_method');
            }
            
            // Status
            if (!Schema::hasColumn('purchases', 'status')) {
                $table->string('status')->default('pending')->after('notes');
            }
            
            // Created/Updated by
            if (!Schema::hasColumn('purchases', 'created_by')) {
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            }
            
            if (!Schema::hasColumn('purchases', 'updated_by')) {
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down()
    {
        Schema::table('purchases', function (Blueprint $table) {
            $columns = [
                'expense_total', 'expenses', 'apply_expense_to_cost',
                'discount_type', 'discount_value', 'amount_paid',
                'payment_method', 'notes', 'status', 'created_by', 'updated_by'
            ];
            
            foreach ($columns as $column) {
                if (Schema::hasColumn('purchases', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};