<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\RawMaterial;
use App\Models\ShelfLifeGuide;
use App\Models\StockTransaction;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RawMaterialController extends Controller
{
    public function index()
    {
        $search = request('search');
        $query = RawMaterial::active()->with('category')->latest();

        if ($search) {
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', '%'.$search.'%')
                    ->orWhere('code', 'like', '%'.$search.'%');
            });
        }

        $materials = $query->paginate(10)->withQueryString();
        $totalMaterials = RawMaterial::active()->count();
        $lowStockMaterials = RawMaterial::active()->where('minimum_stock', '>', 0)
            ->whereColumn('stock', '<=', 'minimum_stock')
            ->count();
        $overstockMaterials = RawMaterial::active()->where('minimum_stock', '>', 0)
            ->whereColumn('stock', '>', DB::raw('minimum_stock * 3'))
            ->count();
        $safeMaterials = max(0, $totalMaterials - $lowStockMaterials - $overstockMaterials);
        $recommendedMaterials = RawMaterial::active()->where('minimum_stock', '>', 0)
            ->whereColumn('stock', '<=', 'minimum_stock')
            ->orderBy('stock')
            ->take(5)
            ->get();
        $recentTransactions = StockTransaction::with('rawMaterial')
            ->latest('transaction_date')
            ->latest('id')
            ->take(5)
            ->get();
        $shelfLifeGuides = ShelfLifeGuide::whereHas('rawMaterial', fn ($query) => $query->active())
            ->get()
            ->keyBy('raw_material_id');

        return view('raw-materials.index', compact(
            'materials',
            'search',
            'totalMaterials',
            'lowStockMaterials',
            'safeMaterials',
            'overstockMaterials',
            'recommendedMaterials',
            'recentTransactions',
            'shelfLifeGuides'
        ));
    }

    public function create()
    {
        $categories = Category::all();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();

        return view('raw-materials.create', compact('categories', 'suppliers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:255|unique:raw_materials,code',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'stock' => 'required|integer|min:0',
            'minimum_stock' => 'required|integer|min:0',
            'max_stock' => 'nullable|integer|min:1',
            'unit' => 'required|string|max:50',
            'price' => 'required|numeric|min:0',
        ]);

        if (($validated['max_stock'] ?? null) !== null && $validated['stock'] > $validated['max_stock']) {
            throw ValidationException::withMessages([
                'stock' => "Stok awal tidak boleh melebihi batas maksimal {$validated['max_stock']} {$validated['unit']}.",
            ]);
        }

        if ($request->hasFile('image')) {
            $directory = public_path('images/raw-materials');
            File::ensureDirectoryExists($directory);
            $imageName = time().'_'.Str::random(8).'_'.$request->file('image')->getClientOriginalName();
            $request->file('image')->move($directory, $imageName);
            $validated['image'] = 'images/raw-materials/'.$imageName;
        }

        RawMaterial::create($validated);

        return redirect()->route('raw-materials.index')->with('success', 'Bahan baku berhasil ditambahkan');
    }

    public function show(RawMaterial $rawMaterial)
    {
        $rawMaterial->load([
            'category',
            'stockTransactions' => fn ($query) => $query
                ->with('user')
                ->latest('transaction_date')
                ->latest('id'),
        ]);

        return view('raw-materials.show', compact('rawMaterial'));
    }

    public function edit(RawMaterial $rawMaterial)
    {
        $categories = Category::all();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();

        return view('raw-materials.edit', compact('rawMaterial', 'categories', 'suppliers'));
    }

    public function update(Request $request, RawMaterial $rawMaterial)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:255|unique:raw_materials,code,'.$rawMaterial->id,
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'stock' => 'required|integer|min:0',
            'minimum_stock' => 'required|integer|min:0',
            'max_stock' => 'nullable|integer|min:1',
            'unit' => 'required|string|max:50',
            'price' => 'required|numeric|min:0',
        ]);

        $effectiveMaxStock = array_key_exists('max_stock', $validated)
            ? $validated['max_stock']
            : $rawMaterial->max_stock;

        if ($effectiveMaxStock !== null && $validated['stock'] > $effectiveMaxStock) {
            throw ValidationException::withMessages([
                'stock' => "Stok tidak boleh melebihi batas maksimal {$effectiveMaxStock} {$validated['unit']}.",
            ]);
        }

        if ($rawMaterial->max_stock !== null && $effectiveMaxStock !== null && $validated['unit'] !== $rawMaterial->unit) {
            throw ValidationException::withMessages([
                'unit' => 'Satuan bahan dengan batas stok maksimal tidak dapat diubah.',
            ]);
        }

        if ($request->hasFile('image')) {
            if ($rawMaterial->image && file_exists(public_path($rawMaterial->image))) {
                unlink(public_path($rawMaterial->image));
            }
            $directory = public_path('images/raw-materials');
            File::ensureDirectoryExists($directory);
            $imageName = time().'_'.Str::random(8).'_'.$request->file('image')->getClientOriginalName();
            $request->file('image')->move($directory, $imageName);
            $validated['image'] = 'images/raw-materials/'.$imageName;
        }

        $rawMaterial->update($validated);

        return redirect()->route('raw-materials.index')->with('success', 'Bahan baku berhasil diperbarui');
    }

    public function destroy(RawMaterial $rawMaterial)
    {
        $rawMaterial->delete();

        return redirect()->route('raw-materials.index')->with('success', 'Bahan baku berhasil dihapus');
    }
}
