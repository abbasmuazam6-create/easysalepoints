<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {
            // ✅ Feed & Fodder fields
            $table->string('unit_1')->nullable()->after('unit');
            $table->string('unit_2')->nullable()->after('unit_1');
            $table->string('unit_1_label')->nullable()->after('unit_2');
            $table->string('unit_2_label')->nullable()->after('unit_1_label');
        });
    }

    public function down()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['unit_1', 'unit_2', 'unit_1_label', 'unit_2_label']);
        });
    }
};