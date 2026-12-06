<?php

namespace App\Models\Staff;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Model;


class StaffAttendance extends Model
{
    use BelongsToShop;

    protected $table = 'staff_attendance';

    protected $guarded = ['id'];

    protected $casts = ['date' => 'date:Y-m-d'];

    public function member()
    {
        return $this->belongsTo(StaffMember::class, 'staff_member_id');
    }
}
