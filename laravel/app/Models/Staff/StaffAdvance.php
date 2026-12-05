<?php

namespace App\Models\Staff;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Model;


class StaffAdvance extends Model
{
    use BelongsToShop;

    protected $table = 'staff_advances';

    protected $guarded = ['id'];

    protected $casts = ['date' => 'date:Y-m-d', 'amount' => 'decimal:2'];

    public function member()
    {
        return $this->belongsTo(StaffMember::class, 'staff_member_id');
    }
}
