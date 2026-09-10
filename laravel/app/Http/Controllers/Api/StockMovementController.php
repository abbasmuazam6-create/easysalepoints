<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StockMovement;
use App\Models\Product;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class StockMovementController extends Controller
{
    /**
     * Get stock history for a product
     */
    public function index(Request $request)
    {
        $shop = $request->user()->shop;
        
        $query = StockMovement::where('shop_id', $shop->id)
            ->with(['product', 'location', 'createdBy']);
        
        if ($request->product_id) {
            $query->where('product_id', $request->product_id);
        }
        
        if ($request->location_id) {
            $query->where('location_id', $request->location_id);
        }
        
        if ($request->type) {
            $query->where('type', $request->type);
        }
        
        if ($request->from_date) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }
        
        if ($request->to_date) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }
        
        $movements = $query->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 50);
        
        return response()->json([
            'success' => true,
            'data' => $movements,
        ]);
    }

    /**
     * Get stock summary for a product
     */
    public function summary(Request $request, $productId)
    {
        $shop = $request->user()->shop;
        
        $product = Product::where('shop_id', $shop->id)
            ->with(['stockMovements.location'])
            ->findOrFail($productId);
        
        $totalStock = $product->stockMovements->sum('quantity');
        
        $byLocation = $product->stockMovements
            ->groupBy('location_id')
            ->map(function ($items, $locationId) {
                $location = $items->first()->location;
                return [
                    'location_id' => $locationId,
                    'location_name' => $location ? $location->name : 'Unknown',
                    'quantity' => $items->sum('quantity'),
                ];
            })
            ->values();
        
        return response()->json([
            'success' => true,
            'data' => [
                'product' => $product,
                'total_stock' => $totalStock,
                'by_location' => $byLocation,
            ],
        ]);
    }

    /**
     * Transfer stock between locations
     */
    public function transfer(Request $request)
    {
        $shop = $request->user()->shop;
        
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id',
            'from_location_id' => 'required|exists:locations,id',
            'to_location_id' => 'required|exists:locations,id|different:from_location_id',
            'quantity' => 'required|numeric|min:0.001',
            'notes' => 'nullable|string',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }
        
        $product = Product::where('shop_id', $shop->id)->findOrFail($request->product_id);
        $fromLocation = Location::where('shop_id', $shop->id)->findOrFail($request->from_location_id);
        $toLocation = Location::where('shop_id', $shop->id)->findOrFail($request->to_location_id);
        
        // Get current stock at from location
        $fromStock = StockMovement::where('shop_id', $shop->id)
            ->where('product_id', $product->id)
            ->where('location_id', $fromLocation->id)
            ->sum('quantity');
        
        if ($fromStock < $request->quantity) {
            return response()->json([
                'success' => false,
                'message' => "Insufficient stock at {$fromLocation->name}. Available: {$fromStock}",
            ], 422);
        }
        
        // Deduct from from_location
        $fromBefore = $fromStock;
        $fromAfter = $fromBefore - $request->quantity;
        
        StockMovement::create([
            'shop_id' => $shop->id,
            'product_id' => $product->id,
            'location_id' => $fromLocation->id,
            'quantity' => -$request->quantity,
            'type' => 'transfer',
            'reference_type' => 'transfer',
            'before_quantity' => $fromBefore,
            'after_quantity' => $fromAfter,
            'notes' => "Transferred to {$toLocation->name}. " . ($request->notes ?? ''),
            'created_by' => $request->user()->id,
        ]);
        
        // Add to to_location
        $toBefore = StockMovement::where('shop_id', $shop->id)
            ->where('product_id', $product->id)
            ->where('location_id', $toLocation->id)
            ->sum('quantity');
        $toAfter = $toBefore + $request->quantity;
        
        StockMovement::create([
            'shop_id' => $shop->id,
            'product_id' => $product->id,
            'location_id' => $toLocation->id,
            'quantity' => $request->quantity,
            'type' => 'transfer',
            'reference_type' => 'transfer',
            'before_quantity' => $toBefore,
            'after_quantity' => $toAfter,
            'notes' => "Transferred from {$fromLocation->name}. " . ($request->notes ?? ''),
            'created_by' => $request->user()->id,
        ]);
        
        // Update product stock_quantity
        $totalStock = StockMovement::where('shop_id', $shop->id)
            ->where('product_id', $product->id)
            ->sum('quantity');
        $product->update(['stock_quantity' => $totalStock]);
        
        return response()->json([
            'success' => true,
            'message' => 'Stock transferred successfully',
            'data' => [
                'product_id' => $product->id,
                'from_location' => $fromLocation->name,
                'to_location' => $toLocation->name,
                'quantity' => $request->quantity,
                'from_remaining' => $fromAfter,
                'to_new' => $toAfter,
            ],
        ]);
    }
}