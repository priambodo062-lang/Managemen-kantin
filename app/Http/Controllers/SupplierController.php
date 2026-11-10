<?php

namespace App\Http\Controllers;

use App\Models\RawMaterial;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SupplierController extends Controller
{
    public function index()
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

    public function create()
    {
        return view('suppliers.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:suppliers,name',
            'category' => 'required|string|max:100',
            'contact_name' => 'nullable|string|max:255',
            'phone' => 'required|string|max:30',
            'delivery_schedule' => 'nullable|string|max:255',
            'is_active' => 'sometimes|boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        Supplier::create($validated);

        return redirect()->route('suppliers.index')->with('success', 'Pemasok berhasil ditambahkan');
    }

    public function show(Supplier $supplier)
    {
        $supplier->load(['rawMaterials' => fn ($query) => $query->active()]);

        return view('suppliers.show', compact('supplier'));
    }

    public function edit(Supplier $supplier)
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:suppliers,name,'.$supplier->id,
            'category' => 'required|string|max:100',
            'contact_name' => 'nullable|string|max:255',
            'phone' => 'required|string|max:30',
            'delivery_schedule' => 'nullable|string|max:255',
            'is_active' => 'sometimes|boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        $supplier->update($validated);

        return redirect()->route('suppliers.index')->with('success', 'Pemasok berhasil diperbarui');
    }

    public function destroy(Supplier $supplier)
    {
        if ($supplier->rawMaterials()->exists()) {
            return redirect()->route('suppliers.index')
                ->withErrors(['name' => 'Pemasok tidak dapat dihapus karena masih digunakan oleh bahan baku. Hapus atau pitapkan ulang bahan baku terlebih dahulu.']);
        }

        $supplier->delete();

        return redirect()->route('suppliers.index')->with('success', 'Pemasok berhasil dihapus');
    }
}
