<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Models\User;
use App\Models\ShopType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        try {
            // ============================================================
            // SUMMARY STATS - For Super Admin
            // ============================================================
            $stats = [
                'total_shops' => Shop::count(),
                'active_shops' => Shop::where('is_active', true)->count(),
                'total_users' => User::count(),
                'total_shop_types' => ShopType::count(),
                
                // ✅ Recent Shops with relationships
                'recent_shops' => Shop::with('shopType')
                    ->latest()
                    ->limit(5)
                    ->get()
                    ->map(function($shop) {
                        return [
                            'id' => $shop->id,
                            'name' => $shop->name,
                            'shop_type' => $shop->shopType ? [
                                'id' => $shop->shopType->id,
                                'name' => $shop->shopType->name,
                            ] : null,
                            'is_active' => $shop->is_active,
                            'created_at' => $shop->created_at ? $shop->created_at->format('Y-m-d H:i:s') : null,
                        ];
                    }),
                
                // ✅ Recent Users with relationships
                'recent_users' => User::with('shop')
                    ->latest()
                    ->limit(5)
                    ->get()
                    ->map(function($user) {
                        return [
                            'id' => $user->id,
                            'name' => $user->name,
                            'email' => $user->email,
                            'role' => $user->role,
                            'shop' => $user->shop ? [
                                'id' => $user->shop->id,
                                'name' => $user->shop->name,
                            ] : null,
                            'is_active' => $user->is_active,
                            'created_at' => $user->created_at ? $user->created_at->format('Y-m-d H:i:s') : null,
                        ];
                    }),
            ];

            // Extra overview (added keys only; the existing ones are unchanged)
            try {
                $stats = array_merge($stats, $this->overview());
            } catch (\Throwable $e) {
                Log::warning('Admin dashboard overview failed: ' . $e->getMessage());
            }

            return response()->json([
                'success' => true,
                'data' => $stats,
            ]);

        } catch (\Exception $e) {
            Log::error('Admin Dashboard error: ' . $e->getMessage());
            Log::error('Admin Dashboard trace: ' . $e->getTraceAsString());

            return response()->json([
                'success' => true,
                'data' => [
                    'total_shops' => 0,
                    'active_shops' => 0,
                    'total_users' => 0,
                    'total_shop_types' => 0,
                    'recent_shops' => [],
                    'recent_users' => [],
                ],
            ], 200);
        }
    }

    /**
     * Every shop at a glance (type, users, today's sales, last activity) and the things
     * an admin should look at. Read-only, all shops (super admin).
     */
    protected function overview(): array
    {
        $today = now()->toDateString();
        $hasRestaurant = \Illuminate\Support\Facades\Schema::hasTable('restaurant_orders');

        $users = \Illuminate\Support\Facades\DB::table('shop_user_assignments')
            ->select('shop_id', \Illuminate\Support\Facades\DB::raw('COUNT(*) as users'), \Illuminate\Support\Facades\DB::raw('SUM(is_active = 1) as active_users'))
            ->groupBy('shop_id')->get()->keyBy('shop_id');

        // Restaurant udhaar is mirrored as a sales row (khata); count restaurant bills once, from restaurant_orders
        $mirrorIds = $hasRestaurant
            ? \Illuminate\Support\Facades\DB::table('restaurant_orders')->whereNotNull('sale_id')->pluck('sale_id')
            : collect();
        $sales = \Illuminate\Support\Facades\DB::table('sales')->whereNull('deleted_at')->whereDate('created_at', $today)
            ->when($mirrorIds->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $mirrorIds))
            ->select('shop_id', \Illuminate\Support\Facades\DB::raw('COUNT(*) as bills'), \Illuminate\Support\Facades\DB::raw('SUM(total) as total'))
            ->groupBy('shop_id')->get()->keyBy('shop_id');
        $lastSale = \Illuminate\Support\Facades\DB::table('sales')->whereNull('deleted_at')
            ->select('shop_id', \Illuminate\Support\Facades\DB::raw('MAX(created_at) as last_at'))->groupBy('shop_id')->pluck('last_at', 'shop_id');

        $orders = collect();
        $lastOrder = collect();
        if ($hasRestaurant) {
            $orders = \Illuminate\Support\Facades\DB::table('restaurant_orders')->whereNull('deleted_at')->where('status', 'paid')
                ->whereDate('business_date', $today)
                ->select('shop_id', \Illuminate\Support\Facades\DB::raw('COUNT(*) as bills'), \Illuminate\Support\Facades\DB::raw('SUM(total) as total'))
                ->groupBy('shop_id')->get()->keyBy('shop_id');
            $lastOrder = \Illuminate\Support\Facades\DB::table('restaurant_orders')->whereNull('deleted_at')
                ->select('shop_id', \Illuminate\Support\Facades\DB::raw('MAX(created_at) as last_at'))->groupBy('shop_id')->pluck('last_at', 'shop_id');
        }

        $shops = Shop::with('shopType:id,name,slug')->orderBy('name')->get()->map(function ($shop) use ($users, $sales, $orders, $lastSale, $lastOrder) {
            $u = $users->get($shop->id);
            $sa = $sales->get($shop->id);
            $or = $orders->get($shop->id);
            $last = collect([$lastSale[$shop->id] ?? null, $lastOrder[$shop->id] ?? null])->filter()->max();
            return [
                'id' => $shop->id,
                'name' => $shop->name,
                'type' => $shop->shopType?->name,
                'type_slug' => $shop->shopType?->slug,
                'is_active' => (bool) $shop->is_active,
                'users' => (int) ($u->users ?? 0),
                'active_users' => (int) ($u->active_users ?? 0),
                'bills_today' => (int) ($sa->bills ?? 0) + (int) ($or->bills ?? 0),
                'sales_today' => round((float) ($sa->total ?? 0) + (float) ($or->total ?? 0), 2),
                'last_activity' => $last,
            ];
        });

        $attention = [];
        $noUsers = $shops->where('is_active', true)->where('users', 0)->pluck('name');
        if ($noUsers->count()) $attention[] = ['tone' => 'warn', 'text' => $noUsers->count() . ' active shop(s) have no users: ' . $noUsers->take(4)->implode(', ')];
        $idle = $shops->where('is_active', true)->where('users', '>', 0)->filter(fn ($s) => !$s['last_activity'] || $s['last_activity'] < now()->subDays(3))->pluck('name');
        if ($idle->count()) $attention[] = ['tone' => 'info', 'text' => $idle->count() . ' shop(s) with no sales for 3+ days: ' . $idle->take(4)->implode(', ')];
        $orphans = User::whereDoesntHave('roles', fn ($q) => $q->whereIn('slug', ['super_admin', 'executive']))
            ->whereDoesntHave('shopAssignments')->count();
        if ($orphans) $attention[] = ['tone' => 'warn', 'text' => $orphans . ' user(s) are not assigned to any shop and cannot use the app'];
        $inactiveUsers = User::where('is_active', false)->count();
        if ($inactiveUsers) $attention[] = ['tone' => 'muted', 'text' => $inactiveUsers . ' user account(s) are switched off'];

        return [
            'shops_overview' => $shops->values(),
            'today' => [
                'bills' => $shops->sum('bills_today'),
                'sales' => round($shops->sum('sales_today'), 2),
                'shops_selling' => $shops->where('bills_today', '>', 0)->count(),
            ],
            'attention' => $attention,
        ];
    }
}
