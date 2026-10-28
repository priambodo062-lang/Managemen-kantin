@extends('layouts.app')

@section('title', 'Daftar belanja — KantinKu')
@section('breadcrumb', 'Daftar belanja')

@section('content')
@php
    $pendingPlans = $plans->where('status', 'planned');
    $estimatedTotal = $pendingPlans->sum(fn ($plan) => $plan->quantity * (float) $plan->rawMaterial->price);
    $supplierCount = $pendingPlans->pluck('rawMaterial.supplier_id')->filter()->unique()->count();
@endphp
<div class="page-heading">
    <div><h1>Daftar belanja</h1><p>Jadwalkan kebutuhan bahan baku sampai {{ $deadline->locale('id')->translatedFormat('d F Y') }}.</p></div>
    <a href="#form-belanja" class="button button-primary"><i class="fa-solid fa-plus"></i> Tambah rencana</a>
</div>

<section class="stat-grid">
    <article class="stat-card"><div class="stat-label">Rencana belum diterima <span class="stat-icon icon-amber"><i class="fa-solid fa-basket-shopping"></i></span></div><div class="stat-value">{{ $pendingPlans->count() }} <small>rencana</small></div><p>Belanja terjadwal 3 bulan ke depan</p></article>
    <article class="stat-card"><div class="stat-label">Estimasi belanja <span class="stat-icon icon-green"><i class="fa-solid fa-wallet"></i></span></div><div class="stat-value stat-currency">Rp{{ number_format($estimatedTotal, 0, ',', '.') }}</div><p>Berdasarkan harga bahan saat ini</p></article>
    <article class="stat-card"><div class="stat-label">Pemasok tujuan <span class="stat-icon icon-neutral"><i class="fa-solid fa-truck-fast"></i></span></div><div class="stat-value">{{ $supplierCount }} <small>pemasok</small></div><p>Dari rencana yang belum diterima</p></article>
    <article class="stat-card"><div class="stat-label">Rentang rencana <span class="stat-icon icon-blue"><i class="fa-regular fa-calendar"></i></span></div><div class="stat-value">3 <small>bulan</small></div><p>{{ $today->format('d/m/Y') }} – {{ $deadline->format('d/m/Y') }}</p></article>
</section>

<div class="alert-strip"><i class="fa-solid fa-circle-info"></i><span>Rencana belanja dibuat berdasarkan kebutuhan stok yang dicatat, bukan perkiraan menu.</span><a href="{{ route('dashboard') }}">Lihat stok <i class="fa-solid fa-arrow-right"></i></a></div>

<section class="panel shopping-panel">
    <div class="panel-heading"><div><h2>Rencana kebutuhan bahan <span class="count-pill">{{ $plans->count() }} rencana</span></h2><p>Jadwal belanja dan penerimaan bahan baku.</p></div></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Tanggal belanja</th><th>Bahan baku</th><th>Stok saat ini</th><th>Jumlah beli</th><th>Pemasok</th><th>Estimasi</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse($plans as $plan)
                    <tr>
                        <td><strong>{{ $plan->planned_date->locale('id')->translatedFormat('d M Y') }}</strong></td>
                        <td><div class="material-name"><span><strong>{{ $plan->rawMaterial->name }}</strong><small>{{ $plan->notes ?: $plan->rawMaterial->code }}</small></span></div></td>
                        <td>{{ $plan->rawMaterial->stock }} {{ $plan->rawMaterial->unit }}</td>
                        <td><strong>{{ $plan->quantity }} {{ $plan->rawMaterial->unit }}</strong></td>
                        <td>{{ $plan->rawMaterial->supplier?->name ?: 'Belum ditentukan' }}</td>
                        <td>Rp{{ number_format($plan->quantity * (float) $plan->rawMaterial->price, 0, ',', '.') }}</td>
                        <td><span class="status-badge {{ $plan->status === 'received' ? 'status-safe' : 'status-low' }}"><i class="fa-solid fa-circle"></i>{{ $plan->status === 'received' ? 'Diterima' : 'Direncanakan' }}</span></td>
                        <td>
                            @if($plan->status !== 'received')
                                <form action="{{ route('shopping-list.receive', $plan) }}" method="POST" class="receive-plan-form">
                                    @csrf @method('PATCH')
                                    <select name="storage_location" aria-label="Lokasi penyimpanan {{ $plan->rawMaterial->name }}" required>
                                        <option value="">Lokasi</option><option value="room">Ruang</option><option value="chiller">Chiller</option><option value="freezer">Freezer</option>
                                    </select>
                                    <button class="table-action" type="submit" aria-label="Tandai {{ $plan->rawMaterial->name }} sudah diterima"><i class="fa-solid fa-check"></i></button>
                                </form>
                            @else
                                <span class="quiet-empty">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty-state">Belum ada rencana belanja. Tambahkan bahan dan tanggal belanja di formulir bawah.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="table-footer"><span>Estimasi belanja belum diterima</span><strong class="text-green">Rp{{ number_format($estimatedTotal, 0, ',', '.') }}</strong></div>
</section>

<section class="panel supplier-form-panel" id="form-belanja">
    <div class="panel-heading"><div><h2>Jadwalkan belanja bahan</h2><p>Pilih jadwal dari hari ini sampai tiga bulan ke depan.</p></div></div>
    @if($materials->isEmpty())
        <p class="empty-state">Tambahkan bahan baku terlebih dahulu agar dapat membuat rencana belanja.</p>
    @else
        <form action="{{ route('shopping-list.store') }}" method="POST" class="shopping-form">
            @csrf
            <div class="form-field"><label for="plan-material">Bahan baku</label><select name="raw_material_id" id="plan-material" required><option value="">Pilih bahan</option>@foreach($materials as $material)<option value="{{ $material->id }}" @selected(old('raw_material_id') == $material->id)>{{ $material->name }} — stok {{ $material->stock }} {{ $material->unit }}@if($material->max_stock !== null) — sisa kapasitas rencana {{ $material->remaining_plan_capacity }} {{ $material->unit }}@endif</option>@endforeach</select></div>
            <div class="form-field"><label for="plan-date">Tanggal belanja</label><input type="date" name="planned_date" id="plan-date" min="{{ $today->toDateString() }}" max="{{ $deadline->toDateString() }}" value="{{ old('planned_date') }}" required></div>
            <div class="form-field"><label for="plan-quantity">Jumlah yang dibeli</label><input type="number" name="quantity" id="plan-quantity" min="1" value="{{ old('quantity') }}" required placeholder="Contoh: 5"></div>
            <div class="form-field"><label for="plan-notes">Catatan</label><input type="text" name="notes" id="plan-notes" maxlength="500" value="{{ old('notes') }}" placeholder="Opsional"></div>
            <div class="form-field form-submit"><span class="field-note">Jadwal dibatasi maksimal 3 bulan ke depan. Rencana untuk bahan berbatas stok tidak dapat melebihi kapasitas yang tersisa.</span><button class="button button-primary" type="submit"><i class="fa-solid fa-calendar-plus"></i> Simpan rencana</button></div>
        </form>
    @endif
</section>
@endsection
