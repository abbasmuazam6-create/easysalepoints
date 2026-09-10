<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Brand;
use App\Models\Location;
use App\Models\StockMovement;
use App\Models\DamagedItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;


class ProductController extends Controller
{
public function index(Request $request)
{
    try {
        $shop = $this->resolveShop($request);

        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        $shopType = $shop->shopType?->slug ?? 'auto-parts';
        $locationId = $request->location_id;

        $query = Product::where('shop_id', $shop->id)->with(['brand', 'category']);

        // Search
        if ($request->search) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'ILIKE', "%{$searchTerm}%")
                  ->orWhere('sku', 'ILIKE', "%{$searchTerm}%")
                  ->orWhere('barcode', 'ILIKE', "%{$searchTerm}%")
                  ->orWhere('vehicle', 'ILIKE', "%{$searchTerm}%");
            });
        }

        if ($request->brand_id) $query->where('brand_id', $request->brand_id);
        if ($request->category_id) $query->where('category_id', $request->category_id);
        
        // Filter products by location using stock_movements
        if ($locationId) {
            $query->whereHas('stockMovements', function ($q) use ($locationId) {
                $q->where('location_id', $locationId)
                  ->where('quantity', '>', 0);
            });
        }
        
        if ($request->shop_type) $query->where('shop_type', $request->shop_type);

        // ✅ FIXED: Status filter for both Auto Parts and Fodder
        if ($request->status) {
            if ($locationId) {
                // Location-specific status filter (Auto Parts only)
                if ($request->status === 'in-stock') {
                    $query->whereHas('stockMovements', function ($q) use ($locationId) {
                        $q->where('location_id', $locationId)
                          ->where('quantity', '>', 0);
                    });
                } elseif ($request->status === 'low-stock') {
                    $query->whereHas('stockMovements', function ($q) use ($locationId) {
                        $q->where('location_id', $locationId)
                          ->where('quantity', '>', 0);
                    })->whereHas('stockMovements', function ($q) use ($locationId) {
                        $q->where('location_id', $locationId)
                          ->selectRaw('SUM(quantity) as total')
                          ->havingRaw('SUM(quantity) <= products.minimum_stock')
                          ->groupBy('product_id');
                    });
                } elseif ($request->status === 'out-of-stock') {
                    $query->whereDoesntHave('stockMovements', function ($q) use ($locationId) {
                        $q->where('location_id', $locationId)
                          ->where('quantity', '>', 0);
                    });
                }
            } else {
                // ✅ FIXED: Total stock status filter (supports Fodder)
                if ($request->status === 'in-stock') {
                    $query->where(function ($q) {
                        $q->where('stock_quantity', '>', 0)
                          ->orWhere('stock_quantity_1', '>', 0)
                          ->orWhere('stock_quantity_2', '>', 0);
                    });
                } elseif ($request->status === 'low-stock') {
                    $query->where(function ($q) {
                        // Auto Parts: stock_quantity > 0 AND <= minimum_stock
                        $q->orWhere(function ($sub) {
                            $sub->where('stock_quantity', '>', 0)
                                ->whereColumn('stock_quantity', '<=', 'minimum_stock');
                        });
                        // Fodder: stock_quantity_1 > 0 AND <= minimum_stock
                        $q->orWhere(function ($sub) {
                            $sub->where('stock_quantity_1', '>', 0)
                                ->whereColumn('stock_quantity_1', '<=', 'minimum_stock');
                        });
                        // Fodder: stock_quantity_2 > 0 AND <= minimum_stock
                        $q->orWhere(function ($sub) {
                            $sub->where('stock_quantity_2', '>', 0)
                                ->whereColumn('stock_quantity_2', '<=', 'minimum_stock');
                        });
                    });
                } elseif ($request->status === 'out-of-stock') {
                    $query->where(function ($q) {
                        $q->where('stock_quantity', '<=', 0)
                          ->where('stock_quantity_1', '<=', 0)
                          ->where('stock_quantity_2', '<=', 0);
                    });
                }
            }
        }

        if ($request->min_price) $query->where('selling_price', '>=', $request->min_price);
        if ($request->max_price) $query->where('selling_price', '<=', $request->max_price);

        $products = $query->orderBy('name')->paginate($request->per_page ?? 20);

        // Transform products to show location-specific stock
        $products->getCollection()->transform(function ($product) use ($locationId) {
            if ($locationId) {
                $locationStock = $product->stockMovements()
                    ->where('location_id', $locationId)
                    ->sum('quantity');
                
                $product->stock_quantity = (float) $locationStock;
                
                $product->stock_by_location = collect([
                    [
                        'location_id' => (int) $locationId,
                        'location_name' => $this->getLocationName($locationId),
                        'quantity' => (float) $locationStock,
                    ]
                ])->filter(function ($item) {
                    return $item['quantity'] > 0;
                })->values();
            }
            return $product;
        });

        $summary = [
            'total_products' => Product::where('shop_id', $shop->id)->count(),
            'active_products' => Product::where('shop_id', $shop->id)->where('is_active', true)->count(),
            'low_stock' => Product::where('shop_id', $shop->id)
                ->where(function ($q) {
                    $q->where(function ($sub) {
                        $sub->where('stock_quantity', '>', 0)
                            ->whereColumn('stock_quantity', '<=', 'minimum_stock');
                    })->orWhere(function ($sub) {
                        $sub->where('stock_quantity_1', '>', 0)
                            ->whereColumn('stock_quantity_1', '<=', 'minimum_stock');
                    })->orWhere(function ($sub) {
                        $sub->where('stock_quantity_2', '>', 0)
                            ->whereColumn('stock_quantity_2', '<=', 'minimum_stock');
                    });
                })->count(),
            'out_of_stock' => Product::where('shop_id', $shop->id)
                ->where('stock_quantity', '<=', 0)
                ->where('stock_quantity_1', '<=', 0)
                ->where('stock_quantity_2', '<=', 0)
                ->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $products,
            'summary' => $summary,
            'shop_type' => $shopType,
        ]);
    } catch (\Exception $e) {
        Log::error('Product index error: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

// ✅ Add helper method to get location name
private function getLocationName($locationId)
{
    $location = \App\Models\Location::find($locationId);
    return $location?->name ?? 'Unknown';
}

public function store(Request $request)
{
    try {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'brand_id' => 'nullable|exists:brands,id',
            'category_id' => 'nullable|exists:categories,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'sku' => 'nullable|string',
            'barcode' => 'nullable|string',
            'description' => 'nullable|string',
            'purchase_price' => 'nullable|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
            'stock_quantity' => 'nullable|numeric|min:0',
            'minimum_stock' => 'nullable|numeric|min:0',
            'unit' => 'nullable|string|max:50',
            'unit_1' => 'nullable|string|max:50',
            'unit_2' => 'nullable|string|max:50',
            'unit_1_label' => 'nullable|string|max:50',
            'unit_2_label' => 'nullable|string|max:50',
            'vehicle' => 'nullable|string|max:255',
            'shop_type' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        // ✅ Generate SKU with shop-specific prefix (checking deleted too)
        $sku = $request->sku;
        
        if (!$sku) {
            $shopType = $request->shop_type === 'auto-parts' ? 'AP' : 'FD';
            $prefix = $shopType . '-' . str_pad($shop->id, 2, '0', STR_PAD_LEFT);
            
            // ✅ Get the highest number including soft-deleted
            $maxSku = Product::where('shop_id', $shop->id)
                ->where('sku', 'LIKE', $prefix . '-%')
                ->withTrashed()  // ✅ IMPORTANT: Include soft-deleted
                ->orderBy('sku', 'desc')
                ->value('sku');
            
            if ($maxSku) {
                $parts = explode('-', $maxSku);
                $lastNumber = (int) end($parts);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }
            
            $sku = $prefix . '-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
        }

        // Create product with casted values
        $product = new Product([
            'name' => $request->name,
            'brand_id' => $request->brand_id,
            'category_id' => $request->category_id,
            'supplier_id' => $request->supplier_id,
            'sku' => $sku,
            'barcode' => $request->barcode,
            'description' => $request->description,
            'purchase_price' => (float) ($request->purchase_price ?? 0),
            'selling_price' => (float) ($request->selling_price ?? 0),
            'wholesale_price' => (float) ($request->wholesale_price ?? 0),
            'stock_quantity' => (int) ($request->stock_quantity ?? 0),
            'minimum_stock' => (int) ($request->minimum_stock ?? 0),
            'unit' => $request->unit ?? 'piece',
            'unit_1' => $request->unit_1 ?? 'Bags',
            'unit_2' => $request->unit_2 ?? 'Kgs',
            'unit_1_label' => $request->unit_1_label ?? 'Bags',
            'unit_2_label' => $request->unit_2_label ?? 'Kgs',
            'vehicle' => $request->vehicle,
            'shop_type' => $request->shop_type ?? 'auto-parts',
            'is_active' => $request->is_active ?? true,
        ]);

        $product->shop_id = $shop->id;
        $product->save();

        return response()->json([
            'success' => true,
            'message' => 'Product created successfully',
            'data' => $product->load(['brand', 'category']),
        ], 201);
    } catch (\Exception $e) {
        Log::error('Product store error: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    }
}
public function show(Request $request, $id)
{
    try {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        $product = Product::where('shop_id', $shop->id)
            ->with(['brand', 'category', 'supplier', 'stockMovements.location'])
            ->findOrFail($id);

        return response()->json(['success' => true, 'data' => $product]);
    } catch (\Exception $e) {
        Log::error('Product show error: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

public function update(Request $request, $id)
{
    try {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        $product = Product::where('shop_id', $shop->id)->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'brand_id' => 'nullable|exists:brands,id',
            'category_id' => 'nullable|exists:categories,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'sku' => 'nullable|string|unique:products,sku,' . $id . ',id,shop_id,' . $shop->id,
            'barcode' => 'nullable|string',
            'description' => 'nullable|string',
            'purchase_price' => 'nullable|numeric|min:0',
            'selling_price' => 'nullable|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
            'minimum_stock' => 'nullable|numeric|min:0',
            'unit' => 'nullable|string|max:50',
            'unit_1' => 'nullable|string|max:50',
            'unit_2' => 'nullable|string|max:50',
            'unit_1_label' => 'nullable|string|max:50',
            'unit_2_label' => 'nullable|string|max:50',
            'vehicle' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $product->update($request->only([
            'name', 'brand_id', 'category_id', 'supplier_id',
            'sku', 'barcode', 'description', 'purchase_price', 'selling_price',
            'wholesale_price', 'minimum_stock', 'unit', 
            'unit_1', 'unit_2', 'unit_1_label', 'unit_2_label',
            'vehicle', 'is_active',
        ]));

        return response()->json([
            'success' => true, 'message' => 'Product updated successfully',
            'data' => $product->load(['brand', 'category']),
        ]);
    } catch (\Exception $e) {
        Log::error('Product update error: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

public function destroy(Request $request, $id)
{
    try {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        $product = Product::where('shop_id', $shop->id)->findOrFail($id);

        if ($product->stockMovements()->whereIn('type', ['sale', 'purchase'])->count() > 0) {
            return response()->json(['success' => false, 'message' => 'Cannot delete product with sales or purchase history'], 422);
        }

        $product->delete();

        return response()->json(['success' => true, 'message' => 'Product deleted successfully']);
    } catch (\Exception $e) {
        Log::error('Product delete error: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

public function restore(Request $request, $id)
{
    try {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        $product = Product::where('shop_id', $shop->id)->withTrashed()->findOrFail($id);

        if (!$product->trashed()) {
            return response()->json(['success' => false, 'message' => 'Product is not deleted'], 422);
        }

        $product->restore();

        return response()->json(['success' => true, 'message' => 'Product restored successfully', 'data' => $product]);
    } catch (\Exception $e) {
        Log::error('Product restore error: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

public function forceDelete(Request $request, $id)
{
    try {
        if (!$request->user()->hasRole('super_admin')) {
            return response()->json(['success' => false, 'message' => 'Only Super Admin can permanently delete products'], 403);
        }

        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        $product = Product::where('shop_id', $shop->id)->withTrashed()->findOrFail($id);

        if ($product->stockMovements()->whereIn('type', ['sale', 'purchase'])->count() > 0) {
            return response()->json(['success' => false, 'message' => 'Cannot delete product with sales or purchase history'], 422);
        }

        $product->forceDelete();

        return response()->json(['success' => true, 'message' => 'Product permanently deleted']);
    } catch (\Exception $e) {
        Log::error('Product force delete error: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

public function getAllWithTrashed(Request $request)
{
    try {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        $products = Product::where('shop_id', $shop->id)
            ->withTrashed()
            ->with(['brand', 'category'])
            ->orderBy('name')
            ->paginate($request->per_page ?? 20);

        return response()->json(['success' => true, 'data' => $products]);
    } catch (\Exception $e) {
        Log::error('Get all products error: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

public function updateStock(Request $request, $id)
{
    try {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        $product = Product::where('shop_id', $shop->id)->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'quantity' => 'required|numeric',
            'location_id' => 'required|exists:locations,id',
            'type' => 'required|in:purchase,sale,return,adjustment',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $location = Location::where('shop_id', $shop->id)->where('id', $request->location_id)->firstOrFail();

        $beforeQuantity = StockMovement::where('shop_id', $shop->id)
            ->where('product_id', $product->id)->where('location_id', $location->id)->sum('quantity');

        $afterQuantity = $beforeQuantity + $request->quantity;

        StockMovement::create([
            'shop_id' => $shop->id, 'product_id' => $product->id, 'location_id' => $location->id,
            'quantity' => $request->quantity, 'type' => $request->type,
            'before_quantity' => $beforeQuantity, 'after_quantity' => $afterQuantity,
            'notes' => $request->notes, 'created_by' => $request->user()->id,
        ]);

        $totalStock = StockMovement::where('shop_id', $shop->id)->where('product_id', $product->id)->sum('quantity');
        $product->update(['stock_quantity' => $totalStock]);

        return response()->json([
            'success' => true, 'message' => 'Stock updated successfully',
            'data' => ['product' => $product, 'new_stock' => $totalStock],
        ]);
    } catch (\Exception $e) {
        Log::error('Update stock error: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

public function import(Request $request)
{
    try {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        $data = $request->input('data');
        if (is_string($data)) {
            $data = json_decode($data, true);
        }

        if (!$data || !is_array($data) || empty($data)) {
            return response()->json(['success' => false, 'message' => 'No valid data provided'], 422);
        }

        $results = ['total' => count($data), 'created' => 0, 'updated' => 0, 'failed' => 0, 'errors' => []];
        $existingCount = Product::where('shop_id', $shop->id)->count();

        DB::beginTransaction();

        // 1. Create a formal Purchase record for the import session
        $purchaseOrderNumber = 'IMP-' . strtoupper(\Illuminate\Support\Str::random(6));
        $purchase = Purchase::create([
            'shop_id' => $shop->id,
            'supplier_id' => null,
            'user_id' => $request->user()->id,
            'purchase_date' => now()->toDateString(),
            'purchase_order_number' => $purchaseOrderNumber,
            'subtotal' => 0,
            'expense_total' => 0,
            'expenses' => [],
            'discount_type' => 'fixed',
            'discount_value' => 0,
            'total' => 0, 
            'paid' => 0,
            'balance' => 0,
            'payment_method' => 'Cash',
            'notes' => 'Imported via Excel file',
            'status' => 'completed',
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        $subtotalAmount = 0;

        foreach ($data as $index => $row) {
            $rowNum = $index + 2;
            
            DB::beginTransaction();
            try {
                if (!is_array($row)) {
                    throw new \Exception("Invalid row data");
                }

                $productName = trim($row['Product Name'] ?? '');
                $brandName = trim($row['Brand'] ?? '');
                $vehicle = trim($row['Vehicle'] ?? '');
                $salePrice = isset($row['Sale Price']) ? floatval($row['Sale Price']) : null;
                $stock = isset($row['Stock']) ? intval($row['Stock']) : 0;
                $locationName = trim($row['Location'] ?? '');
                $costPrice = isset($row['Cost Price']) ? floatval($row['Cost Price']) : 0;
                $minStock = isset($row['Min Stock']) ? intval($row['Min Stock']) : 0;
                $unit = isset($row['Unit']) ? trim($row['Unit']) : 'piece';

                if (empty($productName) || $salePrice === null || $salePrice <= 0 || empty($locationName)) {
                    throw new \Exception("Missing required fields or invalid price");
                }

                // Handle Brand
                $brand = null;
                if (!empty($brandName)) {
                    $brand = Brand::firstOrCreate(
                        ['shop_id' => $shop->id, 'name' => $brandName],
                        ['slug' => \Illuminate\Support\Str::slug($brandName)]
                    );
                }

                // Handle Location
                $location = Location::firstOrCreate(
                    ['shop_id' => $shop->id, 'name' => $locationName],
                    ['is_active' => true]
                );

                // Find or Create Product
                $product = Product::where('shop_id', $shop->id)
                    ->where('name', $productName)
                    ->first();

                $stockBefore = $product ? ($product->stock_quantity ?? 0) : 0;
                $brandId = $brand ? $brand->id : null;

                if ($product) {
                    $product->update([
                        'brand_id' => $brandId,
                        'vehicle' => $vehicle,
                        'selling_price' => $salePrice,
                        'purchase_price' => $costPrice > 0 ? $costPrice : $product->purchase_price,
                        'minimum_stock' => $minStock > 0 ? $minStock : $product->minimum_stock,
                        'unit' => $unit,
                        'is_active' => true,
                    ]);
                    $results['updated']++;
                } else {
                    $existingCount++;
                    $prefix = $request->shop_type === 'auto-parts' ? 'AP' : 'FD';
                    $sku = $prefix . '-' . str_pad($existingCount, 4, '0', STR_PAD_LEFT);

                    $product = Product::create([
                        'shop_id' => $shop->id,
                        'name' => $productName,
                        'brand_id' => $brandId,
                        'vehicle' => $vehicle,
                        'selling_price' => $salePrice,
                        'purchase_price' => $costPrice,
                        'minimum_stock' => $minStock,
                        'unit' => $unit,
                        'sku' => $sku,
                        'shop_type' => $request->shop_type ?? 'auto-parts',
                        'is_active' => true,
                    ]);
                    $results['created']++;
                }

                // 2. Increment Product Stock Quantity
                $product->stock_quantity = $stockBefore + $stock;
                $product->save();

                $lineTotal = $stock * $costPrice;
                $subtotalAmount += $lineTotal;

                // 3. Create Purchase Item Record
                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $product->id,
                    'shop_id' => $shop->id,
                    'location_id' => $location->id,
                    'quantity' => $stock,
                    'cost_price' => $costPrice,
                    'unit_price' => $salePrice,
                    'total' => $lineTotal,
                ]);

                // 4. Trigger Stock Movement
                if (method_exists($this, 'createStockMovement') && $stock > 0) {
                    $this->createStockMovement(
                        $shop,
                        $product,
                        $stock,
                        $stockBefore,
                        $product->stock_quantity,
                        $purchase,
                        'purchase',
                        "Purchase #{$purchaseOrderNumber}",
                        $request->user()->id,
                        $location->id,
                        $costPrice
                    );
                } else {
                    $beforeQuantity = StockMovement::where('shop_id', $shop->id)
                        ->where('product_id', $product->id)
                        ->where('location_id', $location->id)
                        ->sum('quantity');

StockMovement::create([
                        'shop_id' => $shop->id,
                        'product_id' => $product->id,
                        'location_id' => $location->id,
                        'user_id' => $request->user()->id,
                        'quantity' => $stock,
                        'type' => 'purchase',
                        'reference_type' => Purchase::class,
                        'reference_id' => $purchase->id,
                        'before_quantity' => $beforeQuantity,
                        'after_quantity' => $beforeQuantity + $stock,
                        'cost_price' => $costPrice,
                        'notes' => "Imported via Excel Purchase #{$purchaseOrderNumber}",
                        'created_by' => $request->user()->id,
                    ]);
                                    }

                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                $results['failed']++;
                $results['errors'][] = "Row $rowNum: " . $e->getMessage();
            }
        }

        // Update the main purchase totals
        $purchase->update([
            'subtotal' => $subtotalAmount,
            'total' => $subtotalAmount,
            'paid' => $subtotalAmount,
        ]);

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => "Import complete: {$results['created']} created, {$results['updated']} updated, {$results['failed']} failed",
            'data' => $results,
        ]);
    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Import error: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => 'Import failed: ' . $e->getMessage()], 500);
    }
}
public function markDamaged(Request $request, $id)
{
    try {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        $product = Product::where('shop_id', $shop->id)->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'quantity' => 'required|integer|min:1',
            'reason' => 'required|string|max:255',
            'supplier_id' => 'nullable|exists:suppliers,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        if ($request->quantity > $product->stock_quantity) {
            return response()->json(['success' => false, 'message' => 'Quantity exceeds available stock'], 422);
        }

        $damaged = DamagedItem::create([
            'shop_id' => $shop->id, 'product_id' => $product->id, 'quantity' => $request->quantity,
            'reason' => $request->reason, 'supplier_id' => $request->supplier_id,
            'status' => 'damaged', 'cost' => $product->purchase_price * $request->quantity,
        ]);

        $product->decrement('stock_quantity', $request->quantity);

        return response()->json(['success' => true, 'message' => 'Product marked as damaged', 'data' => $damaged]);
    } catch (\Exception $e) {
        Log::error('Mark damaged error: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

/**
 * Transfer stock between locations.
 *
 * FIX: Previously this treated per-location stock as a signed ledger
 * (SUM of all movement rows) and logged a synthetic negative
 * 'transfer_out' row. But every other part of this app (Sale, Purchase)
 * treats stock as individual FIFO BATCHES — each StockMovement row
 * with quantity > 0 is a distinct batch, consumed by decrementing that
 * row's quantity column in place. Wherever stock_by_location / FIFO
 * availability is computed with a `WHERE quantity > 0` filter (matching
 * that pattern), a negative transfer_out row is invisible to it — so
 * nothing ever appeared to leave the source location.
 *
 * This version consumes real batches from the source (oldest first,
 * same order Sale uses), decrements them in place, and creates a new
 * positive batch at the destination for each cost tier consumed — so
 * transferred stock keeps its original cost_price and is immediately
 * available for FIFO sales at its new location.
 *
 * It also no longer recalculates product.stock_quantity: a transfer
 * between locations doesn't change the product's total stock, and the
 * old SUM-based recalculation was corrupting that figure due to the
 * double-counting explained above (batch mutated in place AND a
 * separate negative movement logged for the same sale).
 */
public function transferStock(Request $request, $id)
{
    try {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        $product = Product::where('shop_id', $shop->id)->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'from_location_id' => 'required|exists:locations,id',
            'to_location_id' => 'required|exists:locations,id|different:from_location_id',
            'quantity' => 'required|numeric|min:1',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $requestedQty = (float) $request->quantity;

        DB::beginTransaction();

        // ✅ Pull the source location's real FIFO batches — same query
        // shape as SaleController::store()'s Auto Parts deduction.
        $sourceBatches = StockMovement::where('shop_id', $shop->id)
            ->where('product_id', $product->id)
            ->where('location_id', $request->from_location_id)
            ->where('quantity', '>', 0)
            ->orderBy('created_at', 'asc')
            ->lockForUpdate()
            ->get();

        $availableAtSource = $sourceBatches->sum('quantity');

        if ($availableAtSource < $requestedQty) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Insufficient stock at source location. Available: ' . $availableAtSource . ', Requested: ' . $requestedQty
            ], 422);
        }

        $remainingToTransfer = $requestedQty;

        foreach ($sourceBatches as $batch) {
            if ($remainingToTransfer <= 0) {
                break;
            }

            $batchQuantity = (float) $batch->quantity;
            $moveQty = min($remainingToTransfer, $batchQuantity);
            $costPrice = (float) ($batch->cost_price ?? 0);

            // Decrement the source batch in place (exactly like a sale would)
            $previousStock = $batch->quantity;
            $batch->quantity = $batchQuantity - $moveQty;
            $batch->save();

            // Log the reduction for audit/history
            StockMovement::create([
                'shop_id' => $shop->id,
                'product_id' => $product->id,
                'user_id' => $request->user()->id,
                'location_id' => $request->from_location_id,
                'quantity' => -$moveQty,
                'cost_price' => $costPrice,
                'type' => 'transfer_out',
                'previous_stock' => $previousStock,
                'new_stock' => $batch->quantity,
                'reference_type' => Product::class,
                'reference_id' => $product->id,
                'notes' => $request->notes ?? "Transfer to location {$request->to_location_id}",
                'created_by' => $request->user()->id,
            ]);

            // Create a genuine new batch at the destination, preserving cost_price
            StockMovement::create([
                'shop_id' => $shop->id,
                'product_id' => $product->id,
                'user_id' => $request->user()->id,
                'location_id' => $request->to_location_id,
                'quantity' => $moveQty,
                'cost_price' => $costPrice,
                'type' => 'transfer_in',
                'previous_stock' => 0,
                'new_stock' => $moveQty,
                'reference_type' => Product::class,
                'reference_id' => $product->id,
                'notes' => $request->notes ?? "Transfer from location {$request->from_location_id}",
                'created_by' => $request->user()->id,
            ]);

            $remainingToTransfer -= $moveQty;
        }

        if ($remainingToTransfer > 0) {
            // Shouldn't happen given the availability check above, but
            // guards against a race condition between the check and the loop.
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Unable to transfer full quantity — stock changed during transfer. Please try again.'
            ], 422);
        }

        // NOTE: product.stock_quantity is intentionally left untouched —
        // a transfer between locations doesn't change the total.

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Stock transferred successfully',
            'data' => [
                'product' => $product->fresh(),
                'from_location_id' => $request->from_location_id,
                'to_location_id' => $request->to_location_id,
                'quantity' => $requestedQty,
            ],
        ]);
    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Transfer stock error: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    }
}
public function getDamaged(Request $request)
{
    try {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        $damaged = DamagedItem::where('shop_id', $shop->id)
            ->with('product')->orderByDesc('created_at')->paginate($request->per_page ?? 20);

        return response()->json(['success' => true, 'data' => $damaged]);
    } catch (\Exception $e) {
        Log::error('Get damaged error: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    }
}
}