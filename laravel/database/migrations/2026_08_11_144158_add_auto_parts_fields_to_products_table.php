<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {
            // Add vehicle column for Auto Parts
            if (!Schema::hasColumn('products', 'vehicle')) {
                $table->string('vehicle')->nullable()->after('brand_id')->comment('Vehicle compatibility (e.g., Corolla 2015-2020)');
            }

            // Add shop_type column to distinguish between shop types
            if (!Schema::hasColumn('products', 'shop_type')) {
                $table->string('shop_type')->default('auto-parts')->after('vehicle')->comment('auto-parts or feeders');
            }

            // Add index for faster filtering
            $table->index(['shop_type', 'is_active']);
        });
    }

    public function down()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['vehicle', 'shop_type']);
        });
    }
};