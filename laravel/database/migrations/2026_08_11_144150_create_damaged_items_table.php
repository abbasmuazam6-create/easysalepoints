<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('damaged_items', function (Blueprint $table) {
            $table->id();
            
            // Relationships
            $table->foreignId('shop_id')->constrained()->onDelete('cascade');
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->foreignId('location_id')->constrained()->onDelete('cascade');
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            
            // Damage details
            $table->decimal('quantity', 15, 3);
            $table->text('reason');
            $table->date('date');
            
            // Status workflow
            $table->enum('status', ['pending', 'claimed', 'refunded'])->default('pending');
            
            // Claim details
            $table->string('claim_reference')->nullable();
            $table->text('claim_notes')->nullable();
            $table->timestamp('claimed_at')->nullable();
            
            // Refund details
            $table->string('refund_reference')->nullable();
            $table->decimal('refund_amount', 15, 2)->nullable();
            $table->text('refund_notes')->nullable();
            $table->timestamp('refunded_at')->nullable();
            
            // General notes
            $table->text('notes')->nullable();
            
            // User who created
            $table->foreignId('created_by')->constrained('users');
            
            $table->timestamps();
            
            // Indexes for performance
            $table->index(['shop_id', 'status']);
            $table->index(['shop_id', 'product_id']);
            $table->index(['shop_id', 'date']);
            $table->index(['shop_id', 'status', 'date']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('damaged_items');
    }
};