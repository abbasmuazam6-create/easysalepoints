<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('feature_pack_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_enabled')->default(true);
            $table->json('settings')->nullable();
            $table->timestamps();
            
            $table->unique(['shop_id', 'feature_pack_id']);
            $table->index(['shop_id', 'is_enabled']);
            $table->index(['feature_pack_id', 'is_enabled']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_features');
    }
};