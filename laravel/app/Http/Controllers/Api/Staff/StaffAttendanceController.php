<?php

namespace App\Http\Controllers\Api\Staff;

use App\Models\Staff\StaffAttendance;
use App\Models\Staff\StaffMember;
use App\Services\Staff\PayrollService;
use App\Services\Staff\StaffSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class StaffAttendanceController extends StaffBaseController
{
    public const STATUSES = ['present', 'absent', 'half_day', 'leave', 'off'];

    /** Daily sheet: every active staff member with their entry for the date (if any). */
    public function day(Request $request)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $date = $request->input('date', now()->toDateString());
        $members = StaffMember::where('shop_id', $shop->id)->where('is_active', true)
            ->with('type:id,name')->orderBy('name')->get(['id', 'name', 'staff_type_id', 'phone']);
        $entries = StaffAttendance::where('shop_id', $shop->id)->whereDate('date', $date)->get()->keyBy('staff_member_id');

        $rows = $members->map(function ($m) use ($entries) {
            $e = $entries->get($m->id);
            return [
                'staff_member_id' => $m->id,
                'name' => $m->name,
                'type' => $m->type?->name,
                'status' => $e?->status,
                'check_in' => $e?->check_in ? substr($e->check_in, 0, 5) : null,
                'check_out' => $e?->check_out ? substr($e->check_out, 0, 5) : null,
                'notes' => $e?->notes,
                'source' => $e?->source,
            ];
        });

        return $this->ok(['date' => $date, 'rows' => $rows]);
    }

    /** Save the daily sheet (insert or update one row per staff member per day). */
    public function saveDay(Request $request)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $v = Validator::make($request->all(), [
            'date' => 'required|date|before_or_equal:today',
            'records' => 'required|array|max:500',
            'records.*.staff_member_id' => 'required|integer',
            'records.*.status' => 'nullable|in:' . implode(',', self::STATUSES),
            'records.*.check_in' => 'nullable|date_format:H:i',
            'records.*.check_out' => 'nullable|date_format:H:i',
            'records.*.notes' => 'nullable|string|max:255',
        ]);
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());

        $validIds = StaffMember::where('shop_id', $shop->id)->pluck('id')->all();
        $saved = 0;

        DB::transaction(function () use ($request, $shop, $validIds, &$saved) {
            foreach ($request->records as $r) {
                if (!in_array((int) $r['staff_member_id'], $validIds, true)) continue;

                if (empty($r['status'])) {
                    // Cleared: remove the entry for that day
                    StaffAttendance::where('shop_id', $shop->id)->where('staff_member_id', $r['staff_member_id'])
                        ->whereDate('date', $request->date)->delete();
                    continue;
                }

                StaffAttendance::updateOrCreate(
                    ['staff_member_id' => (int) $r['staff_member_id'], 'date' => $request->date],
                    [
                        'shop_id' => $shop->id,
                        'status' => $r['status'],
                        'check_in' => $r['check_in'] ?? null,
                        'check_out' => $r['check_out'] ?? null,
                        'notes' => $r['notes'] ?? null,
                        'source' => 'admin',
                        'marked_by' => $request->user()->id,
                    ]
                );
                $saved++;
            }
        });

        return $this->ok(['saved' => $saved], 'Attendance saved');
    }

    /** Monthly summary per staff member, using the same rules as payroll. */
    public function monthly(Request $request)
    {
        $shop = $this->shopOr422($request);
        if (!$shop instanceof \App\Models\Shop) return $shop;

        $period = $request->input('period', now()->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $period)) return $this->fail('Period must be YYYY-MM');

        $settings = StaffSettings::get($shop->id);
        $members = StaffMember::where('shop_id', $shop->id)->where('is_active', true)->with('type:id,name')->orderBy('name')->get();

        $daysInMonth = \Carbon\Carbon::createFromFormat('Y-m-d', $period . '-01')->daysInMonth;
        $grid = StaffAttendance::where('shop_id', $shop->id)
            ->where('date', 'like', $period . '-%')
            ->get(['staff_member_id', 'date', 'status'])
            ->groupBy('staff_member_id');

        $rows = $members->map(function ($m) use ($period, $settings, $grid) {
            $days = [];
            foreach ($grid->get($m->id, collect()) as $e) {
                $days[(int) substr($e->date->format('Y-m-d'), 8, 2)] = $e->status;
            }
            return [
                'staff_member_id' => $m->id,
                'name' => $m->name,
                'type' => $m->type?->name,
                'summary' => PayrollService::attendanceSummary($m, $period, $settings),
                'days' => $days,
            ];
        });

        return $this->ok(['period' => $period, 'days_in_month' => $daysInMonth, 'rows' => $rows]);
    }
}
