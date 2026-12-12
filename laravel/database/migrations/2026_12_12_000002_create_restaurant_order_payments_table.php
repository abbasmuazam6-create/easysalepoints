<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Split / partial payments: one row per payment method used on a bill
 * (e.g. cash 1000 + JazzCash 500 + udhaar 1000). Reports and the cash drawer add these up.
 * Existing paid bills are copied in as one row each, so old and new bills report the same way.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('restaurant_order_payments')) {
            Schema::create('restaurant_order_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
                $table->foreignId('order_id')->constrained('restaurant_orders')->cascadeOnDelete();
                $table->string('method', 40);                 // cash, jazzcash, ..., credit (udhaar)
                $table->decimal('amount', 12, 2);              // part of the bill paid this way
                $table->decimal('received', 12, 2)->nullable(); // cash handed over (for change)
                $table->string('reference', 100)->nullable();
                $table->timestamps();
                $table->index(['shop_id', 'method']);
            });
        }

        // Backfill: one line per already-paid bill (insert only)
        DB::table('restaurant_orders')
            ->where('status', 'paid')->whereNotNull('payment_method')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('restaurant_order_payments')->whereColumn('restaurant_order_payments.order_id', 'restaurant_orders.id'))
            ->orderBy('id')
            ->chunk(500, function ($orders) {
                $rows = [];
                foreach ($orders as $o) {
                    $rows[] = [
                        'shop_id' => $o->shop_id,
                        'order_id' => $o->id,
                        'method' => $o->payment_method,
                        'amount' => $o->total,
                        'received' => $o->payment_method === 'cash' ? (float) $o->total + (float) $o->change_amount : null,
                        'reference' => $o->payment_reference,
                        'created_at' => $o->paid_at ?? $o->updated_at,
                        'updated_at' => $o->paid_at ?? $o->updated_at,
                    ];
                }
                if ($rows) DB::table('restaurant_order_payments')->insert($rows);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_order_payments');
    }
};
