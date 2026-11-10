@extends('layouts.app')

@section('title', 'Edit Pemasok - Kantin Digital')

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-800">Edit Pemasok</h1>
    <p class="text-gray-600">Perbarui data mitra {{ $supplier->name }}.</p>
</div>

<div class="bg-white rounded-lg shadow p-6 max-w-2xl">
    <form action="{{ route('suppliers.update', $supplier) }}" method="POST">
        @csrf @method('PUT')
        <div class="mb-4">
            <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Nama Pemasok *</label>
            <input type="text" name="name" id="name" value="{{ old('name', $supplier->name) }}" required
                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">
        </div>

        <div class="mb-4">
            <label for="category" class="block text-sm font-medium text-gray-700 mb-2">Kategori *</label>
            <input type="text" name="category" id="category" value="{{ old('category', $supplier->category) }}" required
                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">
        </div>

        <div class="mb-4">
            <label for="contact_name" class="block text-sm font-medium text-gray-700 mb-2">Nama Kontak</label>
            <input type="text" name="contact_name" id="contact_name" value="{{ old('contact_name', $supplier->contact_name) }}"
                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">
        </div>

        <div class="mb-4">
            <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">Nomor Telepon *</label>
            <input type="tel" name="phone" id="phone" value="{{ old('phone', $supplier->phone) }}" required
                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">
        </div>

        <div class="mb-4">
            <label for="delivery_schedule" class="block text-sm font-medium text-gray-700 mb-2">Jadwal Pengiriman</label>
            <input type="text" name="delivery_schedule" id="delivery_schedule" value="{{ old('delivery_schedule', $supplier->delivery_schedule) }}"
                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-2">Status Aktif</label>
            <div class="flex items-center gap-3">
                <input type="checkbox" name="is_active" value="1" {{ $supplier->is_active || old('is_active') ? 'checked' : '' }}
                       class="rounded border-gray-300 text-green-600 focus:ring-green-500">
                <span class="text-sm text-gray-700">Pemasok siap menerima pesanan</span>
            </div>
        </div>

        <div class="flex items-center justify-between">
            <a href="{{ route('suppliers.index') }}" class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded">Kembali</a>
            <button type="submit" class="bg-green-500 hover:bg-green-600 text-white font-bold py-2 px-4 rounded">Simpan</button>
        </div>
    </form>
</div>
@endsection
