<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category');
            $table->text('description')->nullable();
            $table->decimal('amount', 15, 2);
            $table->date('expense_date');
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('payment_method')->nullable();
            $table->string('receipt')->nullable();
            $table->enum('status', ['paid', 'pending', 'cancelled'])->default('pending');
            $table->json('metadata')->nullable();
            $table->timestamps();
            
            $table->index('name');
            $table->index('category');
            $table->index('expense_date');
            $table->index('status');
            $table->index(['shop_id', 'category']);
            $table->index(['shop_id', 'expense_date']);
            $table->index(['shop_id', 'status']);
            $table->index(['shop_id', 'category', 'expense_date']);
            $table->index(['user_id', 'expense_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};