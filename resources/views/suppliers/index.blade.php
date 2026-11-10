@extends('layouts.app')

@section('title', 'Pemasok — KantinKu')
@section('breadcrumb', 'Pemasok')

@section('content')
<div class="page-heading">
    <div><h1>Pemasok</h1><p>Daftar mitra bahan baku dan jadwal pengirimannya.</p></div>
    <div class="heading-actions">
        <a href="{{ route('suppliers.create') }}" class="button button-primary"><i class="fa-solid fa-plus"></i> Tambah pemasok</a>
    </div>
</div>

<section class="stat-grid supplier-stats">
    <article class="stat-card"><div class="stat-label">Total pemasok <span class="stat-icon icon-neutral"><i class="fa-solid fa-truck"></i></span></div><div class="stat-value">{{ $totalSuppliers }} <small>pemasok</small></div><p>Mitra bahan baku kantin</p></article>
    <article class="stat-card"><div class="stat-label">Pemasok aktif <span class="stat-icon icon-green"><i class="fa-solid fa-circle-check"></i></span></div><div class="stat-value">{{ $activeSuppliers }} <small>pemasok</small></div><p>Siap menerima pesanan</p></article>
    <article class="stat-card"><div class="stat-label">Bahan tercakup <span class="stat-icon icon-blue"><i class="fa-solid fa-box-open"></i></span></div><div class="stat-value">{{ $coveredMaterials }} <small>jenis bahan</small></div><p>Memiliki pemasok terdaftar</p></article>
    <article class="stat-card"><div class="stat-label">Belum ada pemasok <span class="stat-icon icon-amber"><i class="fa-solid fa-circle-exclamation"></i></span></div><div class="stat-value text-amber">{{ $uncoveredMaterials }} <small>bahan</small></div><p>Perlu ditautkan ke mitra</p></article>
</section>

<section class="panel supplier-panel">
    <div class="panel-heading"><div><h2>Mitra pemasok <span class="count-pill">{{ $suppliers->total() }} pemasok</span></h2><p>Kontak dan jadwal pengiriman bahan baku.</p></div><span class="updated-label">Daftar pemasok kantin</span></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Pemasok</th><th>Kategori</th><th>Kontak</th><th>Pengiriman</th><th>Bahan terkait</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse($suppliers as $supplier)
                    <tr>
                        <td><div class="material-name"><span class="supplier-avatar">{{ strtoupper(substr($supplier->name, 0, 1)) }}</span><span><strong>{{ $supplier->name }}</strong><small>{{ $supplier->contact_name ?: 'Mitra pemasok' }}</small></span></div></td>
                        <td>{{ $supplier->category }}</td>
                        <td><a class="phone-link" href="tel:{{ $supplier->phone }}">{{ $supplier->phone }}</a></td>
                        <td>{{ $supplier->delivery_schedule ?: 'Jadwal belum diatur' }}</td>
                        <td>{{ $supplier->raw_materials_count }} bahan</td>
                        <td><span class="status-badge {{ $supplier->is_active ? 'status-safe' : 'status-neutral' }}"><i class="fa-solid fa-circle"></i>{{ $supplier->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td>
                            <a href="{{ route('suppliers.edit', $supplier) }}" class="table-action mr-2" aria-label="Edit {{ $supplier->name }}"><i class="fa-solid fa-pen"></i></a>
                            <form action="{{ route('suppliers.destroy', $supplier) }}" method="POST" style="display:inline" onsubmit="return confirm('Yakin ingin menghapus pemasok {{ $supplier->name }}?')">
                                @csrf @method('DELETE')
                                <button class="table-action" type="submit" aria-label="Hapus {{ $supplier->name }}" style="color:#bf4039"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-state">Belum ada pemasok tercatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="table-footer"><span>Menampilkan {{ $suppliers->count() }} dari {{ $suppliers->total() }} pemasok</span>{{ $suppliers->links() }}</div>
</section>
@endsection
