<?php

namespace App\Models;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

abstract class BaseModel extends Model
{
    use SoftDeletes, BelongsToShop;

    protected $guarded = ['id'];

    protected $dates = ['deleted_at'];

    /**
     * Scope to include only active (non-deleted) records
     */
    public function scopeActive($query)
    {
        return $query->whereNull('deleted_at');
    }

    /**
     * Scope to include only deleted records
     */
    public function scopeOnlyTrashed($query)
    {
        return $query->whereNotNull('deleted_at');
    }

    /**
     * Check if the model is soft deleted
     */
    public function isDeleted(): bool
    {
        return $this->trashed();
    }
}