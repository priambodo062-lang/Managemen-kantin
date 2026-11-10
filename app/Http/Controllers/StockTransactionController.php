<?php

namespace App\Http\Controllers;

use App\Models\RawMaterial;
use App\Models\ShelfLifeGuide;
use App\Models\StockTransaction;
use App\Models\StorageBatch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockTransactionController extends Controller
{
    public function index()
    {
        $transactions = StockTransaction::with(['rawMaterial', 'user'])
            ->latest('transaction_date')
            ->latest('id')
            ->paginate(15);

        return view('stock-transactions.index', compact('transactions'));
    }

    public function create()
    {
        $materials = RawMaterial::active()->get();

        return view('stock-transactions.create', compact('materials'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'raw_material_id' => 'required|exists:raw_materials,id',
            'type' => 'required|in:in,out,adjustment',
            'quantity' => 'required|integer|min:'.($request->input('type') === 'adjustment' ? 0 : 1),
            'price' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'transaction_date' => 'required|date|before_or_equal:today',
            'storage_location' => 'nullable|in:room,chiller,freezer',
            'stored_at' => 'nullable|date|before_or_equal:now',
        ]);

        DB::transaction(function () use ($validated) {
            $material = RawMaterial::active()->lockForUpdate()->findOrFail($validated['raw_material_id']);
            $guide = ShelfLifeGuide::whereBelongsTo($material)->first();
            $previousStock = $material->stock;

            if ($validated['type'] === 'in') {
                $newStock = $previousStock + $validated['quantity'];
            } elseif ($validated['type'] === 'out') {
                $newStock = $previousStock - $validated['quantity'];
                if ($newStock < 0) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Stok tidak mencukupi untuk jumlah yang akan dikeluarkan.',
                    ]);
                }
            } else {
                $newStock = $validated['quantity'];
            }

            if ($material->max_stock !== null
                && $newStock > $material->max_stock
                && $newStock > $previousStock) {
                throw ValidationException::withMessages([
                    'quantity' => "Stok tidak boleh melebihi batas maksimal {$material->max_stock} {$material->unit}.",
                ]);
            }

            $batchQuantity = match ($validated['type']) {
                'in' => $validated['quantity'],
                'adjustment' => max(0, $newStock - $previousStock),
                default => 0,
            };

            if ($guide && $batchQuantity > 0) {
                if (empty($validated['storage_location']) || empty($validated['stored_at'])) {
                    throw ValidationException::withMessages([
                        'storage_location' => 'Pilih lokasi dan waktu penyimpanan untuk mencatat ketahanan bahan.',
                    ]);
                }

                $this->ensureStorageLocationIsSupported($guide, $validated['storage_location']);
                StorageBatch::create([
                    'raw_material_id' => $material->id,
                    'storage_location' => $validated['storage_location'],
                    'quantity' => $batchQuantity,
                    'remaining_quantity' => $batchQuantity,
                    'stored_at' => $validated['stored_at'],
                    'notes' => $validated['notes'] ?? null,
                ]);
            }

            $quantityRemoved = match ($validated['type']) {
                'out' => $validated['quantity'],
                'adjustment' => max(0, $previousStock - $newStock),
                default => 0,
            };

            if ($quantityRemoved > 0) {
                $this->consumeTrackedBatches($material, $quantityRemoved);
            }

            StockTransaction::create([
                'raw_material_id' => $material->id,
                'user_id' => User::resolveOperatorId(),
                'type' => $validated['type'],
                'quantity' => $validated['quantity'],
                'previous_stock' => $previousStock,
                'current_stock' => $newStock,
                'price' => $validated['price'] ?? $material->price,
                'notes' => $validated['notes'] ?? null,
                'transaction_date' => $validated['transaction_date'],
            ]);

            $material->update([
                'stock' => $newStock,
                'last_purchase_date' => $validated['type'] === 'in' ? $validated['transaction_date'] : $material->last_purchase_date,
                'price' => $validated['price'] ?? $material->price,
            ]);
        });

        return redirect()->route('stock-transactions.index')->with('success', 'Transaksi stok berhasil dicatat');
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

    private function consumeTrackedBatches(RawMaterial $material, int $quantity): void
    {
        $batches = StorageBatch::query()
            ->whereBelongsTo($material)
            ->where('remaining_quantity', '>', 0)
            ->orderBy('stored_at')
            ->lockForUpdate()
            ->get();

        foreach ($batches as $batch) {
            if ($quantity === 0) {
                break;
            }

            $used = min($quantity, $batch->remaining_quantity);
            $batch->decrement('remaining_quantity', $used);
            $quantity -= $used;
        }
    }

    public function show(StockTransaction $stockTransaction)
    {
        $stockTransaction->load(['rawMaterial', 'user']);

        return view('stock-transactions.show', compact('stockTransaction'));
    }

    public function edit(StockTransaction $stockTransaction)
    {
        return redirect()->route('stock-transactions.show', $stockTransaction)
            ->with('success', 'Transaksi tidak dapat diubah untuk menjaga integritas stok');
    }

    public function update(Request $request, StockTransaction $stockTransaction)
    {
        return redirect()->route('stock-transactions.index')->with('success', 'Transaksi tidak dapat diubah untuk menjaga integritas stok');
    }

    public function destroy(StockTransaction $stockTransaction)
    {
        return redirect()->route('stock-transactions.index')->with('success', 'Transaksi tidak dapat dihapus untuk menjaga integritas stok');
    }

    public function destroyTransaction(StockTransaction $transaction)
    {
        $transaction->delete();

        return redirect()->route('monthly-report')->with('success', 'Transaksi stok berhasil dihapus');
    }
}
