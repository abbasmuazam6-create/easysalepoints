<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('damaged_items', function (Blueprint $table) {
            // ✅ Add cost column
            if (!Schema::hasColumn('damaged_items', 'cost')) {
                $table->decimal('cost', 15, 2)->nullable()->after('quantity');
            }
            
            // ✅ Add notes column
            if (!Schema::hasColumn('damaged_items', 'notes')) {
                $table->text('notes')->nullable()->after('reason');
            }
            
            // ✅ Add claimed_at, refunded_at, reverted_at columns
            if (!Schema::hasColumn('damaged_items', 'claimed_at')) {
                $table->timestamp('claimed_at')->nullable()->after('status');
            }
            if (!Schema::hasColumn('damaged_items', 'refunded_at')) {
                $table->timestamp('refunded_at')->nullable()->after('claimed_at');
            }
            if (!Schema::hasColumn('damaged_items', 'reverted_at')) {
                $table->timestamp('reverted_at')->nullable()->after('refunded_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('damaged_items', function (Blueprint $table) {
            $table->dropColumn(['cost', 'notes', 'claimed_at', 'refunded_at', 'reverted_at']);
        });
    }
};