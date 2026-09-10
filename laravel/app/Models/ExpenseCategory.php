<?php

namespace App\Models;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ExpenseCategory extends Model
{
    use HasFactory, SoftDeletes, BelongsToShop;

    protected $fillable = [
        'shop_id',
        'shop_type',
        'name',
        'slug',
        'description',
        'icon',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // ✅ Add default attributes
    protected $attributes = [
        'shop_type' => 'auto-parts',
    ];

    // ============================================================
    // BOOT METHOD - Auto-generate slug
    // ============================================================
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($category) {
            if (empty($category->slug)) {
                $category->slug = $category->generateUniqueSlug();
            }
        });

        static::updating(function ($category) {
            if ($category->isDirty('name')) {
                $category->slug = $category->generateUniqueSlug();
            }
        });
    }

    // ============================================================
    // SLUG GENERATION - Per shop unique
    // ============================================================

    /**
     * Generate a unique slug for this expense category
     * Ensures slug is unique within the same shop
     */
    public function generateUniqueSlug(): string
    {
        $slug = Str::slug($this->name);
        $originalSlug = $slug;
        $counter = 1;

        while ($this->slugExists($slug)) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Check if slug exists in the same shop
     */
    private function slugExists(string $slug): bool
    {
        $query = self::where('shop_id', $this->shop_id)
            ->where('slug', $slug);

        // Exclude current model when updating
        if ($this->exists) {
            $query->where('id', '!=', $this->id);
        }

        return $query->exists();
    }

    // ============================================================
    // RELATIONSHIPS
    // ============================================================

    public function expenses()
    {
        return $this->hasMany(Expense::class, 'expense_category_id');
    }

    // ============================================================
    // SCOPES
    // ============================================================

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch($query, $search)
    {
        return $query->where('name', 'LIKE', "%{$search}%");
    }

    public function scopeShopType($query, $shopType)
    {
        return $query->where('shop_type', $shopType);
    }
}