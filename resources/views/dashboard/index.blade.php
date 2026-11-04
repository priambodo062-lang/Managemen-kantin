@extends('layouts.app')

@section('title', '🏠 Dashboard - Kantin Digital')

@section('content')
<div class="mb-6">
    <h1 class="text-4xl font-bold text-orange-700">🏠 Dashboard Manajemen Stok Bahan Baku</h1>
    <p class="text-orange-600 text-lg">📊 Pantau stok bahan baku untuk menghindari kekurangan atau kelebihan stok 💪</p>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex items-center">
            <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                <i class="fas fa-tags text-2xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm font-medium text-gray-600">Kategori</p>
                <p class="text-2xl font-semibold text-gray-900">{{ $totalCategories }}</p>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex items-center">
            <div class="p-3 rounded-full bg-green-100 text-green-600">
                <i class="fas fa-boxes text-2xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm font-medium text-gray-600">Total Bahan Baku</p>
                <p class="text-2xl font-semibold text-gray-900">{{ $totalMaterials }}</p>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex items-center">
            <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
                <i class="fas fa-exclamation-triangle text-2xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm font-medium text-gray-600">Stok Menipis</p>
                <p class="text-2xl font-semibold text-gray-900">{{ $lowStockMaterials }}</p>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex items-center">
            <a href="{{ route('stock-transactions.create') }}" class="w-full text-center bg-gradient-to-r from-green-500 to-emerald-500 hover:from-green-600 hover:to-emerald-600 text-white font-bold py-3 px-4 rounded-lg shadow-lg transform hover:scale-105 transition duration-200">
                <i class="fas fa-plus mr-2"></i>✨ Catat Transaksi Stok
            </a>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-lg shadow">
        <div class="px-6 py-4 border-b border-gray-200 bg-red-50">
            <h2 class="text-xl font-semibold text-red-700">⚠️ Bahan Baku Stok Menipis</h2>
            <p class="text-sm text-red-600">🛒 Perlu segera dibeli untuk menghindari kekurangan</p>
        </div>
        <div class="p-6">
            @if($lowStockItems->count() > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead>
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stok</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Min. Stok</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($lowStockItems as $item)
                                <tr>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-gray-900">{{ $item->name }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">{{ $item->stock }} {{ $item->unit }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">{{ $item->minimum_stock }} {{ $item->unit }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                            Perlu Dibeli
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-gray-500 text-center py-4">Semua stok bahan baku aman</p>
            @endif
        </div>
    </div>

    <div class="bg-white rounded-lg shadow">
        <div class="px-6 py-4 border-b border-gray-200 bg-blue-50">
            <h2 class="text-xl font-semibold text-blue-700">📝 Transaksi Terbaru</h2>
            <p class="text-sm text-blue-600">📈 Riwayat pencatatan stok</p>
        </div>
        <div class="p-6">
            @if($recentTransactions->count() > 0)
                <div class="space-y-4">
                    @foreach($recentTransactions as $transaction)
                        <div class="flex items-center justify-between border-b pb-2">
                            <div>
                                <p class="text-sm font-medium text-gray-900">{{ $transaction->rawMaterial->name }}</p>
                                <p class="text-xs text-gray-500">{{ $transaction->transaction_date->locale('id')->translatedFormat('d F Y') }}</p>
                            </div>
                            <div class="text-right">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                    {{ $transaction->type == 'in' ? 'bg-green-100 text-green-800' : ($transaction->type == 'out' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800') }}">
                                    {{ $transaction->type == 'in' ? 'Masuk' : ($transaction->type == 'out' ? 'Keluar' : 'Penyesuaian') }}
                                </span>
                                <p class="text-sm text-gray-600">{{ $transaction->quantity }} {{ $transaction->rawMaterial->unit }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-4">
                    <a href="{{ route('stock-transactions.index') }}" class="text-green-600 hover:text-green-800 text-sm font-medium">Lihat semua transaksi →</a>
                </div>
            @else
                <p class="text-gray-500 text-center py-4">Belum ada transaksi</p>
            @endif
        </div>
    </div>
</div>
@endsection