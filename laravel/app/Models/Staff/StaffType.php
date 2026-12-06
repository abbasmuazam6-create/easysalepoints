<?php

namespace App\Models\Staff;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Model;


class StaffType extends Model
{
    use BelongsToShop;

    protected $table = 'staff_types';

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'sort_order' => 'integer'];

    public function role()
    {
        return $this->belongsTo(\App\Models\Role::class);
    }
}
