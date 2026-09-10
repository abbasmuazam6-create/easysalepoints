<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // ============================================================
        // 1. LOCATIONS - Add slug column and composite unique
        // ============================================================
        Schema::table('locations', function (Blueprint $table) {
            // ✅ Add slug column
            if (!Schema::hasColumn('locations', 'slug')) {
                $table->string('slug')->nullable()->after('name');
            }
        });

        // ✅ Populate slugs for existing locations
        $locations = \DB::table('locations')->whereNull('slug')->get();
        foreach ($locations as $location) {
            $slug = \Illuminate\Support\Str::slug($location->name);
            $originalSlug = $slug;
            $counter = 1;

            // Make unique within shop
            while (\DB::table('locations')
                ->where('shop_id', $location->shop_id)
                ->where('slug', $slug)
                ->where('id', '!=', $location->id)
                ->exists()
            ) {
                $slug = $originalSlug . '-' . $counter;
                $counter++;
            }

            \DB::table('locations')
                ->where('id', $location->id)
                ->update(['slug' => $slug]);
        }

        // ✅ Make slug not nullable
        Schema::table('locations', function (Blueprint $table) {
            $table->string('slug')->nullable(false)->change();
            $table->unique(['shop_id', 'slug']);
        });

        // ============================================================
        // 2. EXPENSE CATEGORIES - Add composite unique
        // ============================================================
        Schema::table('expense_categories', function (Blueprint $table) {
            // ✅ Drop global unique if exists
            if ($this->hasUniqueConstraint('expense_categories', 'slug')) {
                $table->dropUnique(['slug']);
            }
            
            // ✅ Add composite unique (shop_id + slug)
            if (!$this->hasUniqueConstraint('expense_categories', ['shop_id', 'slug'])) {
                $table->unique(['shop_id', 'slug']);
            }
        });

        // ============================================================
        // 3. BRANDS - Check if slug column exists, add if not
        // ============================================================
        if (!Schema::hasColumn('brands', 'slug')) {
            Schema::table('brands', function (Blueprint $table) {
                $table->string('slug')->nullable()->after('name');
            });

            // ✅ Populate slugs for existing brands
            $brands = \DB::table('brands')->whereNull('slug')->get();
            foreach ($brands as $brand) {
                $slug = \Illuminate\Support\Str::slug($brand->name);
                $originalSlug = $slug;
                $counter = 1;

                while (\DB::table('brands')
                    ->where('shop_id', $brand->shop_id)
                    ->where('slug', $slug)
                    ->where('id', '!=', $brand->id)
                    ->exists()
                ) {
                    $slug = $originalSlug . '-' . $counter;
                    $counter++;
                }

                \DB::table('brands')
                    ->where('id', $brand->id)
                    ->update(['slug' => $slug]);
            }

            // ✅ Make slug not nullable
            Schema::table('brands', function (Blueprint $table) {
                $table->string('slug')->nullable(false)->change();
            });
        }

        // ✅ Add composite unique for brands
        Schema::table('brands', function (Blueprint $table) {
            if ($this->hasUniqueConstraint('brands', 'slug')) {
                $table->dropUnique(['slug']);
            }
            
            if (!$this->hasUniqueConstraint('brands', ['shop_id', 'slug'])) {
                $table->unique(['shop_id', 'slug']);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // ============================================================
        // 1. LOCATIONS
        // ============================================================
        Schema::table('locations', function (Blueprint $table) {
            $table->dropUnique(['shop_id', 'slug']);
            $table->dropColumn('slug');
        });

        // ============================================================
        // 2. EXPENSE CATEGORIES
        // ============================================================
        Schema::table('expense_categories', function (Blueprint $table) {
            $table->dropUnique(['shop_id', 'slug']);
            $table->unique('slug');
        });

        // ============================================================
        // 3. BRANDS
        // ============================================================
        Schema::table('brands', function (Blueprint $table) {
            $table->dropUnique(['shop_id', 'slug']);
            $table->unique('slug');
        });
    }

    /**
     * Check if unique constraint exists on a table.
     */
    private function hasUniqueConstraint(string $table, string|array $columns): bool
    {
        $columns = is_array($columns) ? $columns : [$columns];
        $indexName = '';

        if (count($columns) === 1) {
            $indexName = $table . '_' . $columns[0] . '_unique';
        } else {
            $indexName = $table . '_' . implode('_', $columns) . '_unique';
        }

        $result = \DB::select("
            SELECT COUNT(*) as count 
            FROM pg_constraint 
            WHERE conname = ?
        ", [$indexName]);

        return (int) $result[0]->count > 0;
    }
};