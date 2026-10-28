<?php

namespace App\Http\Controllers;

use App\Models\RawMaterial;
use App\Models\ShelfLifeGuide;
use App\Models\ShoppingPlan;
use App\Models\StockTransaction;
use App\Models\StorageBatch;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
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

    public function storeSupplier(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'contact_name' => 'nullable|string|max:255',
            'phone' => 'required|string|max:30',
            'delivery_schedule' => 'nullable|string|max:255',
        ]);

        Supplier::create($validated);

        return redirect()->route('suppliers.index')->with('success', 'Pemasok berhasil ditambahkan.');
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
        $materials = RawMaterial::active()->orderBy('name')->get();
        $plannedQuantities = ShoppingPlan::query()
            ->where('status', 'planned')
            ->selectRaw('raw_material_id, SUM(quantity) as quantity')
            ->groupBy('raw_material_id')
            ->pluck('quantity', 'raw_material_id');
        $materials->each(function (RawMaterial $material) use ($plannedQuantities) {
            $material->planned_quantity = (int) ($plannedQuantities[$material->id] ?? 0);
            $material->remaining_plan_capacity = $material->max_stock === null
                ? null
                : max(0, $material->max_stock - $material->stock - $material->planned_quantity);
        });

        return view('shopping-list.index', compact('plans', 'materials', 'today', 'deadline'));
    }

    public function storeShoppingPlan(Request $request)
    {
        $validated = $request->validate([
            'raw_material_id' => 'required|exists:raw_materials,id',
            'planned_date' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:'.today()->addMonthsNoOverflow(3)->toDateString()],
            'quantity' => 'required|integer|min:1',
            'notes' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($validated) {
            $material = RawMaterial::active()->lockForUpdate()->findOrFail($validated['raw_material_id']);
            $plannedQuantity = ShoppingPlan::query()
                ->where('raw_material_id', $material->id)
                ->where('status', 'planned')
                ->sum('quantity');

            if ($material->max_stock !== null
                && $material->stock + $plannedQuantity + $validated['quantity'] > $material->max_stock) {
                $remaining = max(0, $material->max_stock - $material->stock - $plannedQuantity);
                throw ValidationException::withMessages([
                    'quantity' => "Jumlah rencana melebihi kapasitas stok. Maksimal yang bisa direncanakan: {$remaining} {$material->unit}.",
                ]);
            }

            ShoppingPlan::create($validated);
        });

        return redirect()->route('shopping-list.index')->with('success', 'Bahan berhasil ditambahkan ke rencana belanja.');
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
                'user_id' => Auth::id() ?? 1,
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
