<?php

namespace App\Http\Controllers;

use App\Models\RawMaterial;
use App\Models\ShelfLifeGuide;
use App\Models\ShoppingPlan;
use App\Models\StockTransaction;
use App\Models\StorageBatch;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OperationsController extends Controller
{
    public function suppliers()
    {
        $suppliers = Supplier::withCount([
            'rawMaterials' => fn ($query) => $query->active(),
        ])->latest()->paginate(10);
        $totalSuppliers = Supplier::count();
        $activeSuppliers = Supplier::where('is_active', true)->count();
        $coveredMaterials = RawMaterial::active()->whereNotNull('supplier_id')->count();
        $uncoveredMaterials = RawMaterial::active()->whereNull('supplier_id')->count();

        return view('suppliers.index', compact(
            'suppliers',
            'totalSuppliers',
            'activeSuppliers',
            'coveredMaterials',
            'uncoveredMaterials'
        ));
    }

    public function shoppingList()
    {
        $today = today();
        $deadline = $today->copy()->addMonthsNoOverflow(3);
        $plans = ShoppingPlan::with('rawMaterial.supplier')
            ->whereBetween('planned_date', [$today->toDateString(), $deadline->toDateString()])
            ->orderBy('planned_date')
            ->orderBy('status')
            ->get();

        return view('shopping-list.index', compact('plans', 'today', 'deadline'));
    }

    public function receiveShoppingPlan(Request $request, ShoppingPlan $shoppingPlan)
    {
        if ($shoppingPlan->status === 'received') {
            return redirect()->route('shopping-list.index')->with('success', 'Rencana belanja ini sudah diterima sebelumnya.');
        }

        $validated = $request->validate([
            'storage_location' => ['required', 'in:room,chiller,freezer'],
        ]);

        DB::transaction(function () use ($shoppingPlan, $validated) {
            $plan = ShoppingPlan::query()->lockForUpdate()->findOrFail($shoppingPlan->id);

            if ($plan->status === 'received') {
                return;
            }

            $material = RawMaterial::active()->lockForUpdate()->findOrFail($plan->raw_material_id);
            $guide = ShelfLifeGuide::whereBelongsTo($material)->first();
            if ($guide) {
                $this->ensureStorageLocationIsSupported($guide, $validated['storage_location']);
            }

            $previousStock = $material->stock;
            $currentStock = $previousStock + $plan->quantity;
            if ($material->max_stock !== null && $currentStock > $material->max_stock) {
                throw ValidationException::withMessages([
                    'storage_location' => "Penerimaan ditolak karena stok akan melewati batas maksimal {$material->max_stock} {$material->unit}. Kurangi stok atau sesuaikan rencana terlebih dahulu.",
                ]);
            }
            $purchaseDate = today();

            if ($guide) {
                StorageBatch::create([
                    'raw_material_id' => $material->id,
                    'storage_location' => $validated['storage_location'],
                    'quantity' => $plan->quantity,
                    'remaining_quantity' => $plan->quantity,
                    'stored_at' => now(),
                    'notes' => 'Penerimaan rencana belanja #'.$plan->id,
                ]);
            }

            StockTransaction::create([
                'raw_material_id' => $material->id,
                'user_id' => User::resolveOperatorId(),
                'type' => 'in',
                'quantity' => $plan->quantity,
                'previous_stock' => $previousStock,
                'current_stock' => $currentStock,
                'price' => $material->price,
                'notes' => 'Penerimaan rencana belanja #'.$plan->id,
                'transaction_date' => $purchaseDate,
            ]);

            $material->update([
                'stock' => $currentStock,
                'last_purchase_date' => $purchaseDate,
            ]);
            $plan->update(['status' => 'received']);
        });

        return redirect()->route('shopping-list.index')->with('success', 'Rencana belanja ditandai sudah diterima.');
    }

    private function ensureStorageLocationIsSupported(ShelfLifeGuide $guide, string $location): void
    {
        $supported = match ($location) {
            'room' => $guide->room_max_hours !== null,
            'chiller' => $guide->chiller_max_days !== null,
            'freezer' => $guide->freezer_quality_days !== null,
        };

        if (! $supported) {
            throw ValidationException::withMessages([
                'storage_location' => 'Pilih cara penyimpanan yang memiliki panduan untuk bahan ini.',
            ]);
        }
    }

    public function destroyShoppingPlan(ShoppingPlan $shoppingPlan)
    {
        if ($shoppingPlan->status === 'received') {
            return redirect()->route('shopping-list.index')
                ->withErrors(['shopping_plan' => 'Rencana belanja yang sudah diterima tidak dapat dihapus.']);
        }

        $shoppingPlan->delete();

        return redirect()->route('shopping-list.index')->with('success', 'Rencana belanja berhasil dihapus');
    }

    public function monthlyReport(Request $request)
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);
        $month = $validated['month'] ?? now()->format('Y-m');
        $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $transactions = StockTransaction::with(['rawMaterial.supplier', 'user'])
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('transaction_date')
            ->get();
        $inTransactions = $transactions->where('type', 'in');
        $outTransactions = $transactions->where('type', 'out');
        $totalIn = $inTransactions->sum('quantity');
        $totalOut = $outTransactions->sum('quantity');
        $inTransactionCount = $inTransactions->count();
        $outTransactionCount = $outTransactions->count();
        $purchaseTotal = $transactions->where('type', 'in')->sum(
            fn (StockTransaction $transaction) => $transaction->quantity * (float) $transaction->price
        );
        $activeSuppliers = Supplier::where('is_active', true)->count();
        $supplierPurchases = $inTransactions
            ->groupBy(fn (StockTransaction $transaction) => $transaction->rawMaterial->supplier_id ?: 'unassigned')
            ->map(function ($supplierTransactions) {
                $supplier = $supplierTransactions->first()->rawMaterial->supplier;

                return [
                    'name' => $supplier?->name ?: 'Pemasok belum ditentukan',
                    'total' => $supplierTransactions->sum(
                        fn (StockTransaction $transaction) => $transaction->quantity * (float) $transaction->price
                    ),
                    'count' => $supplierTransactions->count(),
                ];
            })
            ->sortByDesc('total')
            ->values();

        return view('monthly-report', compact(
            'month',
            'start',
            'end',
            'transactions',
            'totalIn',
            'totalOut',
            'inTransactionCount',
            'outTransactionCount',
            'purchaseTotal',
            'activeSuppliers',
            'supplierPurchases'
        ));
    }
}
