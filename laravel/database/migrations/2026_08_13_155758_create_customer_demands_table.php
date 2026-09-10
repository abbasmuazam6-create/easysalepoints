<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_demands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->onDelete('cascade');
            $table->string('product_name');
            $table->foreignId('category_id')->nullable()->constrained()->onDelete('set null');
            $table->string('customer_name')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index('shop_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_demands');
    }
};