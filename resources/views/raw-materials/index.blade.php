@extends('layouts.app')

@section('title', 'Persediaan bahan — KantinKu')
@section('breadcrumb', 'Persediaan bahan')

@section('content')
<div class="page-heading">
    <div>
        <h1>Persediaan bahan baku</h1>
        <p>Pantau stok hari ini dan siapkan kebutuhan untuk operasional kantin.</p>
    </div>
    <div class="heading-actions">
        <a href="{{ route('raw-materials.create') }}" class="button button-outline"><i class="fa-solid fa-plus"></i> Tambah bahan</a>
        <a href="{{ route('stock-transactions.create') }}" class="button button-primary"><i class="fa-solid fa-arrow-right-arrow-left"></i> Catat stok</a>
    </div>
</div>

<section class="stat-grid" aria-label="Status persediaan">
    <article class="stat-card">
        <div class="stat-label">Total bahan baku <span class="stat-icon icon-neutral"><i class="fa-solid fa-box-open"></i></span></div>
        <div class="stat-value">{{ $totalMaterials }} <small>jenis bahan</small></div>
        <p>Tercatat di persediaan</p>
    </article>
    <article class="stat-card">
        <div class="stat-label">Stok aman <span class="stat-icon icon-green"><i class="fa-solid fa-circle-check"></i></span></div>
        <div class="stat-value">{{ $safeMaterials }} <small>bahan</small></div>
        <p>Siap untuk operasional</p>
    </article>
    <article class="stat-card">
        <div class="stat-label">Stok menipis <span class="stat-icon icon-amber"><i class="fa-solid fa-triangle-exclamation"></i></span></div>
        <div class="stat-value text-amber">{{ $lowStockMaterials }} <small>bahan</small></div>
        <p>Perlu dicek sebelum belanja</p>
    </article>
    <article class="stat-card">
        <div class="stat-label">Stok berlebih <span class="stat-icon icon-blue"><i class="fa-solid fa-layer-group"></i></span></div>
        <div class="stat-value">{{ $overstockMaterials }} <small>bahan</small></div>
        <p>Stok lebih dari 3× minimum</p>
    </article>
</section>

@if($lowStockMaterials > 0)
    <div class="alert-strip"><i class="fa-solid fa-triangle-exclamation"></i><span><strong>{{ $lowStockMaterials }} bahan perlu perhatian.</strong> Cek jumlah stok sebelum membeli bahan berikutnya.</span><a href="{{ route('shopping-list.index') }}">Buka daftar belanja <i class="fa-solid fa-arrow-right"></i></a></div>
@endif

<div class="inventory-layout">
    <section class="panel inventory-panel">
        <div class="panel-heading">
            <div><h2>Daftar bahan baku <span class="count-pill">{{ $materials->total() }} bahan</span></h2><p>Perbarui stok bahan dan ambang minimum persediaan.</p></div>
            <span class="updated-label"><i class="fa-regular fa-clock"></i> Diperbarui hari ini</span>
        </div>
        <div class="filter-row">
            <form method="GET" action="{{ route('dashboard') }}" class="search-form">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama atau kode bahan..." aria-label="Cari bahan baku">
                <button type="submit">Cari</button>
            </form>
            <a class="button button-small button-outline" href="{{ route('categories.index') }}"><i class="fa-solid fa-filter"></i> Kategori</a>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Bahan baku</th><th>Kategori</th><th>Stok saat ini</th><th>Stok minimum</th><th>Batas maksimal</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse($materials as $material)
                        <tr>
                            <td>
                                <div class="material-name">
                                    @if($material->image)
                                        <img src="{{ asset($material->image) }}" alt="" class="material-thumb">
                                    @else
                                        <span class="material-thumb material-placeholder"><i class="fa-solid fa-carrot"></i></span>
                                    @endif
                                    <span><strong>{{ $material->name }}</strong><small>{{ $material->code }}</small></span>
                                </div>
                            </td>
                            <td>{{ $material->category->name }}</td>
                            <td>
                                <strong class="{{ $material->is_low_stock ? 'text-amber' : 'text-dark' }}">{{ number_format($material->stock) }}</strong> {{ $material->unit }}
                                @if($material->max_stock !== null)
                                    <small>Sisa kapasitas {{ number_format($material->remainingStockCapacity()) }} {{ $material->unit }}</small>
                                @endif
                            </td>
                            <td>{{ number_format($material->minimum_stock) }} {{ $material->unit }}</td>
                            <td>{{ $material->max_stock !== null ? number_format($material->max_stock).' '.$material->unit : '—' }}</td>
                            <td>
                                @if($material->max_stock !== null && $material->stock > $material->max_stock)
                                    <span class="status-badge status-low"><i class="fa-solid fa-circle"></i> Melebihi batas</span>
                                @elseif($material->minimum_stock > 0 && $material->stock <= $material->minimum_stock)
                                    <span class="status-badge status-low"><i class="fa-solid fa-circle"></i> Menipis</span>
                                @elseif($material->stock > $material->minimum_stock * 3 && $material->minimum_stock > 0)
                                    <span class="status-badge status-extra"><i class="fa-solid fa-circle"></i> Berlebih</span>
                                @else
                                    <span class="status-badge status-safe"><i class="fa-solid fa-circle"></i> Aman</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('raw-materials.edit', $material) }}" class="table-action mr-2" aria-label="Atur batas stok {{ $material->name }}"><i class="fa-solid fa-sliders"></i></a>
                                <a href="{{ route('raw-materials.show', $material) }}" class="table-action" aria-label="Lihat {{ $material->name }}"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                                <form action="{{ route('raw-materials.destroy', $material) }}" method="POST" style="display:inline" onsubmit="return confirm('Yakin ingin menghapus bahan baku {{ $material->name }}?')">
                                    @csrf @method('DELETE')
                                    <button class="table-action" type="submit" aria-label="Hapus {{ $material->name }}" style="color:#bf4039"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">Belum ada bahan baku. <a href="{{ route('raw-materials.create') }}">Tambah bahan pertama</a>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="table-footer"><span>Menampilkan {{ $materials->count() }} dari {{ $materials->total() }} bahan</span>{{ $materials->links() }}</div>
    </section>

    <aside class="panel recommendation-panel">
        <div class="panel-heading">
            <div><h2>Perlu dibeli</h2><p>Stok menyentuh batas minimum.</p></div>
            <span class="stat-icon icon-green"><i class="fa-solid fa-basket-shopping"></i></span>
        </div>
        <div class="recommendation-list">
            @forelse($recommendedMaterials as $material)
                <div class="recommendation-item">
                    <div><strong>{{ $material->name }}</strong><small>Tersedia {{ $material->stock }} {{ $material->unit }} · minimum {{ $material->minimum_stock }}</small></div>
                    <span>{{ max(0, $material->minimum_stock * 2 - $material->stock) }} {{ $material->unit }}</span>
                </div>
            @empty
                <p class="quiet-empty">Belum ada bahan yang perlu dibeli.</p>
            @endforelse
        </div>
        <a href="{{ route('shopping-list.index') }}" class="button button-outline button-full">Lihat daftar belanja</a>
        <p class="hint-text">Rencana yang sudah dibuat tampil di halaman daftar belanja.</p>
    </aside>
