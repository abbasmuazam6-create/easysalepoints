<?php

namespace App\Http\Controllers\Api\Restaurant;

use App\Models\Restaurant\MenuCategory;
use App\Models\Restaurant\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class RestaurantMenuController extends RestaurantBaseController
{
    /** Columns that are NOT NULL in the database (they have defaults instead). */
    protected const ITEM_NOT_NULL = ['name', 'price', 'unit', 'allow_decimal_qty', 'is_available', 'sort_order'];

    /** Remove null values for NOT NULL columns so the database default is used. */
    protected function dropNulls(array $data, array $keys): array
    {
        foreach ($keys as $k) {
            if (array_key_exists($k, $data) && $data[$k] === null) unset($data[$k]);
        }
        return $data;
    }

    // ============================================================
    // POS MENU (available items only, grouped by category)
    // ============================================================
    public function posMenu(Request $request)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $categories = MenuCategory::where('shop_id', $shop->id)
            ->where('is_active', true)
            ->orderBy('sort_order')->orderBy('name')
            ->get(['id', 'name', 'name_ur', 'color', 'sort_order']);

        $items = MenuItem::where('shop_id', $shop->id)
            ->orderBy('sort_order')->orderBy('name')
            ->get(['id', 'category_id', 'name', 'name_ur', 'price', 'unit', 'allow_decimal_qty', 'image', 'is_available', 'kitchen_station', 'sort_order']);

        return $this->ok(['categories' => $categories, 'items' => $items]);
    }

    // ============================================================
    // CATEGORIES
    // ============================================================
    public function categories(Request $request)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $rows = MenuCategory::where('shop_id', $shop->id)
            ->withCount('items')
            ->orderBy('sort_order')->orderBy('name')
            ->get();

        return $this->ok($rows);
    }

    public function storeCategory(Request $request)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $v = Validator::make($request->all(), $this->categoryRules());
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());

        $row = MenuCategory::create(array_merge($this->dropNulls($v->validated(), ['sort_order', 'is_active']), ['shop_id' => $shop->id]));
        return $this->ok($row, 'Category created', 201);
    }

    public function updateCategory(Request $request, $id)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $row = MenuCategory::where('shop_id', $shop->id)->findOrFail($id);
        $v = Validator::make($request->all(), $this->categoryRules(true));
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());

        $row->update($this->dropNulls($v->validated(), ['name', 'sort_order', 'is_active']));
        return $this->ok($row->fresh(), 'Category updated');
    }

    public function destroyCategory(Request $request, $id)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $row = MenuCategory::where('shop_id', $shop->id)->findOrFail($id);
        if (MenuItem::where('shop_id', $shop->id)->where('category_id', $row->id)->exists()) {
            return $this->fail('Move or delete the items in this category first.');
        }
        $row->delete();
        return $this->ok(null, 'Category deleted');
    }

    protected function categoryRules(bool $update = false): array
    {
        $req = $update ? 'sometimes|required' : 'required';
        return [
            'name' => "$req|string|max:100",
            'name_ur' => 'nullable|string|max:100',
            'color' => 'nullable|string|max:20',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ];
    }

    // ============================================================
    // ITEMS
    // ============================================================
    public function items(Request $request)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $q = MenuItem::where('shop_id', $shop->id)->with('category:id,name');
        if ($request->filled('category_id')) $q->where('category_id', $request->category_id);
        if ($request->filled('search')) {
            $s = $request->search;
            $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('name_ur', 'like', "%{$s}%"));
        }

        return $this->ok($q->orderBy('sort_order')->orderBy('name')->get());
    }

    public function storeItem(Request $request)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $v = Validator::make($request->all(), $this->itemRules($shop->id));
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());

        $row = MenuItem::create(array_merge($this->dropNulls($v->validated(), self::ITEM_NOT_NULL), ['shop_id' => $shop->id]));
        return $this->ok($row->load('category:id,name'), 'Item created', 201);
    }

    public function updateItem(Request $request, $id)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $row = MenuItem::where('shop_id', $shop->id)->findOrFail($id);
        $v = Validator::make($request->all(), $this->itemRules($shop->id, true));
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());

        $row->update($this->dropNulls($v->validated(), self::ITEM_NOT_NULL));
        return $this->ok($row->fresh()->load('category:id,name'), 'Item updated');
    }

    public function toggleItem(Request $request, $id)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $row = MenuItem::where('shop_id', $shop->id)->findOrFail($id);
        $row->update(['is_available' => !$row->is_available]);
        return $this->ok($row->fresh(), $row->is_available ? 'Item is available' : 'Item marked sold out');
    }

    public function destroyItem(Request $request, $id)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        // Soft delete: old bills keep their own snapshot of name and price
        MenuItem::where('shop_id', $shop->id)->findOrFail($id)->delete();
        return $this->ok(null, 'Item deleted');
    }

    public function uploadItemImage(Request $request, $id)
    {
        $shop = $this->restaurantShop($request);
        if (!$shop) return $this->notRestaurant();

        $row = MenuItem::where('shop_id', $shop->id)->findOrFail($id);
        $v = Validator::make($request->all(), [
            'image' => 'required|file|mimes:jpg,jpeg,png,webp|max:3072',
        ]);
        if ($v->fails()) return $this->fail('Validation failed', 422, $v->errors());

        $path = $request->file('image')->store("restaurant/{$shop->id}/menu", 'public');
        if ($row->image && Storage::disk('public')->exists($row->image)) {
            Storage::disk('public')->delete($row->image);
        }
        $row->update(['image' => $path]);

        return $this->ok($row->fresh(), 'Photo uploaded');
    }

    protected function itemRules(int $shopId, bool $update = false): array
    {
        $req = $update ? 'sometimes|required' : 'required';
        return [
            'category_id' => ['nullable', 'integer', Rule::exists('restaurant_menu_categories', 'id')->where('shop_id', $shopId)->whereNull('deleted_at')],
            'name' => "$req|string|max:150",
            'name_ur' => 'nullable|string|max:150',
            'description' => 'nullable|string|max:1000',
            'price' => "$req|numeric|min:0|max:9999999",
            'cost_price' => 'nullable|numeric|min:0|max:9999999',
            'unit' => 'nullable|string|max:30',
            'allow_decimal_qty' => 'nullable|boolean',
            'kitchen_station' => 'nullable|string|max:50',
            'is_available' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ];
    }
}
