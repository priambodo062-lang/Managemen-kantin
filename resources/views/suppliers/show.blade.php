@extends('layouts.app')

@section('title', 'Detail Pemasok - Kantin Digital')

@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-800">Detail Pemasok</h1>
    <p class="text-gray-600">Informasi mitra {{ $supplier->name }}.</p>
</div>

<div class="bg-white rounded-lg shadow p-6 max-w-2xl">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
            <p class="text-sm text-gray-500 uppercase font-bold">Nama</p>
            <p class="text-lg font-bold text-gray-800">{{ $supplier->name }}</p>
        </div>
        <div>
            <p class="text-sm text-gray-500 uppercase font-bold">Kategori</p>
            <p class="text-gray-700">{{ $supplier->category }}</p>
        </div>
        <div>
            <p class="text-sm text-gray-500 uppercase font-bold">Kontak</p>
            <p class="text-gray-700">{{ $supplier->contact_name ?: '—' }}</p>
        </div>
        <div>
            <p class="text-sm text-gray-500 uppercase font-bold">Telepon</p>
            <p class="text-gray-700"><a href="tel:{{ $supplier->phone }}" class="text-green-600 hover:underline">{{ $supplier->phone }}</a></p>
        </div>
        <div>
            <p class="text-sm text-gray-500 uppercase font-bold">Jadwal Pengiriman</p>
            <p class="text-gray-700">{{ $supplier->delivery_schedule ?: 'Belum diatur' }}</p>
        </div>
        <div>
            <p class="text-sm text-gray-500 uppercase font-bold">Status</p>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold
                {{ $supplier->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700' }}">
                {{ $supplier->is_active ? 'Aktif' : 'Nonaktif' }}
            </span>
        </div>
        <div class="md:col-span-2">
            <p class="text-sm text-gray-500 uppercase font-bold">Bahan Terkait</p>
            @if($supplier->rawMaterials->isEmpty())
                <p class="text-gray-500">Belum ada bahan baku yang ditautkan.</p>
            @else
                <ul class="list-disc list-inside text-gray-700 space-y-1">
                    @foreach($supplier->rawMaterials as $material)
                        <li>{{ $material->name }} ({{ $material->code }})</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <div class="mt-6 flex items-center gap-3">
        <a href="{{ route('suppliers.edit', $supplier) }}" class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded">Edit</a>
        <a href="{{ route('suppliers.index') }}" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded">Kembali</a>
    </div>
</div>
@endsection
