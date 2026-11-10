<?php

namespace App\Http\Controllers;

use App\Models\RawMaterial;
use App\Models\ShelfLifeGuide;
use App\Models\StorageBatch;
use App\Services\FoodStorageStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ShelfLifeController extends Controller
{
    public function index(FoodStorageStatus $foodStorageStatus): View
    {
        $guides = ShelfLifeGuide::with([
            'rawMaterial.storageBatches' => fn ($query) => $query
                ->where('remaining_quantity', '>', 0)
                ->orderBy('stored_at'),
        ])
            ->whereHas('rawMaterial', fn ($query) => $query->active())
            ->orderBy('sort_order')
            ->get();

        $rows = $guides->map(function (ShelfLifeGuide $guide) use ($foodStorageStatus) {
            $material = $guide->rawMaterial;
            $batches = $material->storageBatches->map(function (StorageBatch $batch) use ($guide, $foodStorageStatus) {
                return [
                    'batch' => $batch,
                    'status' => $foodStorageStatus->for($guide, $batch),
                ];
            });
            $trackedStock = $material->storageBatches->sum('remaining_quantity');

            return [
                'guide' => $guide,
                'material' => $material,
                'batches' => $batches,
                'tracked_stock' => $trackedStock,
                'untracked_stock' => max(0, $material->stock - $trackedStock),
            ];
        });

        $batches = $rows->flatMap(fn ($row) => $row['batches']);
        $activeBatchCount = $batches->count();
        $attentionCount = $batches->whereIn('status.key', ['attention', 'quality_exceeded'])->count();
        $expiredCount = $batches->where('status.key', 'expired')->count();
        $untrackedStockCount = $rows->sum(fn ($row) => $row['untracked_stock'] > 0 ? 1 : 0);
        $materials = $rows->pluck('material')->values();

        return view('shelf-life.index', compact(
            'rows',
            'materials',
            'activeBatchCount',
            'attentionCount',
            'expiredCount',
            'untrackedStockCount'
        ));
    }

    public function storeBatch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'raw_material_id' => ['required', 'exists:raw_materials,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'storage_location' => ['required', 'in:room,chiller,freezer'],
            'stored_at' => ['required', 'date', 'before_or_equal:now'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated) {
            $material = RawMaterial::active()->lockForUpdate()->findOrFail($validated['raw_material_id']);
            $guide = ShelfLifeGuide::whereBelongsTo($material)->firstOrFail();
            $trackedStock = StorageBatch::whereBelongsTo($material)
                ->where('remaining_quantity', '>', 0)
                ->sum('remaining_quantity');
            $untrackedStock = max(0, $material->stock - $trackedStock);

            if ($validated['quantity'] > $untrackedStock) {
                throw ValidationException::withMessages([
                    'quantity' => "Jumlah melebihi stok yang belum dicatat umurnya ({$untrackedStock} {$material->unit}).",
                ]);
            }

            $this->ensureStorageLocationIsSupported($guide, $validated['storage_location']);

            StorageBatch::create([
                'raw_material_id' => $material->id,
                'storage_location' => $validated['storage_location'],
                'quantity' => $validated['quantity'],
                'remaining_quantity' => $validated['quantity'],
                'stored_at' => $validated['stored_at'],
                'notes' => $validated['notes'] ?? null,
            ]);
        });

        return redirect()->route('shelf-life.index')->with('success', 'Umur stok berhasil dicatat tanpa mengubah jumlah stok bahan.');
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

    public function destroyBatch(StorageBatch $batch)
    {
        $materialId = $batch->raw_material_id;
        $batch->delete();

        return redirect()->route('shelf-life.index')->with('success', 'Kelompok stok berhasil dihapus');
    }
}
