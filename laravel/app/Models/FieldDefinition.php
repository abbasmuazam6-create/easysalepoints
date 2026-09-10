<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FieldDefinition extends Model
{
    protected $fillable = [
        'shop_type_id', 'field_key', 'field_label', 'field_type',
        'field_group', 'is_required', 'is_visible', 'is_searchable',
        'options', 'validation_rules', 'sort_order'
    ];

    protected $casts = [
        'options' => 'array',
        'validation_rules' => 'array',
        'is_required' => 'boolean',
        'is_visible' => 'boolean',
        'is_searchable' => 'boolean',
    ];

    public function shopType()
    {
        return $this->belongsTo(ShopType::class);
    }

    public function scopeVisible($query)
    {
        return $query->where('is_visible', true);
    }

    public function scopeByGroup($query, $group)
    {
        return $query->where('field_group', $group);
    }
}