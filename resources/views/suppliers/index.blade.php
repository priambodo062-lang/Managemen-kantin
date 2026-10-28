@extends('layouts.app')

@section('title', 'Pemasok — KantinKu')
@section('breadcrumb', 'Pemasok')

@section('content')
<div class="page-heading">
    <div><h1>Pemasok</h1><p>Kelola mitra bahan baku dan rencanakan pengiriman tepat waktu.</p></div>
    <a href="#form-pemasok" class="button button-primary"><i class="fa-solid fa-plus"></i> Tambah pemasok</a>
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
            <thead><tr><th>Pemasok</th><th>Kategori</th><th>Kontak</th><th>Pengiriman</th><th>Bahan terkait</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($suppliers as $supplier)
                    <tr>
                        <td><div class="material-name"><span class="supplier-avatar">{{ strtoupper(substr($supplier->name, 0, 1)) }}</span><span><strong>{{ $supplier->name }}</strong><small>{{ $supplier->contact_name ?: 'Mitra pemasok' }}</small></span></div></td>
                        <td>{{ $supplier->category }}</td>
                        <td><a class="phone-link" href="tel:{{ $supplier->phone }}">{{ $supplier->phone }}</a></td>
                        <td>{{ $supplier->delivery_schedule ?: 'Jadwal belum diatur' }}</td>
                        <td>{{ $supplier->raw_materials_count }} bahan</td>
                        <td><span class="status-badge {{ $supplier->is_active ? 'status-safe' : 'status-neutral' }}"><i class="fa-solid fa-circle"></i>{{ $supplier->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-state">Belum ada pemasok. Tambahkan pemasok untuk mulai menghubungkan bahan baku.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="table-footer"><span>Menampilkan {{ $suppliers->count() }} dari {{ $suppliers->total() }} pemasok</span>{{ $suppliers->links() }}</div>
</section>

<section class="panel supplier-form-panel" id="form-pemasok">
    <div class="panel-heading"><div><h2>Tambah pemasok</h2><p>Masukkan informasi mitra baru untuk dicatat di daftar pemasok.</p></div></div>
    <form action="{{ route('suppliers.store') }}" method="POST" class="supplier-form">
        @csrf
        <div class="form-field"><label for="supplier-name">Nama pemasok</label><input id="supplier-name" name="name" value="{{ old('name') }}" required maxlength="255" placeholder="Contoh: Toko Sembako Makmur"></div>
        <div class="form-field"><label for="supplier-category">Kategori bahan</label><input id="supplier-category" name="category" value="{{ old('category') }}" required maxlength="100" placeholder="Contoh: Bahan pokok"></div>
        <div class="form-field"><label for="supplier-contact">Nama kontak</label><input id="supplier-contact" name="contact_name" value="{{ old('contact_name') }}" maxlength="255" placeholder="Nama yang bisa dihubungi"></div>
        <div class="form-field"><label for="supplier-phone">Nomor telepon</label><input id="supplier-phone" name="phone" type="tel" value="{{ old('phone') }}" required maxlength="30" placeholder="08xx-xxxx-xxxx"></div>
        <div class="form-field"><label for="supplier-schedule">Jadwal pengiriman</label><input id="supplier-schedule" name="delivery_schedule" value="{{ old('delivery_schedule') }}" maxlength="255" placeholder="Contoh: Senin–Sabtu, 06.00–08.00"></div>
        <div class="form-field form-submit"><span class="field-note">Pemasok baru otomatis berstatus aktif.</span><button type="submit" class="button button-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan pemasok</button></div>
    </form>
</section>
@endsection
