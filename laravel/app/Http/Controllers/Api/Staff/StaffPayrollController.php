<?php

namespace App\Http\Controllers\Api\Staff;

use App\Models\Staff\StaffAdvance;
use App\Models\Staff\StaffMember;
use App\Models\Staff\StaffPayslip;
use App\Models\Staff\StaffSalaryPayment;
use App\Services\Staff\PayrollService;
use App\Services\Staff\StaffSettings;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Monthly salaries:
 *   1. Advances can be given any day (recorded as an expense when given).
 *   2. "Generate" makes one draft payslip per active staff member for a month.
 *   3. Admin can add bonus / other deduction and recalculate while nothing is paid.
 *   4. Pay in full or in parts; each payment is recorded as an expense.
 */
class StaffPayrollController extends StaffBaseController
{
    // ============================================================
    // SETTINGS
    // ============================================================
    public function settings(Request $request)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;
        return $this->ok(StaffSettings::get($shop->id));
    }

    public function saveSettings(Request $request)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;
        return $this->ok(StaffSettings::save($shop->id, (array) $request->input('settings', $request->all())), 'Staff settings saved');
    }

    // ============================================================
    // PAYSLIPS
    // ============================================================
    public function payslips(Request $request)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $period = $request->input('period', now()->format('Y-m'));
        $q = StaffPayslip::where('shop_id', $shop->id)->with(['member:id,name,staff_type_id,phone', 'member.type:id,name', 'payments'])
            ->where('period', $period);
        if ($request->filled('staff_member_id')) $q->where('staff_member_id', $request->staff_member_id);

        $slips = $q->orderBy('id')->get();

        $missing = StaffMember::where('shop_id', $shop->id)->where('is_active', true)
            ->whereNotIn('id', $slips->pluck('staff_member_id'))
            ->count();

        return $this->ok([
            'period' => $period,
            'payslips' => $slips,
            'not_generated' => $missing,
            'totals' => [
                'net' => round((float) $slips->where('status', '!=', 'cancelled')->sum('net_salary'), 2),
                'paid' => round((float) $slips->sum('paid_amount'), 2),
            ],
        ]);
    }

    public function generate(Request $request)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $v = Validator::make($request->all(), [
            'period' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'staff_member_ids' => 'nullable|array',
            'staff_member_ids.*' => 'integer',
        ]);
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());

        $period = $request->period;
        if (Carbon::createFromFormat('Y-m-d', $period . '-01')->greaterThan(now()->startOfMonth())) {
            return $this->fail('Salaries cannot be generated for a future month.');
        }

        $settings = StaffSettings::get($shop->id);
        $periodEnd = Carbon::createFromFormat('Y-m-d', $period . '-01')->endOfMonth();

        $active = StaffMember::where('shop_id', $shop->id)->where('is_active', true)
            ->when($request->staff_member_ids, fn ($q) => $q->whereIn('id', $request->staff_member_ids))
            ->get();
        // Staff who joined after this month have no salary for it
        $members = $active->filter(fn ($m) => !$m->joining_date || $m->joining_date->lte($periodEnd));
        $joinedLater = $active->count() - $members->count();

        $created = 0;
        $existing = 0;
        DB::transaction(function () use ($members, $period, $settings, $shop, $request, &$created, &$existing) {
            foreach ($members as $m) {
                $exists = StaffPayslip::where('staff_member_id', $m->id)->where('period', $period)->lockForUpdate()->exists();
                if ($exists) { $existing++; continue; } // never generate twice

                $slip = StaffPayslip::create([
                    'shop_id' => $shop->id,
                    'staff_member_id' => $m->id,
                    'period' => $period,
                    'status' => 'draft',
                    'generated_by' => $request->user()->id,
                ]);
                PayrollService::apply($slip, PayrollService::calculate($m, $period, $settings), $settings);
                $created++;
            }
        });

        $month = $periodEnd->format('F Y');
        if ($active->isEmpty()) {
            $msg = 'No active staff. Add staff in Staff List first.';
        } elseif ($created) {
            $msg = "{$created} salary slip(s) generated for {$month}";
        } elseif ($existing) {
            $msg = "Salary slips for {$month} already exist ({$existing}).";
        } else {
            $msg = "No slips made: all {$joinedLater} staff joined after {$month}. Choose their joining month instead.";
        }
        if ($created && $joinedLater) {
            $msg .= " ({$joinedLater} joined after {$month}, skipped)";
        }

        return $this->ok(['created' => $created, 'existing' => $existing, 'joined_later' => $joinedLater], $msg);
    }

    /** Change bonus / other deduction / notes and recalculate (only before any payment). */
    public function update(Request $request, $id)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $v = Validator::make($request->all(), [
            'bonus' => 'nullable|numeric|min:0',
            'other_deduction' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ]);
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());

        try {
            $slip = DB::transaction(function () use ($request, $shop, $id) {
                $slip = StaffPayslip::where('shop_id', $shop->id)->lockForUpdate()->findOrFail($id);
                if ($slip->status !== 'draft' || (float) $slip->paid_amount > 0) {
                    throw new \RuntimeException('Only an unpaid (draft) salary slip can be changed.');
                }
                $member = StaffMember::withTrashed()->findOrFail($slip->staff_member_id);
                $settings = StaffSettings::get($shop->id);
                $calc = PayrollService::calculate(
                    $member, $slip->period, $settings,
                    (float) $request->input('bonus', $slip->bonus),
                    (float) $request->input('other_deduction', $slip->other_deduction),
                    $slip->id
                );
                PayrollService::apply($slip, $calc, $settings);
                if ($request->has('notes')) $slip->update(['notes' => $request->notes]);
                return $slip;
            });
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage());
        }

        return $this->ok($slip->fresh(['member', 'payments']), 'Salary slip recalculated');
    }

    public function pay(Request $request, $id)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $v = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:1',
            'payment_method' => 'nullable|string|max:40',
            'reference' => 'nullable|string|max:100',
            'paid_on' => 'nullable|date|before_or_equal:today',
            'notes' => 'nullable|string|max:255',
        ]);
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());

        try {
            $slip = DB::transaction(function () use ($request, $shop, $id) {
                $slip = StaffPayslip::where('shop_id', $shop->id)->lockForUpdate()->findOrFail($id);
                if (in_array($slip->status, ['paid', 'cancelled'], true)) {
                    throw new \RuntimeException('This salary slip is already ' . $slip->status . '.');
                }
                $due = round((float) $slip->net_salary - (float) $slip->paid_amount, 2);
                $amount = round((float) $request->amount, 2);
                if ($amount > $due + 0.001) {
                    throw new \RuntimeException('Amount is more than the remaining salary (' . number_format($due, 2) . ').');
                }

                $settings = StaffSettings::get($shop->id);
                $member = StaffMember::withTrashed()->find($slip->staff_member_id);
                $paidOn = $request->input('paid_on', now()->toDateString());
                $method = $request->input('payment_method', 'cash');

                $expenseId = !empty($settings['record_as_expense'])
                    ? PayrollService::recordExpense(
                        $shop->id, $request->user()->id, $settings['salary_expense_category'],
                        'Salary ' . Carbon::createFromFormat('Y-m-d', $slip->period . '-01')->format('M Y') . ' - ' . ($member?->name ?? 'Staff'),
                        $amount, $paidOn, $method, 'Salary slip #' . $slip->id
                    )
                    : null;

                StaffSalaryPayment::create([
                    'shop_id' => $shop->id,
                    'payslip_id' => $slip->id,
                    'amount' => $amount,
                    'paid_on' => $paidOn,
                    'payment_method' => $method,
                    'reference' => $request->reference,
                    'notes' => $request->notes,
                    'expense_id' => $expenseId,
                    'paid_by' => $request->user()->id,
                ]);

                $paid = round((float) $slip->paid_amount + $amount, 2);
                $slip->update([
                    'paid_amount' => $paid,
                    'status' => $paid + 0.001 >= (float) $slip->net_salary ? 'paid' : 'partial',
                ]);

                return $slip;
            });
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage());
        }

        return $this->ok($slip->fresh(['member', 'payments']), 'Salary payment recorded');
    }

    /** Delete an unpaid slip (so it can be generated again). Its advances become pending again. */
    public function destroy(Request $request, $id)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        try {
            DB::transaction(function () use ($shop, $id) {
                $slip = StaffPayslip::where('shop_id', $shop->id)->lockForUpdate()->findOrFail($id);
                if ((float) $slip->paid_amount > 0) {
                    throw new \RuntimeException('Payments were made on this slip; it cannot be deleted.');
                }
                StaffAdvance::where('payslip_id', $slip->id)->update(['payslip_id' => null]);
                $slip->delete();
            });
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage());
        }

        return $this->ok(null, 'Salary slip deleted');
    }

    // ============================================================
    // ADVANCES
    // ============================================================
    public function advances(Request $request)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $q = StaffAdvance::where('shop_id', $shop->id)->with('member:id,name');
        if ($request->filled('staff_member_id')) $q->where('staff_member_id', $request->staff_member_id);
        if ($request->input('pending')) $q->whereNull('payslip_id');

        return $this->ok($q->orderByDesc('date')->orderByDesc('id')->limit(500)->get());
    }

    public function storeAdvance(Request $request)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $v = Validator::make($request->all(), [
            'staff_member_id' => 'required|integer',
            'amount' => 'required|numeric|min:1|max:99999999',
            'date' => 'nullable|date|before_or_equal:today',
            'payment_method' => 'nullable|string|max:40',
            'notes' => 'nullable|string|max:255',
        ]);
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());

        $member = StaffMember::where('shop_id', $shop->id)->findOrFail($request->staff_member_id);
        $settings = StaffSettings::get($shop->id);
        $date = $request->input('date', now()->toDateString());
        $method = $request->input('payment_method', 'cash');

        $advance = DB::transaction(function () use ($request, $shop, $member, $settings, $date, $method) {
            $expenseId = !empty($settings['record_as_expense'])
                ? PayrollService::recordExpense($shop->id, $request->user()->id, $settings['advance_expense_category'],
                    'Advance - ' . $member->name, (float) $request->amount, $date, $method, $request->notes)
                : null;

            return StaffAdvance::create([
                'shop_id' => $shop->id,
                'staff_member_id' => $member->id,
                'amount' => $request->amount,
                'date' => $date,
                'payment_method' => $method,
                'notes' => $request->notes,
                'expense_id' => $expenseId,
                'given_by' => $request->user()->id,
            ]);
        });

        return $this->ok($advance->load('member:id,name'), 'Advance recorded', 201);
    }

    public function destroyAdvance(Request $request, $id)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $advance = StaffAdvance::where('shop_id', $shop->id)->findOrFail($id);
        if ($advance->payslip_id) {
            return $this->fail('This advance is already on a salary slip. Delete or recalculate that slip first.');
        }
        DB::transaction(function () use ($advance) {
            PayrollService::deleteExpense($advance->expense_id);
            $advance->delete();
        });

        return $this->ok(null, 'Advance deleted');
    }
}
