<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_movements', 'before_quantity')) {
                $table->decimal('before_quantity', 15, 3)->nullable()->after('quantity');
            }
            if (!Schema::hasColumn('stock_movements', 'after_quantity')) {
                $table->decimal('after_quantity', 15, 3)->nullable()->after('before_quantity');
            }
            if (!Schema::hasColumn('stock_movements', 'reference_id')) {
                $table->unsignedBigInteger('reference_id')->nullable()->after('reference_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropColumn(['before_quantity', 'after_quantity', 'reference_id']);
        });
    }
};