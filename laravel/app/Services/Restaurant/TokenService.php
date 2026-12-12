<?php

namespace App\Services\Restaurant;

use Illuminate\Support\Facades\DB;

/**
 * Daily token numbers per shop (1, 2, 3 ... resets every day).
 * Atomic: the counter row is locked, so two cashiers can never get the same token.
 * Must be called inside a DB transaction.
 */
class TokenService
{
    public static function next(int $shopId, string $date): int
    {
        DB::table('restaurant_token_counters')->insertOrIgnore([
            'shop_id' => $shopId,
            'counter_date' => $date,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $row = DB::table('restaurant_token_counters')
            ->where('shop_id', $shopId)
            ->where('counter_date', $date)
            ->lockForUpdate()
            ->first();

        $next = ((int) $row->last_number) + 1;

        DB::table('restaurant_token_counters')
            ->where('id', $row->id)
            ->update(['last_number' => $next, 'updated_at' => now()]);

        return $next;
    }

    /** Daily token number of a kitchen station (its own series, e.g. F-001, F-002 ...). */
    public static function nextForStation(int $shopId, string $station, string $date): int
    {
        DB::table('restaurant_station_token_counters')->insertOrIgnore([
            'shop_id' => $shopId,
            'station' => $station,
            'counter_date' => $date,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $row = DB::table('restaurant_station_token_counters')
            ->where('shop_id', $shopId)->where('station', $station)->where('counter_date', $date)
            ->lockForUpdate()->first();
        $next = ((int) $row->last_number) + 1;
        DB::table('restaurant_station_token_counters')->where('id', $row->id)->update(['last_number' => $next, 'updated_at' => now()]);
        return $next;
    }

    public static function stationLabel(int $number, array $station, array $settings): string
    {
        $digits = (int) ($settings['token_digits'] ?? 3);
        $prefix = trim((string) ($station['token_prefix'] ?? ''));
        return ($prefix !== '' ? $prefix . '-' : '') . str_pad((string) $number, $digits, '0', STR_PAD_LEFT);
    }

    public static function label(int $number, array $settings): string
    {
        $digits = (int) ($settings['token_digits'] ?? 3);
        return ($settings['token_prefix'] ?? '') . str_pad((string) $number, $digits, '0', STR_PAD_LEFT);
    }
}
