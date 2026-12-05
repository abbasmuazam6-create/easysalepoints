<?php

namespace App\Models\Staff;

use App\Traits\BelongsToShop;
use Illuminate\Database\Eloquent\Model;


class StaffSalaryPayment extends Model
{
    use BelongsToShop;

    protected $table = 'staff_salary_payments';

    protected $guarded = ['id'];

    protected $casts = ['paid_on' => 'date:Y-m-d', 'amount' => 'decimal:2'];

    public function payslip()
    {
        return $this->belongsTo(StaffPayslip::class, 'payslip_id');
    }
}
