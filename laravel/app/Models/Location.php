<?php

namespace App\Models;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Location extends Model
{
    use BelongsToShop, SoftDeletes;

    protected $fillable = [
        'shop_id',
        'name',
        'slug',
        'location_type_id',
        'description',
        'address',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // ============================================================
    // BOOT METHOD - Auto-generate slug
    // ============================================================
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($location) {
            if (empty($location->slug)) {
                $location->slug = $location->generateUniqueSlug();
            }
        });

        static::updating(function ($location) {
            if ($location->isDirty('name')) {
                $location->slug = $location->generateUniqueSlug();
            }
        });
    }

    // ============================================================
    // SLUG GENERATION - Per shop unique
    // ============================================================

    /**
     * Generate a unique slug for this location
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

    public function locationType(): BelongsTo
    {
        return $this->belongsTo(LocationType::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    // ============================================================
    // SCOPES
    // ============================================================

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}