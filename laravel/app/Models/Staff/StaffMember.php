<?php

namespace App\Models\Staff;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StaffMember extends Model
{
    use BelongsToShop, SoftDeletes;

    protected $table = 'staff_members';

    protected $guarded = ['id'];

    protected $casts = [
        'joining_date' => 'date:Y-m-d',
        'monthly_salary' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function type()
    {
        return $this->belongsTo(StaffType::class, 'staff_type_id');
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function attendance()
    {
        return $this->hasMany(StaffAttendance::class, 'staff_member_id');
    }

    public function advances()
    {
        return $this->hasMany(StaffAdvance::class, 'staff_member_id');
    }
}
