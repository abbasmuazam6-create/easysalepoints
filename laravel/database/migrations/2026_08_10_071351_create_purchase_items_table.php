<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->integer('quantity');
            $table->decimal('unit_price', 15, 2);
            $table->decimal('total', 15, 2);
            $table->json('metadata')->nullable();
            $table->timestamps();
            
            $table->index(['purchase_id', 'product_id']);
            $table->index('product_id');
            $table->index(['purchase_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_items');
    }
};