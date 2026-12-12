<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Restaurant orders: delivery rider (from staff of type Rider) and who deleted an order and why.
 * Additive and nullable only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurant_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('restaurant_orders', 'rider_id')) {
                $table->unsignedBigInteger('rider_id')->nullable()->after('customer_address'); // staff_members.id
                $table->string('rider_name', 150)->nullable()->after('rider_id');
                $table->index(['shop_id', 'rider_id']);
            }
            if (!Schema::hasColumn('restaurant_orders', 'deleted_by')) {
                $table->unsignedBigInteger('deleted_by')->nullable();
                $table->string('delete_reason', 255)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('restaurant_orders', function (Blueprint $table) {
            if (Schema::hasColumn('restaurant_orders', 'rider_id')) {
                $table->dropIndex(['shop_id', 'rider_id']);
                $table->dropColumn(['rider_id', 'rider_name']);
            }
            if (Schema::hasColumn('restaurant_orders', 'deleted_by')) {
                $table->dropColumn(['deleted_by', 'delete_reason']);
            }
        });
    }
};
