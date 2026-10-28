<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\RawMaterialController;
use App\Http\Controllers\ShelfLifeController;
use App\Http\Controllers\StockTransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [RawMaterialController::class, 'index'])->name('dashboard');
Route::resource('categories', CategoryController::class);
Route::resource('raw-materials', RawMaterialController::class);
Route::resource('stock-transactions', StockTransactionController::class);

Route::get('/shopping-list', [OperationsController::class, 'shoppingList'])->name('shopping-list.index');
Route::post('/shopping-list', [OperationsController::class, 'storeShoppingPlan'])->name('shopping-list.store');
Route::patch('/shopping-list/{shoppingPlan}', [OperationsController::class, 'receiveShoppingPlan'])->name('shopping-list.receive');
Route::get('/suppliers', [OperationsController::class, 'suppliers'])->name('suppliers.index');
Route::post('/suppliers', [OperationsController::class, 'storeSupplier'])->name('suppliers.store');
Route::get('/monthly-report', [OperationsController::class, 'monthlyReport'])->name('monthly-report');
Route::get('/shelf-life', [ShelfLifeController::class, 'index'])->name('shelf-life.index');
Route::post('/shelf-life/batches', [ShelfLifeController::class, 'storeBatch'])->name('shelf-life.batches.store');
