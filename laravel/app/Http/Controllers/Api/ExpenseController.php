<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class ExpenseController extends Controller
{
/**
 * Get all expenses with pagination
 */
public function index(Request $request)
{
    try {
        $shop = $this->resolveShop($request);
        if (!$shop) {
            return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
        }

        // ✅ Load only 'user' relationship, not 'category' (category is a column, not a relationship)
        $query = Expense::where('shop_id', $shop->id)
            ->with(['user']);  // ✅ Only load user relationship

        if ($request->search) {
            $query->search($request->search);
        }

        if ($request->category) {
            $query->where('category', 'LIKE', "%{$request->category}%");
        }

        if ($request->date_range) {
            switch ($request->date_range) {
                case 'today':
                    $query->whereDate('expense_date', today());
                    break;
                case '3days':
                    $query->whereDate('expense_date', '>=', now()->subDays(3));
                    break;
                case 'week':
                    $query->whereDate('expense_date', '>=', now()->subWeek());
                    break;
                case 'month':
                    $query->whereDate('expense_date', '>=', now()->subMonth());
                    break;
                case 'custom':
                    if ($request->from_date) {
                        $query->whereDate('expense_date', '>=', $request->from_date);
                    }
                    if ($request->to_date) {
                        $query->whereDate('expense_date', '<=', $request->to_date);
                    }
                    break;
            }
        }

        if ($request->from_date) {
            $query->whereDate('expense_date', '>=', $request->from_date);
        }
        if ($request->to_date) {
            $query->whereDate('expense_date', '<=', $request->to_date);
        }

        if ($request->with_trashed) {
            $query->withTrashed();
        }

        $expenses = $query->orderBy('expense_date', 'desc')
            ->paginate($request->per_page ?? 20);

        $summary = [
            'total_expenses' => $query->count(),
            'total_amount' => $query->sum('amount'),
        ];

        return response()->json([
            'success' => true,
            'data' => $expenses,
            'summary' => $summary,
        ]);
    } catch (\Exception $e) {
        Log::error('Expense index error: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => 'Failed to load expenses'], 500);
    }
}
/**
 * Store a new expense
 */
public function store(Request $request)
{
    try {
        // ✅ Get shop_id from request
        $shopId = $request->input('shop_id') ?? $request->header('X-Shop-Id');
        
        if (!$shopId) {
            return response()->json([
                'success' => false, 
                'message' => 'No shop selected'
            ], 422);
        }

        // ✅ Validate
        $validator = Validator::make($request->all(), [
            'category' => 'required|string|max:255',
            'description' => 'nullable|string',
            'amount' => 'required|numeric|min:0.01',
            'expense_date' => 'required|date',
            'payment_method' => 'nullable|string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false, 
                'message' => 'Please check your input',
                'errors' => $validator->errors()
            ], 422);
        }

        // ✅ Get user ID
        $userId = auth()->id();
        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

        // ✅ Create expense WITHOUT status - let database use default
        $expense = Expense::create([
            'shop_id' => $shopId,
            'user_id' => $userId,
            'name' => $request->category,
            'category' => $request->category,
            'description' => $request->description ?? '',
            'amount' => $request->amount,
            'expense_date' => $request->expense_date,
            'payment_method' => $request->payment_method ?? 'cash',
            // ✅ Don't set status - let database default handle it
        ]);

        // ✅ Load user relation
        $expense->load(['user']);

        return response()->json([
            'success' => true,
            'message' => 'Expense added successfully',
            'data' => $expense,
        ], 201);

    } catch (\Exception $e) {
        Log::error('Expense store error: ' . $e->getMessage());
        Log::error('Expense store trace: ' . $e->getTraceAsString());
        return response()->json([
            'success' => false, 
            'message' => 'Failed to add expense: ' . $e->getMessage()
        ], 500);
    }
}


public function indexWithTrashed(Request $request)
{
    try {
        $shopId = $request->header('X-Shop-Id') ?? $request->get('shop_id');
        
        if (!$shopId) {
            return response()->json([
                'success' => false,
                'message' => 'Shop ID is required',
            ], 400);
        }

        $perPage = $request->get('per_page', 20);
        $search = $request->get('search');
        $dateRange = $request->get('date_range');
        $fromDate = $request->get('from_date');
        $toDate = $request->get('to_date');

        // ✅ Remove 'category' from with() - it's a column, not a relationship
        $query = Expense::with(['user'])
            ->where('shop_id', $shopId)
            ->withTrashed();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('category', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('payment_method', 'like', "%{$search}%");
            });
        }

        if ($dateRange) {
            switch ($dateRange) {
                case 'today':
                    $query->whereDate('expense_date', today());
                    break;
                case '3days':
                    $query->whereDate('expense_date', '>=', today()->subDays(3));
                    break;
                case 'week':
                    $query->whereDate('expense_date', '>=', today()->subDays(7));
                    break;
                case 'month':
                    $query->whereDate('expense_date', '>=', today()->subMonth());
                    break;
                case 'custom':
                    if ($fromDate) {
                        $query->whereDate('expense_date', '>=', $fromDate);
                    }
                    if ($toDate) {
                        $query->whereDate('expense_date', '<=', $toDate);
                    }
                    break;
            }
        }

        $expenses = $query->orderBy('expense_date', 'desc')
            ->paginate($perPage);

        $totalAmount = $query->sum('amount');

        return response()->json([
            'success' => true,
            'data' => $expenses,
            'summary' => [
                'total_expenses' => $expenses->total(),
                'total_amount' => $totalAmount,
            ],
        ]);
    } catch (\Exception $e) {
        \Log::error('Expense indexWithTrashed error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to load expenses with trashed: ' . $e->getMessage(),
        ], 500);
    }
}

