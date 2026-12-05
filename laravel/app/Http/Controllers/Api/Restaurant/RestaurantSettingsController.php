<?php

namespace App\Http\Controllers\Api\Restaurant;

use App\Models\ExpenseCategory;
use App\Models\Restaurant\MenuCategory;
use App\Models\Restaurant\MenuItem;
use App\Services\Restaurant\RestaurantSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RestaurantSettingsController extends RestaurantBaseController
{
    public function show(Request $request)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        return $this->ok([
            'settings' => RestaurantSettings::get($shop->id),
            'shop' => [
                'id' => $shop->id,
                'name' => $shop->name,
                'phone' => $shop->phone,
                'address' => $shop->address,
                'logo' => $shop->logo,
                'logo_url' => $shop->logo ? Storage::disk('public')->url($shop->logo) : null,
            ],
            'menu_is_empty' => !MenuCategory::where('shop_id', $shop->id)->exists(),
        ]);
    }

    public function update(Request $request)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $saved = RestaurantSettings::save($shop->id, (array) $request->input('settings', $request->all()));
        return $this->ok(['settings' => $saved], 'Settings saved');
    }

    /**
     * Starter template: pre-fills an EMPTY menu with editable sample data
     * (BBQ & karahi) plus common restaurant expense categories.
     * Insert-only, and refuses to run if the shop already has a menu.
     */
    public function starterMenu(Request $request)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        if (MenuCategory::where('shop_id', $shop->id)->exists()) {
            return $this->fail('This shop already has a menu. The starter menu is only for an empty menu.');
        }

        $template = [
            ['BBQ', 'باربی کیو', '#DC2626', [
                ['Chicken Tikka', 'چکن تکہ', 450, 280, 'piece'],
                ['Chicken Malai Boti', 'چکن ملائی بوٹی', 650, 400, 'plate'],
                ['Seekh Kabab', 'سیخ کباب', 600, 360, 'plate'],
                ['Mutton Chops', 'مٹن چانپ', 1800, 1200, 'plate'],
            ]],
            ['Karahi', 'کڑاہی', '#EA580C', [
                ['Chicken Karahi (Half)', 'چکن کڑاہی ہاف', 1300, 800, 'half'],
                ['Chicken Karahi (Full)', 'چکن کڑاہی فل', 2400, 1500, 'full'],
                ['Mutton Karahi (Half)', 'مٹن کڑاہی ہاف', 2600, 1800, 'half'],
                ['Mutton Karahi (Full)', 'مٹن کڑاہی فل', 4900, 3400, 'full'],
            ]],
            ['Fish', 'مچھلی', '#0284C7', [
                ['Fried Fish (per kg)', 'فرائی فش فی کلو', 2800, 1800, 'kg', true],
                ['Grilled Fish (per kg)', 'گرلڈ فش فی کلو', 3000, 1900, 'kg', true],
            ]],
            ['Bread & Rice', 'روٹی اور چاول', '#CA8A04', [
                ['Roti', 'روٹی', 30, 12, 'piece'],
                ['Naan', 'نان', 50, 20, 'piece'],
                ['Chicken Pulao', 'چکن پلاؤ', 450, 250, 'plate'],
            ]],
            ['Drinks', 'مشروبات', '#16A34A', [
                ['Soft Drink 500ml', 'کولڈ ڈرنک', 150, 110, 'bottle'],
                ['Mineral Water', 'منرل واٹر', 100, 60, 'bottle'],
                ['Doodh Patti Chai', 'دودھ پتی چائے', 120, 50, 'cup'],
            ]],
        ];

        DB::transaction(function () use ($shop, $template) {
            foreach ($template as $ci => [$name, $nameUr, $color, $items]) {
                $cat = MenuCategory::create([
                    'shop_id' => $shop->id,
                    'name' => $name,
                    'name_ur' => $nameUr,
                    'color' => $color,
                    'sort_order' => $ci,
                    'is_active' => true,
                ]);
                foreach ($items as $ii => $it) {
                    MenuItem::create([
                        'shop_id' => $shop->id,
                        'category_id' => $cat->id,
                        'name' => $it[0],
                        'name_ur' => $it[1],
                        'price' => $it[2],
                        'cost_price' => $it[3],
                        'unit' => $it[4],
                        'allow_decimal_qty' => $it[5] ?? false,
                        'is_available' => true,
                        'sort_order' => $ii,
                    ]);
                }
            }

            foreach (['Kitchen Supplies (Sabzi, Gosht)', 'Milk (Doodh)', 'Gas & Electricity', 'Staff Salaries', 'Rent', 'Petrol & Delivery', 'Repair & Maintenance'] as $expName) {
                $slug = Str::slug($expName);
                $exists = ExpenseCategory::where('shop_id', $shop->id)->where('slug', $slug)->exists();
                if (!$exists) {
                    ExpenseCategory::create([
                        'shop_id' => $shop->id,
                        'shop_type' => self::SHOP_TYPE_SLUG,
                        'name' => $expName,
                        'slug' => $slug,
                        'is_active' => true,
                    ]);
                }
            }
        });

        return $this->ok(null, 'Starter menu added. Edit prices and items any time.', 201);
    }
}
