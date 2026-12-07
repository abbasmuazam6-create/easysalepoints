<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;

// ============================================================
// ✅ ALL USE STATEMENTS AT THE TOP (NOT INSIDE ROUTES)
// ============================================================
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\FeedTypeController;
use App\Http\Controllers\Api\StockMovementController;
use App\Http\Controllers\Api\DamagedItemController;
use App\Http\Controllers\Api\ShopSettingController;
use App\Http\Controllers\Api\SystemConfigController;
use App\Http\Controllers\Api\FeatureController;
use App\Http\Controllers\Api\FieldDefinitionController;
use App\Http\Controllers\Api\LocationTypeController;
use App\Http\Controllers\Api\PurchaseController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\CustomerReceiptController;
use App\Http\Controllers\Api\SaleController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\ExpenseCategoryController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ReportController;

// ✅ ADMIN CONTROLLERS
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\ShopController;
use App\Http\Controllers\Admin\ShopTypeController;
use App\Http\Controllers\Admin\FeatureController as AdminFeatureController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\PermissionController;

// ✅ API SHOP CONTROLLER (for user shops)
use App\Http\Controllers\Api\ShopController as ApiShopController;

// ============================================================
// ✅ DEFINE RATE LIMITER
// ============================================================
RateLimiter::for('api', function (Request $request) {
    return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
});

// ============================================================
// PUBLIC ROUTES (No Auth)
// ============================================================
Route::post('/login', [AuthController::class, 'login']);
// Staff / rider mobile app login (username + password). Web login above is unchanged.
Route::middleware('throttle:10,1')->post('/staff-app/login', [\App\Http\Controllers\Api\Staff\StaffAppAuthController::class, 'login']);

