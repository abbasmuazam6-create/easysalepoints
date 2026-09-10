<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DamagedItem;
use App\Models\Product;
use App\Models\Location;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DamagedItemController extends Controller
{
    /**
     * List damaged items
     */
    public function index(Request $request)
    {
        $shop = $request->user()->shop;
        
        $query = DamagedItem::where('shop_id', $shop->id)
            ->with(['product', 'location', 'supplier', 'createdBy']);
        
        if ($request->status) {
            $query->where('status', $request->status);
        }
        
        if ($request->product_id) {
            $query->where('product_id', $request->product_id);
        }
        
        if ($request->location_id) {
            $query->where('location_id', $request->location_id);
        }
        
        if ($request->from_date) {
            $query->whereDate('date', '>=', $request->from_date);
        }
        
        if ($request->to_date) {
            $query->whereDate('date', '<=', $request->to_date);
        }
        
        $items = $query->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 50);
        
        // Summary counts
        $summary = [
            'total' => DamagedItem::where('shop_id', $shop->id)->count(),
            'total_quantity' => DamagedItem::where('shop_id', $shop->id)->sum('quantity'),
            'pending' => DamagedItem::where('shop_id', $shop->id)->where('status', 'pending')->count(),
            'claimed' => DamagedItem::where('shop_id', $shop->id)->where('status', 'claimed')->count(),
            'refunded' => DamagedItem::where('shop_id', $shop->id)->where('status', 'refunded')->count(),
        ];
        
        return response()->json([
            'success' => true,
            'data' => $items,
            'summary' => $summary,
        ]);
    }

    /**
     * Create damaged items (bulk)
     */
    public function store(Request $request)
    {
        $shop = $request->user()->shop;
        
        $validator = Validator::make($request->all(), [
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.location_id' => 'required|exists:locations,id',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.reason' => 'required|string|max:500',
            'items.*.supplier_id' => 'nullable|exists:suppliers,id',
            'date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }
        
        $results = [];
        $errors = [];
        
        foreach ($request->items as $itemData) {
            $product = Product::where('shop_id', $shop->id)->find($itemData['product_id']);
            if (!$product) {
                $errors[] = "Product ID {$itemData['product_id']} not found";
                continue;
            }
            
            $location = Location::where('shop_id', $shop->id)->find($itemData['location_id']);
            if (!$location) {
                $errors[] = "Location ID {$itemData['location_id']} not found";
                continue;
            }
            
            // Check if enough stock at location
            $availableStock = StockMovement::where('shop_id', $shop->id)
                ->where('product_id', $product->id)
                ->where('location_id', $location->id)
                ->sum('quantity');
            
            if ($availableStock < $itemData['quantity']) {
                $errors[] = "Insufficient stock for {$product->name} at {$location->name}. Available: {$availableStock}";
                continue;
            }
            
            // Create damaged item record
            $damagedItem = DamagedItem::create([
                'shop_id' => $shop->id,
                'product_id' => $product->id,
                'location_id' => $location->id,
                'supplier_id' => $itemData['supplier_id'] ?? null,
                'quantity' => $itemData['quantity'],
                'reason' => $itemData['reason'],
                'date' => $request->date ?? now()->toDateString(),
                'status' => 'pending',
                'notes' => $request->notes ?? null,
                'created_by' => $request->user()->id,
            ]);
            
            // Deduct stock
            $beforeQuantity = $availableStock;
            $afterQuantity = $beforeQuantity - $itemData['quantity'];
            
            StockMovement::create([
                'shop_id' => $shop->id,
                'product_id' => $product->id,
                'location_id' => $location->id,
                'quantity' => -$itemData['quantity'],
                'type' => 'damage',
                'reference_type' => 'DamagedItem',
                'reference_id' => $damagedItem->id,
                'before_quantity' => $beforeQuantity,
                'after_quantity' => $afterQuantity,
                'notes' => "Damaged: {$itemData['reason']}",
                'created_by' => $request->user()->id,
            ]);
            
            // Update product stock_quantity
            $totalStock = StockMovement::where('shop_id', $shop->id)
                ->where('product_id', $product->id)
                ->sum('quantity');
            $product->update(['stock_quantity' => $totalStock]);
            
            $results[] = $damagedItem;
        }
        
        return response()->json([
            'success' => true,
            'message' => count($results) . ' items marked as damaged',
            'data' => $results,
            'errors' => $errors,
        ]);
    }

    /**
     * Claim a damaged item
     */
    public function claim(Request $request, $id)
    {
        $shop = $request->user()->shop;
        
        $damagedItem = DamagedItem::where('shop_id', $shop->id)
            ->where('status', 'pending')
            ->findOrFail($id);
        
        $validator = Validator::make($request->all(), [
            'claim_reference' => 'required|string|max:100',
            'notes' => 'nullable|string',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }
        
        $damagedItem->claim(
            $request->claim_reference,
            $request->notes
        );
        
        return response()->json([
            'success' => true,
            'message' => 'Damaged item claimed successfully',
            'data' => $damagedItem,
        ]);
    }

    /**
     * Refund a damaged item
     */
    public function refund(Request $request, $id)
    {
        $shop = $request->user()->shop;
        
        $damagedItem = DamagedItem::where('shop_id', $shop->id)
            ->where('status', 'claimed')
            ->findOrFail($id);
        
        $validator = Validator::make($request->all(), [
            'refund_amount' => 'required|numeric|min:0',
            'refund_reference' => 'required|string|max:100',
            'notes' => 'nullable|string',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }
        
        $damagedItem->refund(
            $request->refund_amount,
            $request->refund_reference,
            $request->notes
        );
        
        return response()->json([
            'success' => true,
            'message' => 'Damaged item refunded successfully',
            'data' => $damagedItem,
        ]);
    }

    /**
     * Delete a damaged item
     */
    public function destroy(Request $request, $id)
    {
        $shop = $request->user()->shop;
        
        $damagedItem = DamagedItem::where('shop_id', $shop->id)->findOrFail($id);
        
        // Only pending items can be deleted
        if ($damagedItem->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Only pending items can be deleted',
            ], 422);
        }
        
        // Restore stock
        $product = $damagedItem->product;
        $location = $damagedItem->location;
        
        $beforeQuantity = StockMovement::where('shop_id', $shop->id)
            ->where('product_id', $product->id)
            ->where('location_id', $location->id)
            ->sum('quantity');
        
        $afterQuantity = $beforeQuantity + $damagedItem->quantity;
        
        StockMovement::create([
            'shop_id' => $shop->id,
            'product_id' => $product->id,
            'location_id' => $location->id,
            'quantity' => $damagedItem->quantity,
            'type' => 'adjustment',
            'reference_type' => 'DamagedItem',
            'reference_id' => $damagedItem->id,
            'before_quantity' => $beforeQuantity,
            'after_quantity' => $afterQuantity,
            'notes' => "Restored from deleted damaged item",
            'created_by' => $request->user()->id,
        ]);
        
        // Update product stock
        $totalStock = StockMovement::where('shop_id', $shop->id)
            ->where('product_id', $product->id)
            ->sum('quantity');
        $product->update(['stock_quantity' => $totalStock]);
        
        $damagedItem->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'Damaged item deleted and stock restored',
        ]);
    }
}