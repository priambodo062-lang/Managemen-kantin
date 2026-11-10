<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\RawMaterialController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ShelfLifeController;
use App\Http\Controllers\StockTransactionController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\LoginController;
use Illuminate\Support\Facades\Route;

Route::get('/masuk', [LoginController::class, 'create'])->name('login');
Route::post('/masuk', [LoginController::class, 'store'])->name('login.store');
Route::post('/keluar', [LoginController::class, 'destroy'])->name('logout');

Route::middleware(['auth'])->group(function () {
    Route::get('/', [RawMaterialController::class, 'index'])->name('dashboard');
    Route::resource('categories', CategoryController::class);
    Route::resource('raw-materials', RawMaterialController::class);
    Route::resource('stock-transactions', StockTransactionController::class);
    Route::resource('suppliers', SupplierController::class);

    Route::get('/shopping-list', [OperationsController::class, 'shoppingList'])->name('shopping-list.index');
    Route::patch('/shopping-list/{shoppingPlan}', [OperationsController::class, 'receiveShoppingPlan'])->name('shopping-list.receive');
    Route::delete('/shopping-list/{shoppingPlan}', [OperationsController::class, 'destroyShoppingPlan'])->name('shopping-list.destroy');
    Route::get('/monthly-report', [OperationsController::class, 'monthlyReport'])->name('monthly-report');
    Route::delete('/monthly-report/transactions/{transaction}', [StockTransactionController::class, 'destroyTransaction'])->name('monthly-report.transactions.destroy');
    Route::get('/shelf-life', [ShelfLifeController::class, 'index'])->name('shelf-life.index');
    Route::post('/shelf-life/batches', [ShelfLifeController::class, 'storeBatch'])->name('shelf-life.batches.store');
    Route::delete('/shelf-life/batches/{batch}', [ShelfLifeController::class, 'destroyBatch'])->name('shelf-life.batches.destroy');
    Route::get('/pengaturan', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/pengaturan', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
});
