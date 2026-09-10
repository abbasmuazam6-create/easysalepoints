<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->enum('customer_type', ['retail', 'wholesale'])->default('retail')->after('phone');
            $table->decimal('opening_balance', 15, 2)->default(0)->after('address');
            $table->decimal('credit_limit', 15, 2)->nullable()->after('opening_balance');
            
            $table->index('customer_type');
            $table->index('opening_balance');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['customer_type', 'opening_balance', 'credit_limit']);
        });
    }
};