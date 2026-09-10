<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('subtotal', 15, 2);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('tax', 15, 2)->default(0);
            $table->decimal('total', 15, 2);
            $table->decimal('paid', 15, 2)->default(0);
            $table->decimal('balance', 15, 2)->default(0);
            $table->string('payment_method');
            $table->enum('status', ['completed', 'pending', 'cancelled'])->default('pending');
            $table->json('metadata')->nullable();
            $table->timestamps();
            
            $table->index('invoice_number');
            $table->index('status');
            $table->index('payment_method');
            $table->index(['shop_id', 'invoice_number']);
            $table->index(['shop_id', 'created_at']);
            $table->index(['shop_id', 'status']);
            $table->index(['shop_id', 'user_id']);
            $table->index(['shop_id', 'customer_id']);
            $table->index(['shop_id', 'payment_method']);
            $table->index(['customer_id', 'status']);
            $table->index(['shop_id', 'created_at', 'status']);
            $table->index(['shop_id', 'status', 'payment_method']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};