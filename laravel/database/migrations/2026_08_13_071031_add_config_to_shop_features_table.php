<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ✅ Check if table exists
        if (Schema::hasTable('shop_features')) {
            Schema::table('shop_features', function (Blueprint $table) {
                // ✅ Add config column if it doesn't exist
                if (!Schema::hasColumn('shop_features', 'config')) {
                    $table->json('config')->nullable();
                }
                // ✅ Add is_enabled if it doesn't exist
                if (!Schema::hasColumn('shop_features', 'is_enabled')) {
                    $table->boolean('is_enabled')->default(true);
                }
                // ✅ Add created_at and updated_at if they don't exist
                if (!Schema::hasColumn('shop_features', 'created_at')) {
                    $table->timestamps();
                }
            });
        } else {
            // ✅ Create the full table if it doesn't exist
            Schema::create('shop_features', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shop_id')->constrained()->onDelete('cascade');
                $table->foreignId('feature_id')->constrained()->onDelete('cascade');
                $table->boolean('is_enabled')->default(true);
                $table->json('config')->nullable();
                $table->timestamps();
                $table->unique(['shop_id', 'feature_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::table('shop_features', function (Blueprint $table) {
            if (Schema::hasColumn('shop_features', 'config')) {
                $table->dropColumn('config');
            }
            if (Schema::hasColumn('shop_features', 'is_enabled')) {
                $table->dropColumn('is_enabled');
            }
        });
    }
};