<?php

namespace App\Services\Staff;

use App\Models\ShopSetting;

/**
 * Staff / payroll rules, configured by the admin per shop.
 * Stored as one json row in the existing shop_settings table (key = "staff_settings").
 */
class StaffSettings
{
    public const KEY = 'staff_settings';

    public static function defaults(): array
    {
        return [
            // Master switch: when false, salary is never cut for attendance
            'deductions_enabled' => false,

            // What is deducted when deductions are enabled
            'deduct_absent_days' => true,
            'deduct_half_days' => true,
            'half_day_value' => 0.5,           // a half day counts as 0.5 day worked
            'paid_leaves_per_month' => 0,      // leaves up to this number are not deducted
            'unmarked_days_as' => 'present',   // present | absent (days with no attendance entry)

            // How one day's pay is calculated: salary / days in that month, or salary / fixed number
            'day_rate_basis' => 'fixed',       // fixed | month_days
            'day_rate_days' => 30,

            // Advances
            'deduct_advances_automatically' => true,

            // Accounting: salary + advance payments are added to Expenses (so profit is correct)
            'record_as_expense' => true,
            'salary_expense_category' => 'Staff Salaries',
            'advance_expense_category' => 'Staff Advances',
        ];
    }

    public static function get(int $shopId): array
    {
        $row = ShopSetting::where('shop_id', $shopId)->where('key', self::KEY)->first();
        $saved = $row ? (json_decode((string) $row->value, true) ?: []) : [];

        return array_replace(self::defaults(), array_intersect_key($saved, self::defaults()));
    }

    public static function save(int $shopId, array $input): array
    {
        $d = self::defaults();
        $clean = [];
        foreach ($input as $k => $v) {
            if (!array_key_exists($k, $d)) continue;
            $def = $d[$k];
            if (is_bool($def)) {
                $clean[$k] = filter_var($v, FILTER_VALIDATE_BOOLEAN);
            } elseif (is_int($def) || is_float($def)) {
                $clean[$k] = is_numeric($v) ? $v + 0 : $def;
            } else {
                $clean[$k] = mb_substr(trim((string) $v), 0, 100);
            }
        }

        if (isset($clean['half_day_value'])) $clean['half_day_value'] = max(0, min(1, (float) $clean['half_day_value']));
        if (isset($clean['paid_leaves_per_month'])) $clean['paid_leaves_per_month'] = max(0, min(31, (int) $clean['paid_leaves_per_month']));
        if (isset($clean['day_rate_days'])) $clean['day_rate_days'] = max(1, min(31, (int) $clean['day_rate_days']));
        if (isset($clean['unmarked_days_as']) && !in_array($clean['unmarked_days_as'], ['present', 'absent'], true)) $clean['unmarked_days_as'] = 'present';
        if (isset($clean['day_rate_basis']) && !in_array($clean['day_rate_basis'], ['fixed', 'month_days'], true)) $clean['day_rate_basis'] = 'fixed';
        foreach (['salary_expense_category', 'advance_expense_category'] as $k) {
            if (isset($clean[$k]) && $clean[$k] === '') unset($clean[$k]);
        }

        $merged = array_replace(self::get($shopId), $clean);
        ShopSetting::updateOrCreate(
            ['shop_id' => $shopId, 'key' => self::KEY],
            ['value' => json_encode($merged), 'type' => 'json']
        );

        return $merged;
    }
}
