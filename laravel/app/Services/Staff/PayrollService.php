<?php

namespace App\Services\Staff;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Staff\StaffAdvance;
use App\Models\Staff\StaffAttendance;
use App\Models\Staff\StaffMember;
use App\Models\Staff\StaffPayslip;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Monthly salary calculation.
 *
 *   net = basic (pro-rated if joined this month)
 *       - attendance deduction (only when the admin enabled it in Staff settings)
 *       - advances not yet deducted (optional, setting)
 *       + bonus - other deduction
 */
class PayrollService
{
    /** Attendance figures for one member in one month (YYYY-MM). */
    public static function attendanceSummary(StaffMember $member, string $period, array $settings): array
    {
        $start = Carbon::createFromFormat('Y-m-d', $period . '-01')->startOfDay();
        $end = $start->copy()->endOfMonth();
        $daysInMonth = $start->daysInMonth;

        // Only count days from the joining date (if they joined this month)
        $from = $start->copy();
        if ($member->joining_date && $member->joining_date->greaterThan($start)) {
            $from = $member->joining_date->copy()->startOfDay();
        }
        $consideredDays = $from->greaterThan($end) ? 0 : (int) floor($from->diffInDays($end)) + 1; // Carbon 3 returns floats

        $rows = StaffAttendance::where('staff_member_id', $member->id)
            ->whereBetween('date', [$from->toDateString(), $end->toDateString()])
            ->get(['status']);

        $count = fn ($s) => $rows->where('status', $s)->count();
        $present = $count('present');
        $absent = $count('absent');
        $half = $count('half_day');
        $leave = $count('leave');
        $off = $count('off');
        $unmarked = max(0, $consideredDays - $rows->count());

        // Days still in the future (payroll made before month end) are never treated as absent
        $today = Carbon::today();
        $futureDays = $end->greaterThan($today) && !$from->greaterThan($end)
            ? ($today->greaterThanOrEqualTo($from) ? (int) floor($today->diffInDays($end)) : $consideredDays)
            : 0;
        $futureUnmarked = min($unmarked, (int) $futureDays);
        $pastUnmarked = $unmarked - $futureUnmarked;

        if (($settings['unmarked_days_as'] ?? 'present') === 'absent') {
            $absent += $pastUnmarked;
            $present += $futureUnmarked;
        } else {
            $present += $unmarked;
        }

        return [
            'days_in_month' => $daysInMonth,
            'considered_days' => $consideredDays,
            'present' => $present,
            'absent' => $absent,
            'half_day' => $half,
            'leave' => $leave,
            'off' => $off,
            'unmarked' => $unmarked,
        ];
    }

