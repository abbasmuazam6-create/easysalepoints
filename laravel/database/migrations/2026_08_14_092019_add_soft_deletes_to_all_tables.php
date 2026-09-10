<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables that need soft delete
     */
    protected array $tables = [
        'products',
        'categories',
        'brands',
        'suppliers',
        'customers',
        'purchases',
        'purchase_items',
        'sales',
        'sale_items',
        'expenses',
        'expense_categories',
        'payments',
        'payment_allocations',
        'locations',
        'stock_movements',
        'damaged_items',
        'shop_settings',
        'customer_demands',
        'users',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'deleted_at')) {
                Schema::table($table, function (Blueprint $tableBlueprint) {
                    $tableBlueprint->softDeletes();
                    $tableBlueprint->index('deleted_at');
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'deleted_at')) {
                Schema::table($table, function (Blueprint $tableBlueprint) {
                    $tableBlueprint->dropSoftDeletes();
                });
            }
        }
    }
};