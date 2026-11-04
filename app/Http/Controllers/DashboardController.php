<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\RawMaterial;
use App\Models\StockTransaction;

class DashboardController extends Controller
{
    public function index()
    {
        $totalCategories = Category::count();
        $totalMaterials = RawMaterial::active()->count();
        $lowStockMaterials = RawMaterial::active()->where('minimum_stock', '>', 0)
            ->whereColumn('stock', '<=', 'minimum_stock')
            ->count();
        $recentTransactions = StockTransaction::with(['rawMaterial', 'user'])
            ->latest('transaction_date')
            ->latest('id')
            ->take(10)
            ->get();
        $lowStockItems = RawMaterial::active()->with('category')
            ->where('minimum_stock', '>', 0)
            ->whereColumn('stock', '<=', 'minimum_stock')
            ->get();

        return view('dashboard.index', compact(
            'totalCategories',
            'totalMaterials',
            'lowStockMaterials',
            'recentTransactions',
            'lowStockItems'
        ));
    }
}
