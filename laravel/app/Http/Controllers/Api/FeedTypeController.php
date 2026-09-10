<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FeedType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FeedTypeController extends Controller
{
    /**
     * Display a listing of feed types
     */
    public function index(Request $request)
    {
        $shop = $request->user()->shop;
        
        $feedTypes = FeedType::where('shop_id', $shop->id)
            ->when($request->active_only, function ($query) {
                return $query->where('is_active', true);
            })
            ->when($request->search, function ($query, $search) {
                return $query->where('name', 'LIKE', "%{$search}%");
            })
            ->orderBy('name')
            ->get();
        
        return response()->json([
            'success' => true,
            'data' => $feedTypes,
        ]);
    }

    /**
     * Store a newly created feed type
     */
    public function store(Request $request)
    {
        $shop = $request->user()->shop;
        
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }
        
        $feedType = FeedType::create([
            'shop_id' => $shop->id,
            'name' => $request->name,
            'description' => $request->description,
            'is_active' => $request->is_active ?? true,
        ]);
        
        return response()->json([
            'success' => true,
            'message' => 'Feed type created successfully',
            'data' => $feedType,
        ], 201);
    }

    /**
     * Display the specified feed type
     */
    public function show(Request $request, $id)
    {
        $shop = $request->user()->shop;
        
        $feedType = FeedType::where('shop_id', $shop->id)
            ->with('products')
            ->findOrFail($id);
        
        return response()->json([
            'success' => true,
            'data' => $feedType,
        ]);
    }

    /**
     * Update the specified feed type
     */
    public function update(Request $request, $id)
    {
        $shop = $request->user()->shop;
        
        $feedType = FeedType::where('shop_id', $shop->id)->findOrFail($id);
        
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }
        
        $feedType->update($request->only(['name', 'description', 'is_active']));
        
        return response()->json([
            'success' => true,
            'message' => 'Feed type updated successfully',
            'data' => $feedType,
        ]);
    }

    /**
     * Remove the specified feed type
     */
    public function destroy(Request $request, $id)
    {
        $shop = $request->user()->shop;
        
        $feedType = FeedType::where('shop_id', $shop->id)->findOrFail($id);
        
        // Check if feed type has products
        if ($feedType->products()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete feed type with associated products',
            ], 422);
        }
        
        $feedType->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'Feed type deleted successfully',
        ]);
    }
}