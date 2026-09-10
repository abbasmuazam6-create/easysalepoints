<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            // ✅ Feed & Fodder fields
            $table->decimal('quantity_1', 15, 2)->default(0)->after('quantity');
            $table->decimal('quantity_2', 15, 2)->default(0)->after('quantity_1');
            $table->string('unit_1')->nullable()->after('quantity_2');
            $table->string('unit_2')->nullable()->after('unit_1');
        });
    }

    public function down()
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropColumn(['quantity_1', 'quantity_2', 'unit_1', 'unit_2']);
        });
    }
};