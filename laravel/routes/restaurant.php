<?php

/*
|--------------------------------------------------------------------------
| Restaurant module routes
|--------------------------------------------------------------------------
| Loaded from routes/api.php INSIDE the auth:sanctum + shop.context group.
| Every controller also refuses to work unless the acting shop's type is
| "restaurant", so these routes cannot touch fodder / auto-parts data.
*/

use App\Http\Controllers\Api\Restaurant\RestaurantMenuController;
use App\Http\Controllers\Api\Restaurant\RestaurantOrderController;
use App\Http\Controllers\Api\Restaurant\RestaurantPaymentHistoryController;
use App\Http\Controllers\Api\Restaurant\RestaurantReportController;
use App\Http\Controllers\Api\Restaurant\RestaurantSettingsController;
use Illuminate\Support\Facades\Route;

Route::prefix('restaurant')->group(function () {

    // Settings (POS needs to read them, so read = POS permission)
    Route::middleware('permission:restaurant-pos.view')->get('/settings', [RestaurantSettingsController::class, 'show']);
    Route::middleware('permission:restaurant-settings.edit')->put('/settings', [RestaurantSettingsController::class, 'update']);
    Route::middleware('permission:restaurant-menu.create')->post('/setup/starter-menu', [RestaurantSettingsController::class, 'starterMenu']);

    // POS menu (all items incl. sold-out, grouped by category)
    Route::middleware('permission:restaurant-pos.view')->get('/pos/menu', [RestaurantMenuController::class, 'posMenu']);

    // Menu management
    Route::middleware('permission:restaurant-menu.view')->get('/menu/categories', [RestaurantMenuController::class, 'categories']);
    Route::middleware('permission:restaurant-menu.create')->post('/menu/categories', [RestaurantMenuController::class, 'storeCategory']);
    Route::middleware('permission:restaurant-menu.edit')->put('/menu/categories/{id}', [RestaurantMenuController::class, 'updateCategory'])->whereNumber('id');
    Route::middleware('permission:restaurant-menu.delete')->delete('/menu/categories/{id}', [RestaurantMenuController::class, 'destroyCategory'])->whereNumber('id');

    Route::middleware('permission:restaurant-menu.view')->get('/menu/items', [RestaurantMenuController::class, 'items']);
    Route::middleware('permission:restaurant-menu.create')->post('/menu/items', [RestaurantMenuController::class, 'storeItem']);
    Route::middleware('permission:restaurant-menu.edit')->put('/menu/items/{id}', [RestaurantMenuController::class, 'updateItem'])->whereNumber('id');
    Route::middleware('permission:restaurant-menu.edit')->post('/menu/items/{id}/image', [RestaurantMenuController::class, 'uploadItemImage'])->whereNumber('id');
    Route::middleware('permission:restaurant-menu.delete')->delete('/menu/items/{id}', [RestaurantMenuController::class, 'destroyItem'])->whereNumber('id');
    // One-tap sold out / available (cashier or kitchen may need it)
    Route::middleware('permission:restaurant-pos.view')->post('/menu/items/{id}/toggle', [RestaurantMenuController::class, 'toggleItem'])->whereNumber('id');

    // Orders
    Route::middleware('permission:restaurant-orders.view')->get('/orders', [RestaurantOrderController::class, 'index']);
    Route::middleware('permission:restaurant-orders.view')->get('/orders/{id}', [RestaurantOrderController::class, 'show'])->whereNumber('id');
    Route::middleware('permission:restaurant-pos.create')->post('/orders', [RestaurantOrderController::class, 'store']);
    Route::middleware('permission:restaurant-pos.create')->put('/orders/{id}', [RestaurantOrderController::class, 'update'])->whereNumber('id');
    Route::middleware('permission:restaurant-pos.create')->post('/orders/{id}/pay', [RestaurantOrderController::class, 'pay'])->whereNumber('id');
    Route::middleware('permission:restaurant-pos.create')->post('/orders/pay-many', [RestaurantOrderController::class, 'payMany']);
    Route::middleware('permission:restaurant-pos.create')->post('/khata/receive', [RestaurantOrderController::class, 'receiveKhata']);
    Route::middleware('permission:restaurant-orders.cancel')->post('/orders/{id}/cancel', [RestaurantOrderController::class, 'cancel'])->whereNumber('id');
    Route::middleware('permission:restaurant-orders.cancel')->post('/orders/{id}/revert-payment', [RestaurantOrderController::class, 'revertPayment'])->whereNumber('id');
    Route::middleware('permission:restaurant-orders.cancel')->post('/orders/{id}/undo-received', [RestaurantOrderController::class, 'undoReceived'])->whereNumber('id');
    Route::middleware('permission:restaurant-orders.delete')->delete('/orders/{id}', [RestaurantOrderController::class, 'destroy'])->whereNumber('id');
    Route::middleware('permission:restaurant-orders.delete')->post('/orders/{id}/restore', [RestaurantOrderController::class, 'restore'])->whereNumber('id');
    Route::middleware('permission:restaurant-pos.view')->get('/riders', [RestaurantOrderController::class, 'riders']);
    Route::middleware('permission:restaurant-pos.view')->get('/customers/search', [RestaurantOrderController::class, 'searchCustomers']);
    Route::middleware('permission:restaurant-pos.view')->post('/orders/{id}/printed', [RestaurantOrderController::class, 'markPrinted'])->whereNumber('id');

    // Kitchen (KOT queue)
    Route::middleware('permission:restaurant-pos.view')->get('/kitchen/ready-feed', [RestaurantOrderController::class, 'readyFeed']);
    Route::middleware('permission:restaurant-kitchen.view')->get('/kitchen/orders', [RestaurantOrderController::class, 'index']);
    Route::middleware('permission:restaurant-kitchen.view')->post('/orders/{id}/kitchen-status', [RestaurantOrderController::class, 'kitchenStatus'])->whereNumber('id');

    // Dashboard (money parts only for users with restaurant-reports.view)
    Route::get('/dashboard', [RestaurantReportController::class, 'dashboard']);

    // Reports
    Route::middleware('permission:restaurant-reports.view')->get('/reports/summary', [RestaurantReportController::class, 'summary']);
    Route::middleware('permission:restaurant-reports.view')->get('/payment-history', [RestaurantPaymentHistoryController::class, 'index']);
    Route::middleware('permission:restaurant-reports.view')->get('/reports/business', [RestaurantReportController::class, 'business']);
    Route::middleware('permission:restaurant-reports.view')->get('/reports/drawer', [RestaurantReportController::class, 'drawerCash']);
});
