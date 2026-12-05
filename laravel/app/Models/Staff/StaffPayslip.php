<?php

namespace App\Models\Staff;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Model;


class StaffPayslip extends Model
{
    use BelongsToShop;

    protected $table = 'staff_payslips';

    protected $guarded = ['id'];

    protected $casts = [
        'basic_salary' => 'decimal:2',
        'present_days' => 'float',
        'absent_days' => 'float',
        'half_days' => 'float',
        'leave_days' => 'float',
        'absent_deduction' => 'decimal:2',
        'advance_deduction' => 'decimal:2',
        'bonus' => 'decimal:2',
        'other_deduction' => 'decimal:2',
        'net_salary' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'days_in_period' => 'integer',
        'settings_snapshot' => 'array',
    ];

    public function member()
    {
        return $this->belongsTo(StaffMember::class, 'staff_member_id')->withTrashed();
    }

    public function payments()
    {
        return $this->hasMany(StaffSalaryPayment::class, 'payslip_id');
    }

    public function advances()
    {
        return $this->hasMany(StaffAdvance::class, 'payslip_id');
    }
}