// ============================================================
// PROTECTED ROUTES (Requires Auth + Shop Context)
// ============================================================
Route::middleware(['auth:sanctum', 'shop.context'])->group(function () {
    
    // ============================================================
    // AUTH ROUTES (No permissions needed)
    // ============================================================
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/user/switch-shop', [AuthController::class, 'switchShop']);
    
    // ============================================================
    // ✅ SHOP ROUTES (No permissions needed)
    // ============================================================
    Route::get('/shop', [ApiShopController::class, 'currentShop']);
    Route::get('/shops', [ApiShopController::class, 'userShops']);

    // ============================================================
    // ✅ PRODUCTS ROUTES
    // ============================================================
    Route::middleware('permission:products.view')->get('/products', [ProductController::class, 'index']);
    Route::middleware('permission:products.create')->post('/products', [ProductController::class, 'store']);
    Route::middleware('permission:products.view')->get('/products/{id}', [ProductController::class, 'show']);
    Route::middleware('permission:products.edit')->put('/products/{id}', [ProductController::class, 'update']);
    Route::middleware('permission:products.delete')->delete('/products/{id}', [ProductController::class, 'destroy']);
    Route::middleware('permission:products.view')->get('/products/barcode/{barcode}', [ProductController::class, 'getByBarcode']);
    Route::middleware('permission:products.view')->get('/products/sku/{sku}', [ProductController::class, 'getBySku']);
    Route::middleware('permission:products.edit')->post('/products/{id}/stock', [ProductController::class, 'updateStock']);
    Route::middleware('permission:products.view')->get('/products/{id}/history', [ProductController::class, 'history']);
    Route::middleware('permission:products.create')->post('products/import', [ProductController::class, 'import']);
    Route::middleware('permission:products.edit')->post('/products/{id}/damaged', [ProductController::class, 'markDamaged']);
    Route::middleware('permission:products.view')->get('/products/export', [ProductController::class, 'export']);
    Route::middleware('permission:products.edit')->post('/products/{id}/transfer', [ProductController::class, 'transferStock']);
    Route::middleware('permission:products.delete')->post('/products/{id}/restore', [ProductController::class, 'restore']);
    Route::middleware('permission:products.delete')->delete('/products/{id}/force-delete', [ProductController::class, 'forceDelete']);
    Route::middleware('permission:products.view')->get('/products/all/with-trashed', [ProductController::class, 'getAllWithTrashed']);

    // ============================================================
    // ✅ CATEGORIES ROUTES
    // ============================================================
    Route::middleware('permission:categories.view')->get('/categories', [CategoryController::class, 'index']);
    Route::middleware('permission:categories.create')->post('/categories', [CategoryController::class, 'store']);
    Route::middleware('permission:categories.view')->get('/categories/{id}', [CategoryController::class, 'show']);
    Route::middleware('permission:categories.edit')->put('/categories/{id}', [CategoryController::class, 'update']);
    Route::middleware('permission:categories.delete')->delete('/categories/{id}', [CategoryController::class, 'destroy']);

    // ============================================================
    // ✅ BRANDS ROUTES
    // ============================================================
    Route::middleware('permission:brands.view')->get('/brands', [BrandController::class, 'index']);
    Route::middleware('permission:brands.create')->post('/brands', [BrandController::class, 'store']);
    Route::middleware('permission:brands.view')->get('/brands/{id}', [BrandController::class, 'show']);
    Route::middleware('permission:brands.edit')->put('/brands/{id}', [BrandController::class, 'update']);
    Route::middleware('permission:brands.delete')->delete('/brands/{id}', [BrandController::class, 'destroy']);

    // ============================================================
    // ✅ LOCATIONS ROUTES
    // ============================================================
    Route::middleware('permission:locations.view')->get('locations/types', [LocationController::class, 'types']);
    Route::middleware('permission:locations.view')->get('locations/stock-summary', [LocationController::class, 'stockSummary']);
    Route::middleware('permission:locations.view')->get('locations', [LocationController::class, 'index']);
    Route::middleware('permission:locations.view')->get('locations/{id}', [LocationController::class, 'show']);
    Route::middleware('permission:locations.create')->post('locations', [LocationController::class, 'store']);
    Route::middleware('permission:locations.edit')->put('locations/{id}', [LocationController::class, 'update']);
    Route::middleware('permission:locations.delete')->delete('locations/{id}', [LocationController::class, 'destroy']);

    // ============================================================
    // ✅ FEED TYPES ROUTES
    // ============================================================
    Route::middleware('permission:feed-types.view')->get('feed-types', [FeedTypeController::class, 'index']);
    Route::middleware('permission:feed-types.create')->post('feed-types', [FeedTypeController::class, 'store']);
    Route::middleware('permission:feed-types.view')->get('feed-types/{id}', [FeedTypeController::class, 'show']);
    Route::middleware('permission:feed-types.edit')->put('feed-types/{id}', [FeedTypeController::class, 'update']);
    Route::middleware('permission:feed-types.delete')->delete('feed-types/{id}', [FeedTypeController::class, 'destroy']);

    // ============================================================
    // ✅ STOCK MOVEMENT ROUTES
    // ============================================================
    Route::middleware('permission:stock-movements.view')->get('stock-movements', [StockMovementController::class, 'index']);
    Route::middleware('permission:stock-movements.view')->get('stock-movements/product/{productId}/summary', [StockMovementController::class, 'summary']);
    Route::middleware('permission:stock-movements.create')->post('stock-movements/transfer', [StockMovementController::class, 'transfer']);

    // ============================================================
    // ✅ DAMAGED ITEMS ROUTES
    // ============================================================
    Route::middleware('permission:damaged-items.view')->get('damaged-items', [DamagedItemController::class, 'index']);
    Route::middleware('permission:damaged-items.create')->post('damaged-items', [DamagedItemController::class, 'store']);
    Route::middleware('permission:damaged-items.edit')->post('damaged-items/{id}/claim', [DamagedItemController::class, 'claim']);
    Route::middleware('permission:damaged-items.edit')->post('damaged-items/{id}/refund', [DamagedItemController::class, 'refund']);
    Route::middleware('permission:damaged-items.delete')->delete('damaged-items/{id}', [DamagedItemController::class, 'destroy']);

// ============================================================
// ✅ CUSTOMERS ROUTES
// ============================================================
Route::middleware('permission:customers.view')->get('/customers', [CustomerController::class, 'index']);
Route::middleware('permission:customers.create')->post('/customers', [CustomerController::class, 'store']);
Route::middleware('permission:customers.view')->get('/customers/all/with-trashed', [CustomerController::class, 'indexWithTrashed']);

// ✅ Fix: Added '/customers' prefix to ledger routes
Route::middleware('permission:customers.view')->get('/customers/{id}/ledger', [CustomerController::class, 'ledger']);
Route::middleware('permission:customers.view')->get('/customers/{id}/ledger/export', [CustomerController::class, 'exportLedger']);

Route::middleware('permission:customers.view')->get('/customers/{id}', [CustomerController::class, 'show']);
Route::middleware('permission:customers.edit')->put('/customers/{id}', [CustomerController::class, 'update']);
Route::middleware('permission:customers.delete')->delete('/customers/{id}', [CustomerController::class, 'destroy']);
Route::middleware('permission:customers.edit')->post('/customers/{id}/restore', [CustomerController::class, 'restore']);
    // ============================================================
    // ✅ CUSTOMER RECEIPTS ROUTES
    // ============================================================
Route::prefix('customer-receipts')->group(function () {
    Route::middleware('permission:customer-receipts.view')->get('/', [CustomerReceiptController::class, 'index']);
    Route::middleware('permission:customer-receipts.view')->get('/with-trashed', [CustomerReceiptController::class, 'getWithTrashed']);
    Route::middleware('permission:customer-receipts.view')->get('/{id}', [CustomerReceiptController::class, 'show']);
    Route::middleware('permission:payments.create')->post('/pay', [CustomerReceiptController::class, 'payReceipts']);
    Route::middleware('permission:payments.create')->post('/partial-pay', [CustomerReceiptController::class, 'partialPayReceipts']);
    Route::middleware('permission:customer-receipts.delete')->delete('/bulk', [CustomerReceiptController::class, 'bulkDelete']);
    Route::middleware('permission:customer-receipts.delete')->delete('/{id}', [CustomerReceiptController::class, 'destroy']);
    Route::middleware('permission:customer-receipts.edit')->put('/{id}', [CustomerReceiptController::class, 'update']);
    Route::middleware('permission:customer-receipts.edit')->post('/{id}/restore', [CustomerReceiptController::class, 'restore']);
    Route::middleware('permission:payments.delete')->post('/{id}/revert', [CustomerReceiptController::class, 'revertPayment']);
    });
// ============================================================
    // ✅ SUPPLIERS ROUTES
    // ============================================================
    Route::prefix('suppliers')->group(function () {
        Route::middleware('permission:suppliers.view')->get('/', [SupplierController::class, 'index']);
        Route::middleware('permission:suppliers.create')->post('/', [SupplierController::class, 'store']);
        Route::middleware('permission:suppliers.view')->get('/with-trashed', [SupplierController::class, 'indexWithTrashed']);
        
        // Fixed: Changed 'getSupplierLedger' to 'ledger' to match SupplierController.php
        Route::middleware('permission:suppliers.view')->get('/{id}/ledger', [SupplierController::class, 'ledger']);
        
        Route::middleware('permission:suppliers.view')->get('/{id}', [SupplierController::class, 'show']);
        Route::middleware('permission:suppliers.edit')->put('/{id}', [SupplierController::class, 'update']);
        Route::middleware('permission:suppliers.delete')->delete('/{id}', [SupplierController::class, 'destroy']);
        Route::middleware('permission:suppliers.edit')->post('/{id}/restore', [SupplierController::class, 'restore']);
    });
    // ============================================================
    // ✅ PURCHASES ROUTES
    // ============================================================
    Route::prefix('purchases')->group(function () {
        Route::middleware('permission:purchases.delete')->delete('/bulk', [PurchaseController::class, 'bulkDelete']);
        Route::middleware('permission:purchases.view')->get('/', [PurchaseController::class, 'index']);
        Route::middleware('permission:purchases.view')->get('/with-trashed', [PurchaseController::class, 'getWithTrashed']);
        Route::middleware('permission:purchases.create')->post('/', [PurchaseController::class, 'store']);
        Route::middleware('permission:purchases.create')->post('/import', [PurchaseController::class, 'import']);
        Route::middleware('permission:payments.create')->post('/pay', [PurchaseController::class, 'payPurchases']);
        Route::middleware('permission:payments.create')->post('/partial-pay', [PurchaseController::class, 'partialPayPurchases']);
        Route::middleware('permission:purchases.edit')->post('/{id}/restore', [PurchaseController::class, 'restore']);
        Route::middleware('permission:payments.delete')->post('/{id}/revert', [PurchaseController::class, 'revertPayment']);
        Route::middleware('permission:purchases.view')->get('/{id}', [PurchaseController::class, 'show']);
        Route::middleware('permission:purchases.edit')->put('/{id}', [PurchaseController::class, 'update']);
        Route::middleware('permission:purchases.delete')->delete('/{id}', [PurchaseController::class, 'destroy']);
        Route::middleware('permission:purchases.delete')->delete('/{id}/force', [PurchaseController::class, 'forceDelete']);
    });

    // ============================================================
    // ✅ SALES ROUTES
    // ============================================================
    Route::middleware('permission:sales.view')->get('/sales', [SaleController::class, 'index']);
    Route::middleware('permission:sales.create')->post('/sales', [SaleController::class, 'store']);
    Route::middleware('permission:sales.create')->post('/sales/hold', [SaleController::class, 'hold']);
    Route::middleware('permission:sales.view')->get('/sales/held', [SaleController::class, 'getHeldSales']);
    Route::middleware('permission:sales.delete')->delete('/sales/held/{id}', [SaleController::class, 'deleteHeldSale']);
    Route::middleware('permission:sales.view')->get('/sales/{id}', [SaleController::class, 'show']);
    Route::middleware('permission:sales.delete')->delete('/sales/{id}', [SaleController::class, 'destroy']);
    Route::middleware('permission:sales.view')->get('/sales/customer/{customerId}/balance', [SaleController::class, 'getCustomerBalance']);

// ============================================================
// ✅ EXPENSES ROUTES
// ============================================================
Route::prefix('expenses')->group(function () {
    Route::middleware('permission:expenses.view')->get('/', [ExpenseController::class, 'index']);
    Route::middleware('permission:expenses.view')->get('/with-trashed', [ExpenseController::class, 'indexWithTrashed']);
    Route::middleware('permission:expenses.create')->post('/', [ExpenseController::class, 'store']);
    Route::middleware('permission:expenses.view')->get('/{id}', [ExpenseController::class, 'show']);
    Route::middleware('permission:expenses.edit')->put('/{id}', [ExpenseController::class, 'update']);
    Route::middleware('permission:expenses.delete')->delete('/{id}', [ExpenseController::class, 'destroy']);
    Route::middleware('permission:expenses.edit')->post('/{id}/restore', [ExpenseController::class, 'restore']);
    Route::middleware('permission:expenses.delete')->delete('/bulk', [ExpenseController::class, 'bulkDelete']);
});
    // ============================================================
    // ✅ EXPENSE CATEGORIES ROUTES
    // ============================================================
    Route::prefix('expense-categories')->group(function () {
        Route::middleware('permission:expense-categories.view')->get('/', [ExpenseCategoryController::class, 'index']);
        Route::middleware('permission:expense-categories.create')->post('/', [ExpenseCategoryController::class, 'store']);
        Route::middleware('permission:expense-categories.edit')->put('/{id}', [ExpenseCategoryController::class, 'update']);
        Route::middleware('permission:expense-categories.delete')->delete('/{id}', [ExpenseCategoryController::class, 'destroy']);
    });

    // ============================================================
    // ✅ PAYMENTS ROUTES
    // ============================================================
    Route::middleware('permission:payments.view')->get('/payments', [PaymentController::class, 'index']);
    Route::middleware('permission:payments.create')->post('/payments', [PaymentController::class, 'store']);
    Route::middleware('permission:payments.view')->get('/payments/{id}', [PaymentController::class, 'show']);
    Route::middleware('permission:payments.edit')->put('/payments/{id}', [PaymentController::class, 'update']);
    Route::middleware('permission:payments.delete')->delete('/payments/{id}', [PaymentController::class, 'destroy']);

    // ============================================================
    // ✅ SHOP SETTINGS ROUTES
    // ============================================================
    Route::middleware('permission:shop-settings.view')->get('settings', [ShopSettingController::class, 'index']);
    Route::middleware('permission:shop-settings.view')->get('shop-settings', [ShopSettingController::class, 'index']);
    Route::middleware('permission:shop-settings.view')->get('shop-settings/{key}', [ShopSettingController::class, 'show']);
    Route::middleware('permission:shop-settings.edit')->put('shop-settings/{key}', [ShopSettingController::class, 'update']);
    Route::middleware('permission:shop-settings.edit')->post('shop-settings/bulk', [ShopSettingController::class, 'bulkUpdate']);
    Route::middleware('permission:shop-settings.delete')->delete('shop-settings/{key}', [ShopSettingController::class, 'destroy']);

    // General Settings of the current shop (shop admins; super admins can also use /admin/shops/{id})
    Route::middleware('permission:shop-settings.edit')->put('shop/profile', [\App\Http\Controllers\Api\ShopProfileController::class, 'update']);
    Route::middleware('permission:shop-settings.edit')->post('shop/logo', [\App\Http\Controllers\Api\ShopProfileController::class, 'uploadLogo']);
    Route::middleware('permission:shop-settings.edit')->delete('shop/logo', [\App\Http\Controllers\Api\ShopProfileController::class, 'removeLogo']);

    // ============================================================
    // ✅ SYSTEM CONFIG ROUTES (Super Admin only)
    // ============================================================
    Route::prefix('system')->group(function () {
        Route::middleware('permission:settings.view')->get('configs', [SystemConfigController::class, 'index']);
        Route::get('configs/public', [SystemConfigController::class, 'public']); // Public, no permission needed
        Route::middleware('permission:settings.edit')->post('configs', [SystemConfigController::class, 'store']);
        Route::middleware('permission:settings.view')->get('configs/{key}', [SystemConfigController::class, 'show']);
        Route::middleware('permission:settings.edit')->put('configs/{key}', [SystemConfigController::class, 'update']);
        Route::middleware('permission:settings.edit')->post('configs/bulk', [SystemConfigController::class, 'bulkUpdate']);
        Route::middleware('permission:settings.delete')->delete('configs/{key}', [SystemConfigController::class, 'destroy']);
    });

    // ============================================================
    // ✅ FEATURES ROUTES (Super Admin only)
    // ============================================================
    Route::prefix('features')->group(function () {
        Route::middleware('permission:settings.view')->get('/', [FeatureController::class, 'index']);
        Route::middleware('permission:settings.edit')->post('/', [FeatureController::class, 'store']);
        Route::middleware('permission:settings.view')->get('/shop', [FeatureController::class, 'shopFeatures']);
        Route::middleware('permission:settings.edit')->post('/assign', [FeatureController::class, 'assignToShop']);
        Route::middleware('permission:settings.view')->get('/{id}', [FeatureController::class, 'show']);
        Route::middleware('permission:settings.edit')->put('/{id}', [FeatureController::class, 'update']);
        Route::middleware('permission:settings.delete')->delete('/{id}', [FeatureController::class, 'destroy']);
    });

    // ============================================================
    // ✅ FIELD DEFINITIONS ROUTES (Super Admin only)
    // ============================================================
    Route::prefix('field-definitions')->group(function () {
        Route::middleware('permission:settings.view')->get('/', [FieldDefinitionController::class, 'index']);
        Route::middleware('permission:settings.view')->get('/grouped', [FieldDefinitionController::class, 'grouped']);
        Route::middleware('permission:settings.edit')->post('/', [FieldDefinitionController::class, 'store']);
        Route::middleware('permission:settings.view')->get('/{id}', [FieldDefinitionController::class, 'show']);
        Route::middleware('permission:settings.edit')->put('/{id}', [FieldDefinitionController::class, 'update']);
        Route::middleware('permission:settings.delete')->delete('/{id}', [FieldDefinitionController::class, 'destroy']);
    });

    // ============================================================
    // ✅ LOCATION TYPES ROUTES (Super Admin only)
    // ============================================================
    Route::prefix('location-types')->group(function () {
        Route::middleware('permission:settings.view')->get('/', [LocationTypeController::class, 'index']);
        Route::middleware('permission:settings.edit')->post('/', [LocationTypeController::class, 'store']);
        Route::middleware('permission:settings.view')->get('/{id}', [LocationTypeController::class, 'show']);
        Route::middleware('permission:settings.edit')->put('/{id}', [LocationTypeController::class, 'update']);
        Route::middleware('permission:settings.delete')->delete('/{id}', [LocationTypeController::class, 'destroy']);
    });

// ============================================================
// ✅ DASHBOARD ROUTES
// ============================================================
Route::middleware('permission:dashboard.view')->get('/dashboard', [DashboardController::class, 'index']);
Route::middleware('permission:dashboard.view')->get('/dashboard/shop-comparison', [DashboardController::class, 'shopComparison']);
Route::middleware('permission:dashboard.view')->get('/dashboard/demands', [DashboardController::class, 'getDemands']);
Route::middleware('permission:dashboard.edit')->post('/dashboard/demands', [DashboardController::class, 'createDemand']);
Route::middleware('permission:dashboard.edit')->put('/dashboard/demands/{id}', [DashboardController::class, 'updateDemand']);
Route::middleware('permission:dashboard.delete')->delete('/dashboard/demands/{id}', [DashboardController::class, 'deleteDemand']);
    // ============================================================
    // ✅ REPORTS ROUTES
    // ============================================================
    Route::prefix('reports')->group(function () {
        Route::middleware('permission:reports.view')->get('/daily-cashflow', [ReportController::class, 'dailyCashflow']);
        Route::middleware('permission:reports.view')->get('/profit-analysis', [ReportController::class, 'profitAnalysis']);
        Route::middleware('permission:reports.view')->get('/progress-dashboard', [ReportController::class, 'progressDashboard']);
        Route::middleware('permission:reports.view')->get('/bottleneck-breaker', [ReportController::class, 'bottleneckBreaker']);
        Route::middleware('permission:reports.view')->get('/unit-variability', [ReportController::class, 'unitVariability']);
    });

    // ============================================================
    // RESTAURANT MODULE (only works for shops of type "restaurant")
    // ============================================================
    require __DIR__ . '/restaurant.php';

    // STAFF MODULE (staff list, attendance, salaries) - general, any shop type
    require __DIR__ . '/staff.php';

    // INVENTORY MODULE (stock items, stock-in bills, wastage, recipes) - general, any shop type
    require __DIR__ . '/inventory.php';

    // ============================================================
    // ✅ ADMIN ROUTES (Super Admin only)
    // ============================================================
    Route::prefix('admin')->middleware(['admin'])->group(function () {
        
        // Dashboard
        Route::middleware('permission:admin.dashboard.view')->get('/dashboard', [AdminDashboardController::class, 'index']);
        
        // Users
        Route::middleware('permission:admin.users.view')->get('/users', [UserController::class, 'index']);
        Route::middleware('permission:admin.users.create')->post('/users', [UserController::class, 'store']);
        Route::middleware('permission:admin.users.view')->get('/users/{id}', [UserController::class, 'show']);
        Route::middleware('permission:admin.users.edit')->put('/users/{id}', [UserController::class, 'update']);
        Route::middleware('permission:admin.users.delete')->delete('/users/{id}', [UserController::class, 'destroy']);

        Route::middleware('permission:admin.users.edit')->post('/users/{id}/assign-shop', [UserController::class, 'assignShop']);
        Route::middleware('permission:admin.users.edit')->delete('/users/{id}/remove-shop/{shopId}', [UserController::class, 'removeShop']);
        Route::middleware('permission:admin.users.edit')->post('/users/{id}/toggle-shop/{shopId}', [UserController::class, 'toggleShop']);

        Route::middleware('permission:admin.roles.view')->get('/roles', [UserController::class, 'roles']);
        Route::middleware('permission:admin.roles.view')->get('/shop-roles', [UserController::class, 'shopRoles']);
        
        // Shops
        Route::middleware('permission:admin.shops.view')->get('/shops', [ShopController::class, 'index']);
        Route::middleware('permission:admin.shops.create')->post('/shops', [ShopController::class, 'store']);
        Route::middleware('permission:admin.shops.view')->get('/shops/{id}', [ShopController::class, 'show']);
        Route::middleware('permission:admin.shops.edit')->put('/shops/{id}', [ShopController::class, 'update']);
        Route::middleware('permission:admin.shops.delete')->delete('/shops/{id}', [ShopController::class, 'destroy']);
        Route::middleware('permission:admin.shops.edit')->post('/shops/{id}/toggle-status', [ShopController::class, 'toggleStatus']);
        Route::middleware('permission:admin.shops.edit')->post('/shops/toggle-module', [ShopController::class, 'toggleModule']);
        Route::middleware('permission:admin.shops.edit')->post('/shops/update-modules', [ShopController::class, 'updateModules']);
        Route::middleware('permission:admin.shops.edit')->post('/shops/{id}/logo', [ShopController::class, 'uploadLogo']);
        Route::middleware('permission:admin.shops.edit')->delete('/shops/{id}/logo', [ShopController::class, 'removeLogo']);
        
        // Shop Types
        Route::middleware('permission:admin.shop-types.view')->get('/shop-types', [ShopTypeController::class, 'index']);
        Route::middleware('permission:admin.shop-types.create')->post('/shop-types', [ShopTypeController::class, 'store']);
        Route::middleware('permission:admin.shop-types.view')->get('/shop-types/{id}', [ShopTypeController::class, 'show']);
        Route::middleware('permission:admin.shop-types.edit')->put('/shop-types/{id}', [ShopTypeController::class, 'update']);
        Route::middleware('permission:admin.shop-types.delete')->delete('/shop-types/{id}', [ShopTypeController::class, 'destroy']);
        
        // Features
        Route::middleware('permission:admin.features.view')->get('/features', [AdminFeatureController::class, 'index']);
        Route::middleware('permission:admin.features.create')->post('/features', [AdminFeatureController::class, 'store']);
        Route::middleware('permission:admin.features.view')->get('/features/{id}', [AdminFeatureController::class, 'show']);
        Route::middleware('permission:admin.features.edit')->put('/features/{id}', [AdminFeatureController::class, 'update']);
        Route::middleware('permission:admin.features.delete')->delete('/features/{id}', [AdminFeatureController::class, 'destroy']);

        // ✅ ROLES MANAGEMENT
        Route::middleware('permission:admin.roles.view')->get('/roles', [RoleController::class, 'index']);
        Route::middleware('permission:admin.roles.create')->post('/roles', [RoleController::class, 'store']);
        Route::middleware('permission:admin.roles.view')->get('/roles/{id}', [RoleController::class, 'show']);
        Route::middleware('permission:admin.roles.edit')->put('/roles/{id}', [RoleController::class, 'update']);
        Route::middleware('permission:admin.roles.delete')->delete('/roles/{id}', [RoleController::class, 'destroy']);
        Route::middleware('permission:admin.roles.view')->get('/roles/{id}/permissions', [RoleController::class, 'permissions']);
        Route::middleware('permission:admin.roles.edit')->post('/roles/{id}/permissions', [RoleController::class, 'assignPermissions']);

        // ✅ PERMISSIONS MANAGEMENT
        Route::middleware('permission:admin.permissions.view')->get('/permissions', [PermissionController::class, 'index']);
        Route::middleware('permission:admin.permissions.view')->get('/permissions/groups', [PermissionController::class, 'groups']);
        Route::middleware('permission:admin.permissions.create')->post('/permissions', [PermissionController::class, 'store']);
        Route::middleware('permission:admin.permissions.view')->get('/permissions/{id}', [PermissionController::class, 'show']);
        Route::middleware('permission:admin.permissions.edit')->put('/permissions/{id}', [PermissionController::class, 'update']);
        Route::middleware('permission:admin.permissions.delete')->delete('/permissions/{id}', [PermissionController::class, 'destroy']);
    });
    
}); // ✅ Closing brace for middleware group