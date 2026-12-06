<?php

/*
|--------------------------------------------------------------------------
| Inventory module routes (general: any shop type)
|--------------------------------------------------------------------------
| Loaded from routes/api.php INSIDE the auth:sanctum + shop.context group.
| Presets per shop type: config/inventory.php
*/

use App\Http\Controllers\Api\Inventory\InventoryController;
use Illuminate\Support\Facades\Route;

Route::prefix('inventory')->group(function () {
    Route::middleware('permission:inventory.view')->get('/meta', [InventoryController::class, 'meta']);

    // Stock items
    Route::middleware('permission:inventory.view')->get('/items', [InventoryController::class, 'items']);
    Route::middleware('permission:inventory.edit')->post('/items', [InventoryController::class, 'storeItem']);
    Route::middleware('permission:inventory.edit')->post('/items/starter', [InventoryController::class, 'starterItems']);
    Route::middleware('permission:inventory.edit')->put('/items/{id}', [InventoryController::class, 'updateItem'])->whereNumber('id');
    Route::middleware('permission:inventory.edit')->delete('/items/{id}', [InventoryController::class, 'destroyItem'])->whereNumber('id');
    // Opening stock, usage, wastage, correction
    Route::middleware('permission:inventory.edit')->post('/items/{id}/adjust', [InventoryController::class, 'adjust'])->whereNumber('id');

    // History / wastage report
    Route::middleware('permission:inventory.view')->get('/movements', [InventoryController::class, 'movements']);

    // Stock-in = supplier bill (normal purchase row; pay it in Supplier Bills / Purchases)
    Route::middleware('permission:inventory.view')->get('/stock-ins', [InventoryController::class, 'stockIns']);
    Route::middleware('permission:inventory-stock-in.create')->post('/stock-ins', [InventoryController::class, 'storeStockIn']);
    Route::middleware('permission:inventory-stock-in.delete')->delete('/stock-ins/{id}', [InventoryController::class, 'destroyStockIn'])->whereNumber('id');

    // Recipes (bill of materials)
    Route::middleware('permission:inventory.view')->get('/recipes', [InventoryController::class, 'recipe']);
    Route::middleware('permission:inventory-recipes.edit')->put('/recipes', [InventoryController::class, 'saveRecipe']);
});
