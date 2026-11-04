<?php

namespace App\Http\Controllers;

use App\Models\RawMaterial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingsController extends Controller
{
    public function index()
    {
        $materials = RawMaterial::active()
            ->with('category')
            ->orderBy('name')
            ->get();

        return view('settings.index', compact('materials'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'max_stock' => ['nullable', 'array'],
            'max_stock.*' => ['nullable', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($validated) {
            foreach ($validated['max_stock'] ?? [] as $materialId => $maxStock) {
                $material = RawMaterial::active()->lockForUpdate()->find($materialId);

                if ($material === null) {
                    continue;
                }

                $material->update([
                    'max_stock' => $maxStock === null ? null : (int) $maxStock,
                ]);
            }
        });

        return redirect()->route('settings.index')
            ->with('success', 'Batas maksimal bahan berhasil diperbarui.');
    }
}
