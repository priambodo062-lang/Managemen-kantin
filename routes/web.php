<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\RawMaterialController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ShelfLifeController;
use App\Http\Controllers\StockTransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [RawMaterialController::class, 'index'])->name('dashboard');
Route::resource('categories', CategoryController::class);
Route::resource('raw-materials', RawMaterialController::class);
Route::resource('stock-transactions', StockTransactionController::class);

Route::get('/shopping-list', [OperationsController::class, 'shoppingList'])->name('shopping-list.index');
Route::patch('/shopping-list/{shoppingPlan}', [OperationsController::class, 'receiveShoppingPlan'])->name('shopping-list.receive');
Route::get('/suppliers', [OperationsController::class, 'suppliers'])->name('suppliers.index');
Route::get('/monthly-report', [OperationsController::class, 'monthlyReport'])->name('monthly-report');
Route::get('/shelf-life', [ShelfLifeController::class, 'index'])->name('shelf-life.index');
Route::post('/shelf-life/batches', [ShelfLifeController::class, 'storeBatch'])->name('shelf-life.batches.store');
Route::get('/pengaturan', [SettingsController::class, 'index'])->name('settings.index');
Route::put('/pengaturan', [SettingsController::class, 'update'])->name('settings.update');
