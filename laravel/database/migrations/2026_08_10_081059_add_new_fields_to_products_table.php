<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('brand_id')->nullable()->after('category_id')->constrained()->nullOnDelete();
            $table->string('unit')->nullable()->after('minimum_stock'); // kg, liter, piece, etc.
            $table->integer('bulk_minimum_quantity')->nullable()->after('unit');
            $table->decimal('bulk_discount', 5, 2)->nullable()->after('bulk_minimum_quantity');
            
            $table->index('brand_id');
            $table->index('unit');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['brand_id']);
            $table->dropColumn(['brand_id', 'unit', 'bulk_minimum_quantity', 'bulk_discount']);
        });
    }
};