    /** Calculate (but do not save) every figure of a payslip. */
    public static function calculate(StaffMember $member, string $period, array $settings, float $bonus = 0, float $otherDeduction = 0, ?int $ignorePayslipId = null): array
    {
        $att = self::attendanceSummary($member, $period, $settings);
        $monthly = (float) $member->monthly_salary;

        // Pro-rate the salary for someone who joined during this month
        $basic = $att['days_in_month'] > 0 && $att['considered_days'] < $att['days_in_month']
            ? round($monthly * $att['considered_days'] / $att['days_in_month'], 2)
            : $monthly;

        $dayRate = ($settings['day_rate_basis'] ?? 'fixed') === 'month_days'
            ? $monthly / max(1, $att['days_in_month'])
            : $monthly / max(1, (int) ($settings['day_rate_days'] ?? 30));

        $deductDays = 0.0;
        if (!empty($settings['deductions_enabled'])) {
            if (!empty($settings['deduct_absent_days'])) {
                $deductDays += $att['absent'];
                $deductDays += max(0, $att['leave'] - (int) ($settings['paid_leaves_per_month'] ?? 0));
            }
            if (!empty($settings['deduct_half_days'])) {
                $deductDays += $att['half_day'] * (1 - (float) ($settings['half_day_value'] ?? 0.5));
            }
        }
        $absentDeduction = min($basic, round($dayRate * $deductDays, 2));

        // Advances not yet deducted, oldest first, only as much as the salary can cover
        $available = max(0, $basic - $absentDeduction + $bonus - $otherDeduction);
        $advanceIds = [];
        $advanceDeduction = 0.0;
        if (!empty($settings['deduct_advances_automatically'])) {
            $periodEnd = Carbon::createFromFormat('Y-m-d', $period . '-01')->endOfMonth()->toDateString();
            $pending = StaffAdvance::where('staff_member_id', $member->id)
                ->where(fn ($q) => $q->whereNull('payslip_id')->when($ignorePayslipId, fn ($w) => $w->orWhere('payslip_id', $ignorePayslipId)))
                ->whereDate('date', '<=', $periodEnd)
                ->orderBy('date')->orderBy('id')
                ->get();
            foreach ($pending as $adv) {
                if ($advanceDeduction + (float) $adv->amount > $available + 0.001) break;
                $advanceDeduction += (float) $adv->amount;
                $advanceIds[] = $adv->id;
            }
        }

        $net = round($basic - $absentDeduction - $advanceDeduction + $bonus - $otherDeduction, 2);

        return [
            'attendance' => $att,
            'basic_salary' => $basic,
            'day_rate' => round($dayRate, 2),
            'deduct_days' => $deductDays,
            'absent_deduction' => $absentDeduction,
            'advance_deduction' => round($advanceDeduction, 2),
            'advance_ids' => $advanceIds,
            'bonus' => round($bonus, 2),
            'other_deduction' => round($otherDeduction, 2),
            'net_salary' => max(0, $net),
        ];
    }

    /** Write calculated figures to a payslip and link the advances it deducts. */
    public static function apply(StaffPayslip $slip, array $calc, array $settings): void
    {
        // Release advances previously linked to this slip, then link the new set
        StaffAdvance::where('payslip_id', $slip->id)->update(['payslip_id' => null]);
        if ($calc['advance_ids']) {
            StaffAdvance::whereIn('id', $calc['advance_ids'])->update(['payslip_id' => $slip->id]);
        }

        $a = $calc['attendance'];
        $slip->update([
            'basic_salary' => $calc['basic_salary'],
            'days_in_period' => $a['considered_days'],
            'present_days' => $a['present'],
            'absent_days' => $a['absent'],
            'half_days' => $a['half_day'],
            'leave_days' => $a['leave'],
            'absent_deduction' => $calc['absent_deduction'],
            'advance_deduction' => $calc['advance_deduction'],
            'bonus' => $calc['bonus'],
            'other_deduction' => $calc['other_deduction'],
            'net_salary' => $calc['net_salary'],
            'settings_snapshot' => array_merge($settings, ['day_rate' => $calc['day_rate'], 'deduct_days' => $calc['deduct_days']]),
        ]);
    }

    /** Add a row to the existing Expenses module so profit reports include salaries. */
    public static function recordExpense(int $shopId, int $userId, string $categoryName, string $name, float $amount, string $date, string $method, ?string $description = null): ?int
    {
        if ($amount <= 0) return null;

        $slug = Str::slug($categoryName);
        $category = ExpenseCategory::where('shop_id', $shopId)->where('slug', $slug)->first();
        if (!$category) {
            $shopTypeSlug = optional(optional(\App\Models\Shop::find($shopId))->shopType)->slug;
            $category = ExpenseCategory::create([
                'shop_id' => $shopId,
                'shop_type' => $shopTypeSlug ?: 'general',
                'name' => $categoryName,
                'slug' => $slug,
                'is_active' => true,
            ]);
        }

        $expense = Expense::create([
            'shop_id' => $shopId,
            'user_id' => $userId,
            'name' => $name,
            'category' => $categoryName,
            'expense_category_id' => $category->id,
            'description' => $description,
            'amount' => $amount,
            'expense_date' => $date,
            'payment_method' => $method,
            'status' => 'paid',
        ]);

        return $expense->id;
    }

    public static function deleteExpense(?int $expenseId): void
    {
        if ($expenseId) {
            Expense::where('id', $expenseId)->delete(); // soft delete
        }
    }
}
