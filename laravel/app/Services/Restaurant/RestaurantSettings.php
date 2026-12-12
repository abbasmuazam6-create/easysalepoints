<?php

namespace App\Services\Restaurant;

use App\Models\ShopSetting;

/**
 * Restaurant settings, stored as ONE json row in the existing shop_settings
 * table (key = "restaurant_settings"). Nothing business-specific is hardcoded:
 * every value below is only a default that the owner can change.
 */
class RestaurantSettings
{
    public const KEY = 'restaurant_settings';

    public static function defaults(): array
    {
        return [
            // Tokens
            'token_prefix' => '',
            'token_digits' => 3,

            // Money
            'currency' => 'Rs',
            'tax_percent' => 0,
            'tax_label' => 'GST',
            'service_charge_percent' => 0,   // applied to dine-in only
            'delivery_fee' => 0,             // default fee for delivery orders
            'max_discount_percent' => 100,   // cap for a single bill

            // Order types the shop offers
            'order_types' => [
                ['key' => 'dine_in', 'label' => 'Dine-In', 'active' => true],
                ['key' => 'takeaway', 'label' => 'Takeaway', 'active' => true],
                ['key' => 'delivery', 'label' => 'Delivery', 'active' => true],
            ],

            // Tables (simple list of names; floor plan comes later)
            'tables' => ['T1', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'T8', 'T9', 'T10'],

            // Payment methods (static QR + manual confirmation in release 1)
            'payment_methods' => [
                ['key' => 'cash', 'label' => 'Cash', 'active' => true, 'requires_reference' => false],
                ['key' => 'easypaisa', 'label' => 'Easypaisa', 'active' => true, 'requires_reference' => true],
                ['key' => 'jazzcash', 'label' => 'JazzCash', 'active' => true, 'requires_reference' => true],
                ['key' => 'raast', 'label' => 'Raast QR', 'active' => true, 'requires_reference' => true],
                ['key' => 'card', 'label' => 'Card', 'active' => true, 'requires_reference' => false],
            ],

            // Udhaar: allow putting a bill on a customer's khata (shows in Customer Receipts)
            'allow_credit' => true,

            // Inventory: when a bill is paid, deduct the recipe ingredients of each item from stock
            'deduct_stock_on_sale' => true,

            // Printing
            'receipt_copies' => 1,
            'kot_copies' => 1,
            'cashier_can_change_copies' => true,
            'auto_print_kot' => true,
            'auto_print_receipt' => true,
            'paper_width_mm' => 80,
            'receipt_language' => 'en',      // en, ur, both
            'receipt_style' => 'bold',       // bold (black headings) or light (outlines, less ink)
            'receipt_fit' => 'exact',        // exact: page length = bill; printer: driver's roll size decides
            'receipt_print_width_mm' => 0,   // 0 = automatic; smaller (e.g. 68) when the printer cuts the sides
            'receipt_offset_mm' => 0,        // move the bill left (-) or right (+) on the paper, -12..12 mm
            'receipt_header' => '',
            'receipt_footer' => 'Thank you! Please come again.',
            'show_logo_on_receipt' => true,
            'show_duplicate_on_reprint' => true, // print "DUPLICATE COPY" on reprinted bills
            'kitchen_flow' => true,          // false = busy counter: KOT and bill print, orders are saved as ready + served
            // Extra kitchen stations with their own KOT and token series, e.g.
            // [{"key":"fish","name":"Fish counter","token_prefix":"F","category_ids":[3],"item_ids":[12],"active":true}]
            // Items not assigned to a station go to the main kitchen.
            'main_kitchen_name' => 'Kitchen',
            'kitchen_stations' => [],
            'payment_qr_text' => '',         // e.g. "Raast ID: 03xx..." printed on bill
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
        $clean = self::sanitize($input);
        $merged = array_replace(self::get($shopId), $clean);

        ShopSetting::updateOrCreate(
            ['shop_id' => $shopId, 'key' => self::KEY],
            ['value' => json_encode($merged), 'type' => 'json']
        );

        return $merged;
    }

    /** Keep only known keys, coerce types, clamp ranges. */
    protected static function sanitize(array $in): array
    {
        $d = self::defaults();
        $out = [];

        foreach ($in as $key => $value) {
            if (!array_key_exists($key, $d)) {
                continue;
            }
            $default = $d[$key];

            if (is_bool($default)) {
                $out[$key] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            } elseif (is_int($default) || is_float($default)) {
                $out[$key] = is_numeric($value) ? $value + 0 : $default;
            } elseif (is_array($default)) {
                $out[$key] = is_array($value) ? array_values($value) : $default;
            } else {
                $out[$key] = mb_substr(trim((string) ($value ?? '')), 0, 500);
            }
        }

        $clamp = fn ($v, $min, $max) => max($min, min($max, $v));
        foreach (['tax_percent', 'service_charge_percent', 'max_discount_percent'] as $k) {
            if (isset($out[$k])) $out[$k] = $clamp((float) $out[$k], 0, 100);
        }
        foreach (['receipt_copies', 'kot_copies'] as $k) {
            if (isset($out[$k])) $out[$k] = (int) $clamp((int) $out[$k], 0, 3);
        }
        if (isset($out['token_digits'])) $out['token_digits'] = (int) $clamp((int) $out['token_digits'], 1, 6);
        if (isset($out['delivery_fee'])) $out['delivery_fee'] = max(0, (float) $out['delivery_fee']);
        if (isset($out['paper_width_mm'])) $out['paper_width_mm'] = in_array((int) $out['paper_width_mm'], [58, 80], true) ? (int) $out['paper_width_mm'] : 80;
        if (isset($out['receipt_print_width_mm'])) {
            $w = (int) $out['receipt_print_width_mm'];
            $out['receipt_print_width_mm'] = ($w >= 40 && $w <= 80) ? $w : 0;
        }
        if (isset($out['receipt_offset_mm'])) {
            $out['receipt_offset_mm'] = max(-12, min(12, (int) $out['receipt_offset_mm']));
        }
        if (isset($out['receipt_fit']) && !in_array($out['receipt_fit'], ['exact', 'printer'], true)) {
            $out['receipt_fit'] = 'exact';
        }
        if (isset($out['receipt_style']) && !in_array($out['receipt_style'], ['bold', 'light'], true)) {
            $out['receipt_style'] = 'bold';
        }
        if (isset($out['receipt_language']) && !in_array($out['receipt_language'], ['en', 'ur', 'both'], true)) {
            $out['receipt_language'] = 'en';
        }
        if (isset($out['kitchen_stations'])) {
            $seen = [];
            $out['kitchen_stations'] = array_values(array_filter(array_map(function ($st) use (&$seen) {
                if (!is_array($st) || trim((string) ($st['name'] ?? '')) === '') return null;
                $key = \Illuminate\Support\Str::slug((string) ($st['key'] ?? '') ?: (string) $st['name']) ?: 'station';
                while (isset($seen[$key]) || $key === 'main') $key .= '-2';
                $seen[$key] = true;
                return [
                    'key' => mb_substr($key, 0, 40),
                    'name' => mb_substr(trim((string) $st['name']), 0, 60),
                    'token_prefix' => mb_substr(preg_replace('/[^A-Za-z0-9]/', '', (string) ($st['token_prefix'] ?? '')), 0, 4),
                    'category_ids' => array_values(array_unique(array_map('intval', (array) ($st['category_ids'] ?? [])))),
                    'item_ids' => array_values(array_unique(array_map('intval', (array) ($st['item_ids'] ?? [])))),
                    'active' => !isset($st['active']) || filter_var($st['active'], FILTER_VALIDATE_BOOLEAN),
                ];
            }, $out['kitchen_stations'])));
        }
        if (isset($out['tables'])) {
            $out['tables'] = array_values(array_filter(array_map(fn ($t) => mb_substr(trim((string) $t), 0, 50), $out['tables'])));
        }
        foreach (['order_types', 'payment_methods'] as $listKey) {
            if (!isset($out[$listKey])) continue;
            $out[$listKey] = array_values(array_filter(array_map(function ($row) use ($listKey) {
                if (!is_array($row) || empty($row['key'])) return null;
                $clean = [
                    'key' => preg_replace('/[^a-z0-9_]/', '', strtolower((string) $row['key'])),
                    'label' => mb_substr(trim((string) ($row['label'] ?? $row['key'])), 0, 50),
                    'active' => filter_var($row['active'] ?? true, FILTER_VALIDATE_BOOLEAN),
                ];
                if ($listKey === 'payment_methods') {
                    $clean['requires_reference'] = filter_var($row['requires_reference'] ?? false, FILTER_VALIDATE_BOOLEAN);
                }
                return $clean['key'] ? $clean : null;
            }, $out[$listKey])));
        }

        return $out;
    }

    public static function activeKeys(array $settings, string $listKey): array
    {
        return array_values(array_map(
            fn ($r) => $r['key'],
            array_filter($settings[$listKey] ?? [], fn ($r) => !empty($r['active']))
        ));
    }
}
