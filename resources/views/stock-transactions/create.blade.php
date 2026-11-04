@extends('layouts.app')

@section('title', 'Catat Transaksi Stok - Kantin Digital')

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-800">Catat Transaksi Stok</h1>
    <p class="text-gray-600">Mencatat stok masuk, keluar, atau penyesuaian</p>
</div>

<div class="bg-white rounded-lg shadow p-6 max-w-2xl">
    <form action="{{ route('stock-transactions.store') }}" method="POST">
        @csrf
        <div class="mb-4">
            <label for="raw_material_id" class="block text-sm font-medium text-gray-700 mb-2">Bahan Baku *</label>
            <select name="raw_material_id" id="raw_material_id" required
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">
                <option value="">Pilih Bahan Baku</option>
                @foreach($materials as $material)
                    <option value="{{ $material->id }}" {{ old('raw_material_id') == $material->id ? 'selected' : '' }}>
                        {{ $material->name }} (Stok: {{ $material->stock }} {{ $material->unit }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="mb-4">
            <label for="type" class="block text-sm font-medium text-gray-700 mb-2">Tipe Transaksi *</label>
            <select name="type" id="type" required
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">
                <option value="">Pilih Tipe</option>
                <option value="in" {{ old('type') == 'in' ? 'selected' : '' }}>Stok Masuk (Pembelian)</option>
                <option value="out" {{ old('type') == 'out' ? 'selected' : '' }}>Stok Keluar (Pemakaian)</option>
                <option value="adjustment" {{ old('type') == 'adjustment' ? 'selected' : '' }}>Penyesuaian Stok</option>
            </select>
        </div>

        <div class="mb-4">
            <label for="quantity" class="block text-sm font-medium text-gray-700 mb-2">Jumlah *</label>
            <input type="number" name="quantity" id="quantity" value="{{ old('quantity') }}" required min="0"
                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">
            <p class="text-xs text-gray-500 mt-1">Untuk penyesuaian, isi jumlah stok yang diinginkan</p>
        </div>

        <div class="mb-4">
            <label for="price" class="block text-sm font-medium text-gray-700 mb-2">Harga Satuan (opsional)</label>
            <input type="number" name="price" id="price" value="{{ old('price') }}" min="0" step="0.01"
                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">
        </div>

        <div class="mb-4">
            <label for="transaction_date" class="block text-sm font-medium text-gray-700 mb-2">Tanggal Transaksi *</label>
            <input type="date" name="transaction_date" id="transaction_date" value="{{ old('transaction_date', today()->toDateString()) }}" required
                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
            <div>
                <label for="storage_location" class="block text-sm font-medium text-gray-700 mb-2">Lokasi penyimpanan (wajib untuk bahan katalog saat stok masuk)</label>
                <select name="storage_location" id="storage_location"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">
                    <option value="">Pilih lokasi</option>
                    <option value="room" {{ old('storage_location') === 'room' ? 'selected' : '' }}>Suhu ruang</option>
                    <option value="chiller" {{ old('storage_location') === 'chiller' ? 'selected' : '' }}>Kulkas / chiller</option>
                    <option value="freezer" {{ old('storage_location') === 'freezer' ? 'selected' : '' }}>Freezer / cooler box</option>
                </select>
            </div>
            <div>
                <label for="stored_at" class="block text-sm font-medium text-gray-700 mb-2">Mulai disimpan (untuk stok masuk)</label>
                <input type="datetime-local" name="stored_at" id="stored_at" value="{{ old('stored_at', now()->format('Y-m-d\TH:i')) }}"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">
            </div>
        </div>
        <p class="text-xs text-gray-500 mb-4">Untuk bahan di katalog ketahanan, lokasi dan waktu wajib diisi saat stok masuk atau penyesuaian menambah stok.</p>

        <div class="mb-4">
            <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">Keterangan</label>
            <textarea name="notes" id="notes" rows="3"
                      class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">{{ old('notes') }}</textarea>
        </div>

        <div class="flex items-center justify-between">
            <a href="{{ route('stock-transactions.index') }}" class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded">Kembali</a>
            <button type="submit" class="bg-green-500 hover:bg-green-600 text-white font-bold py-2 px-4 rounded">Simpan Transaksi</button>
        </div>
    </form>
</div>
@endsection