@extends('layouts.app')

@section('title', 'Detail Bahan Baku - Kantin Digital')

@section('content')
<div class="mb-6">
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-3xl font-bold text-gray-800">{{ $rawMaterial->name }}</h1>
            <p class="text-gray-600">Kode: {{ $rawMaterial->code }}</p>
        </div>
        <div>
            <a href="{{ route('raw-materials.edit', $rawMaterial) }}" class="bg-blue-500 hover:bg-blue-600 text-white font-bold py-2 px-4 rounded mr-2">Edit</a>
            <a href="{{ route('raw-materials.index') }}" class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded">Kembali</a>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Informasi Bahan Baku</h2>
        @if($rawMaterial->image)
            <div class="mb-4">
                <img src="{{ asset($rawMaterial->image) }}" alt="{{ $rawMaterial->name }}" class="w-full h-64 object-cover rounded-lg shadow-lg">
            </div>
        @else
            <div class="mb-4 w-full h-64 bg-gradient-to-br from-orange-100 to-yellow-100 rounded-lg flex items-center justify-center shadow-lg">
                <span class="text-6xl">🥘</span>
            </div>
        @endif
        <div class="space-y-3">
            <div>
                <p class="text-sm text-gray-600">Kategori</p>
                <p class="text-sm font-medium text-gray-900">{{ $rawMaterial->category->name }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-600">Stok Saat Ini</p>
                <p class="text-lg font-bold {{ $rawMaterial->is_low_stock ? 'text-red-600' : 'text-green-600' }}">{{ $rawMaterial->stock }} {{ $rawMaterial->unit }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-600">Stok Minimum</p>
                <p class="text-sm font-medium text-gray-900">{{ $rawMaterial->minimum_stock }} {{ $rawMaterial->unit }}</p>
            </div>
            @if($rawMaterial->max_stock !== null)
                <div>
                    <p class="text-sm text-gray-600">Batas Stok Maksimal</p>
                    <p class="text-sm font-medium text-gray-900">{{ $rawMaterial->max_stock }} {{ $rawMaterial->unit }}</p>
                </div>
            @endif
            <div>
                <p class="text-sm text-gray-600">Harga Satuan</p>
                <p class="text-sm font-medium text-gray-900">Rp {{ number_format($rawMaterial->price, 0, ',', '.') }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-600">Status</p>
                @if($rawMaterial->is_low_stock)
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Stok Menipis - Perlu Dibeli</span>
                @else
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Stok Aman</span>
                @endif
            </div>
            @if($rawMaterial->description)
                <div>
                    <p class="text-sm text-gray-600">Deskripsi</p>
                    <p class="text-sm text-gray-900">{{ $rawMaterial->description }}</p>
                </div>
            @endif
        </div>
    </div>

    <div class="lg:col-span-2 bg-white rounded-lg shadow">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-800">Riwayat Transaksi</h2>
        </div>
        <div class="p-6">
            @if($rawMaterial->stockTransactions->count() > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead>
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tipe</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jumlah</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Stok Sebelumnya</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Stok Setelah</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Oleh</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach($rawMaterial->stockTransactions as $transaction)
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-900">{{ $transaction->transaction_date->locale('id')->translatedFormat('d F Y') }}</td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                            {{ $transaction->type == 'in' ? 'bg-green-100 text-green-800' : ($transaction->type == 'out' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800') }}">
                                            {{ $transaction->type == 'in' ? 'Masuk' : ($transaction->type == 'out' ? 'Keluar' : 'Penyesuaian') }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-900">{{ $transaction->quantity }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-500">{{ $transaction->previous_stock }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-500">{{ $transaction->current_stock }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-500">{{ $transaction->user->name ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-gray-500 text-center py-4">Belum ada transaksi</p>
            @endif
        </div>
    </div>
</div>
@endsection