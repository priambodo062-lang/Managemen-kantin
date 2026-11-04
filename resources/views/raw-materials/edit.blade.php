@extends('layouts.app')

@section('title', 'Edit Bahan Baku - Kantin Digital')

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-800">Edit Bahan Baku</h1>
    <p class="text-gray-600">Perbarui data bahan baku</p>
</div>

<div class="bg-white rounded-lg shadow p-6 max-w-4xl">
    <form action="{{ route('raw-materials.update', $rawMaterial) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="mb-4">
                <label for="category_id" class="block text-sm font-medium text-gray-700 mb-2">Kategori *</label>
                <select name="category_id" id="category_id" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ old('category_id', $rawMaterial->category_id) == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mb-4">
                <label for="supplier_id" class="block text-sm font-medium text-gray-700 mb-2">Pemasok</label>
                <select name="supplier_id" id="supplier_id"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">
                    <option value="">Belum ditentukan</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" {{ old('supplier_id', $rawMaterial->supplier_id) == $supplier->id ? 'selected' : '' }}>{{ $supplier->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mb-4">
                <label for="code" class="block text-sm font-medium text-gray-700 mb-2">Kode Bahan Baku *</label>
                <input type="text" name="code" id="code" value="{{ old('code', $rawMaterial->code) }}" required
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">
            </div>

            <div class="mb-4">
                <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Nama Bahan Baku *</label>
                <input type="text" name="name" id="name" value="{{ old('name', $rawMaterial->name) }}" required
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">
            </div>

            <div class="mb-4">
                <label for="unit" class="block text-sm font-medium text-gray-700 mb-2">Satuan *</label>
                <input type="text" name="unit" id="unit" value="{{ old('unit', $rawMaterial->unit) }}" required
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">
            </div>

            <div class="mb-4">
                <label for="stock" class="block text-sm font-medium text-gray-700 mb-2">Stok *</label>
                <input type="number" name="stock" id="stock" value="{{ old('stock', $rawMaterial->stock) }}" required min="0"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">
            </div>

            <div class="mb-4">
                <label for="minimum_stock" class="block text-sm font-medium text-gray-700 mb-2">Stok Minimum *</label>
                <input type="number" name="minimum_stock" id="minimum_stock" value="{{ old('minimum_stock', $rawMaterial->minimum_stock) }}" required min="0"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">
            </div>

            <div class="mb-4">
                <label for="max_stock" class="block text-sm font-medium text-gray-700 mb-2">Batas Stok Maksimal</label>
                <input type="number" name="max_stock" id="max_stock" value="{{ old('max_stock', $rawMaterial->max_stock) }}" min="1"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">
                <p class="text-xs text-gray-500 mt-1">Kosongkan jika tidak ada batas. Satuannya sama dengan satuan bahan.</p>
            </div>

            <div class="mb-4 md:col-span-2">
                <label for="price" class="block text-sm font-medium text-gray-700 mb-2">Harga Satuan *</label>
                <input type="number" name="price" id="price" value="{{ old('price', $rawMaterial->price) }}" required min="0" step="0.01"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">
            </div>
        </div>

        <div class="mb-4">
            <label for="image" class="block text-sm font-medium text-gray-700 mb-2">Foto Bahan Baku</label>
            @if($rawMaterial->image)
                <div class="mb-2">
                    <img src="{{ asset($rawMaterial->image) }}" alt="{{ $rawMaterial->name }}" class="w-32 h-32 object-cover rounded">
                </div>
            @endif
            <input type="file" name="image" id="image" accept="image/*"
                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">
            <p class="text-xs text-gray-500 mt-1">Format: JPG, PNG, JPEG, GIF (Max 2MB) - Kosongkan jika tidak ingin mengubah foto</p>
        </div>

        <div class="mb-4">
            <label for="description" class="block text-sm font-medium text-gray-700 mb-2">Deskripsi</label>
            <textarea name="description" id="description" rows="3"
                      class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">{{ old('description', $rawMaterial->description) }}</textarea>
        </div>

        <div class="flex items-center justify-between">
            <a href="{{ route('raw-materials.index') }}" class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded">Kembali</a>
            <button type="submit" class="bg-green-500 hover:bg-green-600 text-white font-bold py-2 px-4 rounded">Update</button>
        </div>
    </form>
</div>
@endsection