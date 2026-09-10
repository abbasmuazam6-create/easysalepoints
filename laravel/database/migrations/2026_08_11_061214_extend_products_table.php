<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {
            // Add location_id (optional for both shop types)
            if (!Schema::hasColumn('products', 'location_id')) {
                $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            }

            // Add metadata JSON for shop-type specific fields
            if (!Schema::hasColumn('products', 'metadata')) {
                $table->json('metadata')->nullable()->after('location_id');
            }

            // Modify stock_quantity to decimal (15,3) to support decimal quantities for feeders
            if (Schema::hasColumn('products', 'stock_quantity')) {
                $table->decimal('stock_quantity', 15, 3)->default(0)->change();
            }

            // Add index for performance
            $table->index(['shop_id', 'location_id']);
        });
    }

    public function down()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['location_id']);
            $table->dropColumn(['location_id', 'metadata']);
        });
    }
};