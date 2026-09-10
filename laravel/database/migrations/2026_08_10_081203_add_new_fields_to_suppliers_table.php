<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->string('company')->nullable()->after('name');
            $table->decimal('opening_balance', 15, 2)->default(0)->after('address');
            
            $table->index('company');
            $table->index('opening_balance');
        });
    }

    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropColumn(['company', 'opening_balance']);
        });
    }
};