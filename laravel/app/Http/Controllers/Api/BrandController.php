<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class BrandController extends Controller
{
    public function index(Request $request)
    {
        try {
            $shop = $this->resolveShop($request);
            
            if (!$shop) {
                return response()->json([
                    'success' => false,
                    'message' => 'No shop selected'
                ], 422);
            }
            
            $shopId = $shop->id;

            $brands = Brand::where('shop_id', $shopId)
                ->when($request->search, function($query) use ($request) {
                    return $query->where('name', 'LIKE', "%{$request->search}%");
                })
                ->when($request->is_active !== null, function($query) use ($request) {
                    return $query->where('is_active', $request->is_active);
                })
                ->orderBy($request->sort_by ?? 'id', $request->sort_order ?? 'desc')
                ->paginate($request->per_page ?? 15);

            return response()->json([
                'success' => true,
                'message' => 'Brands retrieved successfully',
                'data' => $brands,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function show(Request $request, $id)
    {
        try {
            $shop = $this->resolveShop($request);
            
            if (!$shop) {
                return response()->json([
                    'success' => false,
                    'message' => 'No shop selected'
                ], 422);
            }
            
            $shopId = $shop->id;

            $brand = Brand::where('shop_id', $shopId)->find($id);

            if (!$brand) {
                return response()->json([
                    'success' => false,
                    'message' => 'Brand not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Brand retrieved successfully',
                'data' => $brand,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $shop = $this->resolveShop($request);
            
            if (!$shop) {
                return response()->json([
                    'success' => false,
                    'message' => 'No shop selected'
                ], 422);
            }
            
            $shopId = $shop->id;

            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'slug' => 'nullable|string|unique:brands,slug',
                'description' => 'nullable|string',
                'logo' => 'nullable|string',
                'is_active' => 'boolean'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $brand = Brand::create([
                'shop_id' => $shopId,
                'name' => $request->name,
                'slug' => $request->slug ?? Str::slug($request->name),
                'description' => $request->description,
                'logo' => $request->logo,
                'is_active' => $request->is_active ?? true
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Brand created successfully',
                'data' => $brand,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $shop = $this->resolveShop($request);
            
            if (!$shop) {
                return response()->json([
                    'success' => false,
                    'message' => 'No shop selected'
                ], 422);
            }
            
            $shopId = $shop->id;

            $brand = Brand::where('shop_id', $shopId)->find($id);

            if (!$brand) {
                return response()->json([
                    'success' => false,
                    'message' => 'Brand not found'
                ], 404);
            }

            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'slug' => 'nullable|string|unique:brands,slug,' . $id,
                'description' => 'nullable|string',
                'logo' => 'nullable|string',
                'is_active' => 'boolean'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $brand->update([
                'name' => $request->name,
                'slug' => $request->slug ?? Str::slug($request->name),
                'description' => $request->description,
                'logo' => $request->logo,
                'is_active' => $request->is_active ?? true
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Brand updated successfully',
                'data' => $brand,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function destroy(Request $request, $id)
    {
        try {
            $shop = $this->resolveShop($request);
            
            if (!$shop) {
                return response()->json([
                    'success' => false,
                    'message' => 'No shop selected'
                ], 422);
            }
            
            $shopId = $shop->id;

            $brand = Brand::where('shop_id', $shopId)->find($id);

            if (!$brand) {
                return response()->json([
                    'success' => false,
                    'message' => 'Brand not found'
                ], 404);
            }

            if ($brand->products()->count() > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete brand with associated products'
                ], 400);
            }

            $brand->delete();

            return response()->json([
                'success' => true,
                'message' => 'Brand deleted successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}