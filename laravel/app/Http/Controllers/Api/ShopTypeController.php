<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ShopType;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ShopTypeController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $shopTypes = ShopType::when($request->search, function($query) use ($request) {
                return $query->where('name', 'LIKE', "%{$request->search}%");
            })
            ->when($request->is_active !== null, function($query) use ($request) {
                return $query->where('is_active', $request->is_active);
            })
            ->orderBy($request->sort_by ?? 'id', $request->sort_order ?? 'desc')
            ->paginate($request->per_page ?? 15);

        return $this->paginated($shopTypes, 'Shop types retrieved successfully');
    }

    public function show(Request $request, $id)
    {
        $shopType = ShopType::find($id);

        if (!$shopType) {
            return $this->error('Shop type not found', 404);
        }

        return $this->success($shopType, 'Shop type retrieved successfully');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|unique:shop_types,slug',
            'description' => 'nullable|string',
            'icon' => 'nullable|string',
            'is_active' => 'boolean'
        ]);

        if ($validator->fails()) {
            return $this->error('Validation failed', 422, $validator->errors());
        }

        $shopType = ShopType::create([
            'name' => $request->name,
            'slug' => $request->slug ?? Str::slug($request->name),
            'description' => $request->description,
            'icon' => $request->icon,
            'is_active' => $request->is_active ?? true
        ]);

        return $this->success($shopType, 'Shop type created successfully', 201);
    }

    public function update(Request $request, $id)
    {
        $shopType = ShopType::find($id);

        if (!$shopType) {
            return $this->error('Shop type not found', 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|unique:shop_types,slug,' . $id,
            'description' => 'nullable|string',
            'icon' => 'nullable|string',
            'is_active' => 'boolean'
        ]);

        if ($validator->fails()) {
            return $this->error('Validation failed', 422, $validator->errors());
        }

        $shopType->update([
            'name' => $request->name,
            'slug' => $request->slug ?? Str::slug($request->name),
            'description' => $request->description,
            'icon' => $request->icon,
            'is_active' => $request->is_active ?? true
        ]);

        return $this->success($shopType, 'Shop type updated successfully');
    }

    public function destroy(Request $request, $id)
    {
        $shopType = ShopType::find($id);

        if (!$shopType) {
            return $this->error('Shop type not found', 404);
        }

        if ($shopType->shops()->count() > 0) {
            return $this->error('Cannot delete shop type with existing shops', 400);
        }

        $shopType->delete();

        return $this->success(null, 'Shop type deleted successfully');
    }
}