</div>

<div class="inventory-layout lower-layout">
    <section class="panel stock-entry-panel">
        <div class="panel-heading">
            <div><h2>Catat stok masuk / keluar</h2><p>Setiap pencatatan langsung memperbarui jumlah persediaan.</p></div>
            <a href="{{ route('stock-transactions.index') }}" class="text-link">Riwayat transaksi <i class="fa-solid fa-arrow-right"></i></a>
        </div>
        <form action="{{ route('stock-transactions.store') }}" method="POST" class="stock-entry-form">
            @csrf
            <div class="form-field"><label for="quick-material">Bahan baku</label><select name="raw_material_id" id="quick-material" required><option value="">Pilih bahan</option>@foreach($materials as $material)<option value="{{ $material->id }}">{{ $material->name }} ({{ $material->stock }} {{ $material->unit }}@if($material->max_stock !== null), batas {{ $material->max_stock }} {{ $material->unit }}@endif)</option>@endforeach</select></div>
            <div class="form-field"><label for="quick-type">Jenis transaksi</label><select name="type" id="quick-type" required><option value="in">Stok masuk</option><option value="out">Stok keluar</option></select></div>
            <div class="form-field"><label for="quick-quantity">Jumlah</label><input type="number" name="quantity" id="quick-quantity" min="1" required placeholder="0"><small class="form-hint">Batas stok bahan tertentu tetap divalidasi saat disimpan.</small></div>
            <div class="form-field"><label for="quick-date">Tanggal</label><input type="date" name="transaction_date" id="quick-date" value="{{ today()->toDateString() }}" required></div>
            <div class="form-field"><label for="quick-storage">Penyimpanan stok masuk</label><select name="storage_location" id="quick-storage"><option value="">Pilih lokasi</option><option value="room">Suhu ruang</option><option value="chiller">Kulkas / chiller</option><option value="freezer">Freezer / cooler box</option></select><small class="form-hint">Wajib untuk bahan yang dilacak.</small></div>
            <input type="hidden" name="stored_at" value="{{ now()->format('Y-m-d\TH:i') }}">
            <input type="hidden" name="price" value="">
            <button type="submit" class="button button-primary"><i class="fa-solid fa-check"></i> Simpan catatan</button>
        </form>
    </section>

    <section class="panel activity-panel">
        <div class="panel-heading"><div><h2>Aktivitas stok terbaru</h2><p>Perubahan persediaan terakhir.</p></div></div>
        <div class="activity-list">
            @forelse($recentTransactions as $transaction)
                <div class="activity-item">
                    <span class="activity-icon {{ $transaction->type === 'in' ? 'activity-in' : 'activity-out' }}"><i class="fa-solid {{ $transaction->type === 'in' ? 'fa-arrow-down' : 'fa-arrow-up' }}"></i></span>
                    <div><strong>{{ $transaction->rawMaterial->name }}</strong><small>{{ $transaction->transaction_date->locale('id')->translatedFormat('d F Y') }} · {{ $transaction->type === 'in' ? 'Stok masuk' : ($transaction->type === 'out' ? 'Stok keluar' : 'Penyesuaian') }}</small></div>
                    <span class="{{ $transaction->type === 'in' ? 'text-green' : 'text-amber' }}">{{ $transaction->type === 'in' ? '+' : '−' }}{{ $transaction->quantity }} {{ $transaction->rawMaterial->unit }}</span>
                </div>
            @empty
                <p class="quiet-empty">Belum ada transaksi stok.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
