<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_id')->unique();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('payable'); // For sales, purchases, expenses
            $table->decimal('amount', 15, 2);
            $table->string('payment_method'); // cash, card, mobile, bank
            $table->string('reference_number')->nullable();
            $table->date('payment_date');
            $table->enum('status', ['completed', 'pending', 'failed'])->default('pending');
            $table->json('metadata')->nullable();
            $table->timestamps();
            
            $table->index('transaction_id');
            $table->index('payment_method');
            $table->index('payment_date');
            $table->index('status');
            $table->index(['shop_id', 'payment_date']);
            $table->index(['shop_id', 'payment_method']);
            $table->index(['shop_id', 'status']);
            $table->index(['shop_id', 'payable_type', 'payable_id']);
            $table->index(['shop_id', 'payment_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};