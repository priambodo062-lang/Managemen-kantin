@extends('layouts.app')

@section('title', 'Detail Transaksi Stok - Kantin Digital')

@section('content')
<div class="mb-6 flex justify-between items-center">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Detail Transaksi Stok</h1>
        <p class="text-gray-600">Transaksi #{{ $stockTransaction->id }}</p>
    </div>
    <a href="{{ route('stock-transactions.index') }}" class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded">Kembali</a>
</div>

<div class="bg-white rounded-lg shadow p-6 max-w-2xl">
    <dl class="divide-y divide-gray-200">
        <div class="py-3 flex justify-between gap-4">
            <dt class="text-sm text-gray-600">Tanggal transaksi</dt>
            <dd class="text-sm font-medium text-gray-900">{{ $stockTransaction->transaction_date->locale('id')->translatedFormat('d F Y') }}</dd>
        </div>
        <div class="py-3 flex justify-between gap-4">
            <dt class="text-sm text-gray-600">Bahan baku</dt>
            <dd class="text-sm font-medium text-gray-900">{{ $stockTransaction->rawMaterial->name }}</dd>
        </div>
        <div class="py-3 flex justify-between gap-4">
            <dt class="text-sm text-gray-600">Tipe transaksi</dt>
            <dd class="text-sm font-medium text-gray-900">{{ $stockTransaction->type === 'in' ? 'Masuk' : ($stockTransaction->type === 'out' ? 'Keluar' : 'Penyesuaian') }}</dd>
        </div>
        <div class="py-3 flex justify-between gap-4">
            <dt class="text-sm text-gray-600">Jumlah</dt>
            <dd class="text-sm font-medium text-gray-900">{{ number_format($stockTransaction->quantity) }} {{ $stockTransaction->rawMaterial->unit }}</dd>
        </div>
        <div class="py-3 flex justify-between gap-4">
            <dt class="text-sm text-gray-600">Stok sebelum</dt>
            <dd class="text-sm font-medium text-gray-900">{{ number_format($stockTransaction->previous_stock) }} {{ $stockTransaction->rawMaterial->unit }}</dd>
        </div>
        <div class="py-3 flex justify-between gap-4">
            <dt class="text-sm text-gray-600">Stok sesudah</dt>
            <dd class="text-sm font-medium text-gray-900">{{ number_format($stockTransaction->current_stock) }} {{ $stockTransaction->rawMaterial->unit }}</dd>
        </div>
        <div class="py-3 flex justify-between gap-4">
            <dt class="text-sm text-gray-600">Harga satuan</dt>
            <dd class="text-sm font-medium text-gray-900">Rp {{ number_format($stockTransaction->price, 0, ',', '.') }}</dd>
        </div>
        <div class="py-3 flex justify-between gap-4">
            <dt class="text-sm text-gray-600">Dicatat oleh</dt>
            <dd class="text-sm font-medium text-gray-900">{{ $stockTransaction->user?->name ?: 'Pengelola' }}</dd>
        </div>
        <div class="py-3 flex justify-between gap-4">
            <dt class="text-sm text-gray-600">Keterangan</dt>
            <dd class="text-sm font-medium text-gray-900">{{ $stockTransaction->notes ?: '-' }}</dd>
        </div>
    </dl>
</div>
@endsection
