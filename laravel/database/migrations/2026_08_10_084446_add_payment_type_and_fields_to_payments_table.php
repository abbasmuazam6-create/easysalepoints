<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('payment_type', [
                'customer_receipt', 
                'supplier_payment', 
                'sale_payment', 
                'purchase_payment', 
                'advance_payment',
                'expense_payment'
            ])->after('user_id');
            
            $table->enum('payment_mode', ['cash', 'card', 'bank_transfer', 'mobile', 'credit', 'other'])
                  ->default('cash')->after('amount');
            
            $table->string('reference_number')->nullable()->change();
            $table->text('notes')->nullable()->after('status');
            
            $table->index('payment_type');
            $table->index('payment_mode');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['payment_type', 'payment_mode', 'notes']);
        });
    }
};