/**
     * Get single expense
     */
    public function show(Request $request, $id)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $expense = Expense::where('shop_id', $shop->id)
                ->with(['category', 'user'])
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $expense,
            ]);
        } catch (\Exception $e) {
            Log::error('Expense show error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Expense not found'], 404);
        }
    }

    /**
     * Update expense
     */
    public function update(Request $request, $id)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $expense = Expense::where('shop_id', $shop->id)->findOrFail($id);

            $validator = Validator::make($request->all(), [
                'category' => 'sometimes|string|max:255',
                'description' => 'nullable|string',
                'amount' => 'sometimes|numeric|min:0.01',
                'expense_date' => 'sometimes|date',
                'payment_method' => 'nullable|string|max:50',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false, 
                    'message' => 'Please check your input',
                    'errors' => $validator->errors()
                ], 422);
            }

            $data = $request->all();
            if (isset($data['category'])) {
                $data['name'] = $data['category'];
            }

            $expense->update($data);

            return response()->json([
                'success' => true,
                'message' => 'Expense updated successfully',
                'data' => $expense->load(['user']),
            ]);
        } catch (\Exception $e) {
            Log::error('Expense update error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to update expense'], 500);
        }
    }

    /**
     * Delete expense (soft delete)
     */
    public function destroy(Request $request, $id)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $expense = Expense::where('shop_id', $shop->id)->findOrFail($id);
            $expense->delete();

            return response()->json([
                'success' => true,
                'message' => 'Expense deleted successfully',
            ]);
        } catch (\Exception $e) {
            Log::error('Expense delete error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to delete expense'], 500);
        }
    }

public function restore(Request $request, $id)
{
    try {
        // ✅ Get shop_id from request directly
        $shopId = $request->header('X-Shop-Id') ?? $request->input('shop_id');
        
        if (!$shopId) {
            return response()->json([
                'success' => false,
                'message' => 'No shop selected'
            ], 422);
        }

        // ✅ Find expense with trashed using shop_id directly
        $expense = Expense::where('shop_id', $shopId)
            ->withTrashed()
            ->find($id);

        if (!$expense) {
            return response()->json([
                'success' => false,
                'message' => 'Expense not found'
            ], 404);
        }

        if (!$expense->trashed()) {
            return response()->json([
                'success' => false,
                'message' => 'Expense is not deleted'
            ], 422);
        }

        $expense->restore();

        return response()->json([
            'success' => true,
            'message' => 'Expense restored successfully',
            'data' => $expense,
        ]);
    } catch (\Exception $e) {
        Log::error('Expense restore error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to restore expense: ' . $e->getMessage()
        ], 500);
    }
}
    /**
     * Bulk delete expenses
     */
    public function bulkDelete(Request $request)
    {
        try {
            $shop = $this->resolveShop($request);
            if (!$shop) {
                return response()->json(['success' => false, 'message' => 'No shop selected'], 422);
            }

            $ids = $request->input('ids', []);

            if (empty($ids) || !is_array($ids)) {
                return response()->json(['success' => false, 'message' => 'Please select expenses to delete'], 422);
            }

            $deletedCount = Expense::where('shop_id', $shop->id)
                ->whereIn('id', $ids)
                ->delete();

            return response()->json([
                'success' => true,
                'message' => $deletedCount . ' expense(s) deleted successfully',
            ]);
        } catch (\Exception $e) {
            Log::error('Bulk delete expenses error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to delete expenses'], 500);
        }
    }

    /**
     * Resolve shop from request
     */
    protected function resolveShop(Request $request): ?Shop
    {
        $shopId = $request->query('shop_id') 
            ?? $request->header('X-Shop-Id') 
            ?? $request->input('shop_id');
        
        if (!$shopId) {
            return null;
        }
        
        return Shop::find($shopId);
    }
}