<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone');
            $table->text('address')->nullable();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->decimal('total_purchases', 15, 2)->default(0);
            $table->decimal('balance', 15, 2)->default(0);
            $table->json('metadata')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->index('name');
            $table->index('email');
            $table->index('phone');
            $table->index('is_active');
            $table->index(['shop_id', 'name']);
            $table->index(['shop_id', 'phone']);
            $table->index(['shop_id', 'is_active']);
            $table->index(['shop_id', 'total_purchases']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};