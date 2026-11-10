@extends('layouts.app')

@section('title', 'Laporan bulanan — KantinKu')
@section('breadcrumb', 'Laporan bulanan')

@section('content')
<div class="page-heading">
    <div><h1>Laporan bulanan</h1><p>Pantau pergerakan bahan dan nilai pembelian pada bulan yang dipilih.</p></div>
    <div class="heading-actions">
        <a href="{{ route('stock-transactions.create') }}" class="button button-primary"><i class="fa-solid fa-plus"></i> Tambah transaksi</a>
    </div>
    <form action="{{ route('monthly-report') }}" method="GET" class="month-filter">
        <label for="report-month"><i class="fa-regular fa-calendar"></i><span class="sr-only">Pilih bulan laporan</span></label>
        <input type="month" name="month" id="report-month" value="{{ $month }}">
        <button type="submit" class="button button-outline button-small">Tampilkan</button>
    </form>
</div>

<div class="report-period"><i class="fa-solid fa-circle-info"></i> Periode {{ $start->locale('id')->translatedFormat('d F Y') }} – {{ $end->locale('id')->translatedFormat('d F Y') }}</div>

<section class="stat-grid report-stats">
    <article class="stat-card"><div class="stat-label">Total stok masuk <span class="stat-icon icon-green"><i class="fa-solid fa-arrow-down"></i></span></div><div class="stat-value">{{ number_format($totalIn) }} <small>{{ $inTransactionCount }} transaksi</small></div><p>Jumlah bahan yang diterima</p></article>
    <article class="stat-card"><div class="stat-label">Total stok keluar <span class="stat-icon icon-neutral"><i class="fa-solid fa-arrow-up"></i></span></div><div class="stat-value">{{ number_format($totalOut) }} <small>{{ $outTransactionCount }} transaksi</small></div><p>Jumlah bahan yang digunakan</p></article>
    <article class="stat-card"><div class="stat-label">Nilai pembelian <span class="stat-icon icon-green"><i class="fa-solid fa-wallet"></i></span></div><div class="stat-value stat-currency">Rp{{ number_format($purchaseTotal, 0, ',', '.') }}</div><p>Total nilai transaksi stok masuk</p></article>
    <article class="stat-card"><div class="stat-label">Pemasok aktif <span class="stat-icon icon-blue"><i class="fa-solid fa-truck-fast"></i></span></div><div class="stat-value">{{ $activeSuppliers }} <small>pemasok</small></div><p>Mitra yang terdaftar aktif</p></article>
</section>

<div class="report-grid">
    <section class="panel report-activity">
        <div class="panel-heading"><div><h2>Rincian transaksi stok</h2><p>Catatan bahan masuk dan keluar selama periode laporan.</p></div><span class="count-pill">{{ $transactions->count() }} transaksi</span></div>
        <div class="table-wrap">
            <table class="data-table">
            <thead><tr><th>Tanggal</th><th>Bahan baku</th><th>Jenis</th><th>Jumlah</th><th>Nilai pembelian</th><th>Dicatat oleh</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse($transactions as $transaction)
                    <tr>
                        <td>{{ $transaction->transaction_date->locale('id')->translatedFormat('d F Y') }}</td>
                        <td><strong>{{ $transaction->rawMaterial->name }}</strong></td>
                        <td><span class="status-badge {{ $transaction->type === 'in' ? 'status-safe' : ($transaction->type === 'out' ? 'status-low' : 'status-neutral') }}"><i class="fa-solid fa-circle"></i>{{ $transaction->type === 'in' ? 'Masuk' : ($transaction->type === 'out' ? 'Keluar' : 'Penyesuaian') }}</span></td>
                        <td>{{ $transaction->quantity }} {{ $transaction->rawMaterial->unit }}</td>
                        <td>{{ $transaction->type === 'in' ? 'Rp'.number_format($transaction->quantity * (float) $transaction->price, 0, ',', '.') : '—' }}</td>
                        <td>{{ $transaction->user?->name ?: 'Pengelola' }}</td>
                        <td>
                            <form action="{{ route('monthly-report.transactions.destroy', $transaction) }}" method="POST" style="display:inline" onsubmit="return confirm('Yakin ingin menghapus transaksi {{ $transaction->rawMaterial->name }}?')">
                                @csrf @method('DELETE')
                                <button class="table-action" type="submit" aria-label="Hapus transaksi {{ $transaction->rawMaterial->name }}" style="color:#bf4039"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-state">Belum ada transaksi pada bulan ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <aside class="panel supplier-report">
        <div class="panel-heading"><div><h2>Pembelian per pemasok</h2><p>Akumulasi dari transaksi stok masuk.</p></div><span class="stat-icon icon-green"><i class="fa-solid fa-truck"></i></span></div>
        <div class="supplier-spend-list">
            @forelse($supplierPurchases as $purchase)
                <div class="supplier-spend">
                    <div class="supplier-spend-heading"><strong>{{ $purchase['name'] }}</strong><span>Rp{{ number_format($purchase['total'], 0, ',', '.') }}</span></div>
                    <div class="spend-track"><span style="width: {{ $purchaseTotal > 0 ? min(100, ($purchase['total'] / $purchaseTotal) * 100) : 0 }}%"></span></div>
                    <small>{{ $purchase['count'] }} transaksi masuk</small>
                </div>
            @empty
                <p class="quiet-empty">Belum ada pembelian tercatat pada periode ini.</p>
            @endforelse
        </div>
        <div class="supplier-spend-total"><span>Total pembelian</span><strong>Rp{{ number_format($purchaseTotal, 0, ',', '.') }}</strong></div>
    </aside>
</div>

<section class="panel report-tip">
    <span class="stat-icon icon-blue"><i class="fa-solid fa-lightbulb"></i></span>
    <div><h2>Catatan laporan</h2><p>Nilai pembelian dihitung dari jumlah stok masuk dikalikan harga satuan yang tercatat pada transaksi. Stok keluar dan penyesuaian tidak dihitung sebagai pembelian.</p></div>
</section>
@endsection
