@extends('layouts.app')

@section('title', 'Ketahanan bahan — KantinKu')
@section('breadcrumb', 'Ketahanan bahan')

@section('content')
<div class="page-heading">
    <div>
        <h1>Ketahanan bahan baku</h1>
        <p>Pantau umur tiap kelompok stok berdasarkan cara dan tanggal penyimpanan.</p>
    </div>
    <div class="heading-actions">
        <a href="{{ route('raw-materials.index') }}" class="button button-outline"><i class="fa-solid fa-arrow-left"></i> Kembali ke persediaan</a>
    </div>
</div>

<div class="food-safety-alert">
    <span class="food-alert-icon"><i class="fa-solid fa-shield"></i></span>
    <div>
        <strong>Panduan aman mengalahkan perkiraan masa simpan.</strong>
        <p>Bahan mudah rusak jangan dibiarkan di suhu ruang lebih dari 2 jam (1 jam bila suhu sekitar di atas 32°C). Simpan chiller pada 4°C atau lebih dingin dan freezer pada −18°C. Cooler box hanya dihitung freezer jika termometer membuktikan suhu −18°C; selain itu, gunakan batas chiller sesuai suhu aktual. Jika sudah melewati batas aman, buang—jangan mencoba menyelamatkannya dengan memanaskan.</p>
        <a href="https://www.fda.gov/consumers/consumer-updates/are-you-storing-food-safely" target="_blank" rel="noopener noreferrer">Panduan penyimpanan FDA <i class="fa-solid fa-arrow-up-right-from-square"></i></a>
    </div>
</div>

<section class="stat-grid shelf-stat-grid" aria-label="Status ketahanan bahan">
    <article class="stat-card pro-stat-card">
        <div class="stat-label">Kelompok stok dilacak <span class="stat-icon icon-neutral"><i class="fa-solid fa-boxes-stacked"></i></span></div>
        <div class="stat-value">{{ $activeBatchCount }} <small>kelompok</small></div>
        <p>Jumlah bahan per kelompok stok aktif</p>
    </article>
    <article class="stat-card pro-stat-card">
        <div class="stat-label">Segera gunakan <span class="stat-icon icon-amber"><i class="fa-solid fa-hourglass-half"></i></span></div>
        <div class="stat-value text-amber">{{ $attentionCount }} <small>kelompok</small></div>
        <p>Mendekati target masa simpan</p>
    </article>
    <article class="stat-card pro-stat-card">
        <div class="stat-label">Lewat batas aman <span class="stat-icon icon-red"><i class="fa-solid fa-triangle-exclamation"></i></span></div>
        <div class="stat-value text-red">{{ $expiredCount }} <small>kelompok</small></div>
        <p>Jangan digunakan atau disajikan</p>
    </article>
    <article class="stat-card pro-stat-card">
        <div class="stat-label">Stok belum dilacak <span class="stat-icon icon-blue"><i class="fa-solid fa-circle-question"></i></span></div>
        <div class="stat-value">{{ $untrackedStockCount }} <small>jenis bahan</small></div>
        <p>Catat kapan dan di mana stok disimpan</p>
    </article>
</section>

<!-- Input card di tengah, full width, professional -->
<div class="panel-input-card">
    <div class="panel-input-header">
        <div>
            <h2><i class="fa-solid fa-circle-info"></i> Catat Umur Stok yang Sudah Ada</h2>
            <p>Hanya mencatat lokasi dan tanggal simpan, tidak menambah jumlah stok.</p>
        </div>
        <span class="panel-input-badge"><i class="fa-solid fa-history"></i> Stok Ada</span>
    </div>
    <div class="panel-input-body">
        <form action="{{ route('shelf-life.batches.store') }}" method="POST" class="panel-input-grid">
            @csrf
            <div class="panel-input-row">
                <label><i class="fa-solid fa-box"></i> Bahan baku</label>
                <select name="raw_material_id" id="batch-material" required>
                    <option value="">Pilih bahan</option>
                    @foreach($materials as $material)
                        <option value="{{ $material->id }}">{{ $material->name }} — stok {{ $material->stock }} {{ $material->unit }}</option>
                    @endforeach
                </select>
            </div>
            <div class="panel-input-row">
                <label><i class="fa-solid fa-scale-balanced"></i> Jumlah yang dicatat</label>
                <input type="number" name="quantity" id="batch-quantity" min="1" value="{{ old('quantity') }}" required placeholder="Sesuai stok yang ada">
            </div>
            <div class="panel-input-row">
                <label><i class="fa-solid fa-warehouse"></i> Lokasi penyimpanan</label>
                <select name="storage_location" id="batch-location" required>
                    <option value="">Pilih lokasi</option>
                    <option value="room">Suhu ruang</option>
                    <option value="chiller">Kulkas / chiller</option>
                    <option value="freezer">Freezer / cooler box</option>
                </select>
            </div>
            <div class="panel-input-row">
                <label><i class="fa-solid fa-calendar-days"></i> Mulai disimpan</label>
                <input type="datetime-local" name="stored_at" id="batch-stored-at" value="{{ old('stored_at', now()->format('Y-m-d\TH:i')) }}" max="{{ now()->format('Y-m-d\TH:i') }}" required>
            </div>
            <div class="panel-input-row" style="grid-column: 1 / -1;">
                <label><i class="fa-solid fa-pen-nib"></i> Catatan</label>
                <input type="text" name="notes" id="batch-notes" maxlength="255" value="{{ old('notes') }}" placeholder="Opsional">
                <span class="panel-hint">Stok belum dilacak tidak boleh dicatat melebihi stok tersedia.</span>
            </div>
            <div class="panel-submit">
                <button type="submit" class="btn-pro btn-pro-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Catatan Umur</button>
            </div>
        </form>
    </div>
</div>

<section class="panel tracked-batches-panel">
    <div class="panel-heading">
        <div><h2>Umur stok yang tercatat <span class="count-pill">{{ $activeBatchCount }} kelompok</span></h2><p>Status dihitung otomatis dari tanggal simpan, lokasi, dan panduan bahan.</p></div>
        <div class="status-legend"><span><i class="legend-dot legend-green"></i>Aman</span><span><i class="legend-dot legend-yellow"></i>Segera gunakan</span><span><i class="legend-dot legend-red"></i>Lewat batas</span></div>
    </div>
    <div class="table-wrap">
        <table class="data-table pro-table">
            <thead><tr><th>Bahan baku</th><th>Sisa stok</th><th>Penyimpanan</th><th>Mulai disimpan</th><th>Umur stok</th><th>Status</th><th>Pengingat</th><th>Aksi</th></tr></thead>
            <tbody>
                @php $hasBatches = false; @endphp
                @foreach($rows as $row)
                    @foreach($row['batches'] as $entry)
                        @php
                            $hasBatches = true;
                            $batch = $entry['batch'];
                            $status = $entry['status'];
                            $location = ['room' => 'Suhu ruang', 'chiller' => 'Kulkas / chiller', 'freezer' => 'Freezer / cooler box'][$batch->storage_location];
                        @endphp
                        <tr>
                            <td><div class="material-name"><span><strong>{{ $row['material']->name }}</strong><small>{{ $row['guide']->category_name }}</small></span></div></td>
                            <td><strong>{{ $batch->remaining_quantity }} {{ $row['material']->unit }}</strong></td>
                            <td>{{ $location }}</td>
                            <td>{{ $batch->stored_at->locale('id')->translatedFormat('d F Y, H:i') }}</td>
                            <td>{{ $status['age'] }}</td>
                            <td><span class="status-badge {{ $status['key'] === 'safe' ? 'status-safe' : (in_array($status['key'], ['attention', 'unknown'], true) ? 'status-low' : 'status-expired') }}"><i class="fa-solid fa-circle"></i>{{ $status['label'] }}</span></td>
                            <td>
                                @if(in_array($status['key'], ['expired', 'quality_exceeded'], true))
                                    <span class="shelf-reminder shelf-danger">{{ $status['is_quality_limit'] ? 'Cek kemasan & kualitas; freezer penuh tetap menjaga keamanan.' : 'Lewat batas aman—buang, jangan dipanaskan ulang.' }}</span>
                                @elseif($row['guide']->needs_reheating)
                                    <span class="shelf-reminder shelf-heat"><i class="fa-solid fa-fire"></i> Panaskan merata sebelum disajikan</span>
                                @elseif($status['key'] === 'attention')
                                    <span class="shelf-reminder shelf-caution">Prioritaskan untuk digunakan</span>
                                @else
                                    <span class="quiet-empty">—</span>
                                @endif
                            </td>
                            <td>
                                <form action="{{ route('shelf-life.batches.destroy', $batch) }}" method="POST" style="display:inline" onsubmit="return confirm('Yakin ingin menghapus kelompok stok {{ $row['material']->name }}?')">
                                    @csrf @method('DELETE')
                                    <button class="table-action" type="submit" aria-label="Hapus kelompok stok {{ $row['material']->name }}" style="color:#bf4039"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                @endforeach
                @if(!$hasBatches)
                    <tr><td colspan="8" class="empty-state">Belum ada umur stok yang tercatat. Stok masuk berikutnya otomatis tercatat saat lokasi penyimpanannya dipilih.</td></tr>
                @endif
            </tbody>
        </table>
    </div>
    <div class="shelf-panel-note"><i class="fa-solid fa-circle-info"></i> Waktu freezer pada tabel bahan adalah target kualitas terbaik, bukan batas keamanan: makanan yang terus beku pada −18°C tetap aman, tetapi mutu dapat menurun.</div>
</section>

<section class="panel shelf-guide-panel">
    <div class="panel-heading"><div><h2>Panduan ketahanan per bahan</h2><p>Batas konservatif; ikuti label produsen dan suhu aktual alat penyimpanan.</p></div><span class="count-pill">{{ $rows->count() }} bahan</span></div>
    <div class="table-wrap">
        <table class="data-table pro-table shelf-guide-table">
            <thead><tr><th>Kategori</th><th>Nama bahan / stok</th><th>Batas stok</th><th>Suhu ruang</th><th>Kulkas (chiller)</th><th>Freezer / cooler box</th><th>Catatan</th></tr></thead>
            <tbody>
                @foreach($rows as $row)
                    <tr>
                        <td><span class="category-chip">{{ $row['guide']->category_name }}</span></td>
                        <td>
                            <strong>{{ $row['material']->name }}</strong>
                            <small class="guide-stock">{{ number_format($row['material']->stock) }} {{ $row['material']->unit }} total · {{ number_format($row['tracked_stock']) }} dilacak</small>
                            @if($row['untracked_stock'] > 0)
                                <span class="untracked-badge">Belum dilacak: {{ $row['untracked_stock'] }} {{ $row['material']->unit }}</span>
                            @endif
                        </td>
                        <td>{{ $row['material']->max_stock !== null ? number_format($row['material']->max_stock).' '.$row['material']->unit : '—' }}</td>
                        <td>{{ $row['guide']->room_label }}</td>
                        <td>{{ $row['guide']->chiller_label }}</td>
                        <td>{{ $row['guide']->freezer_label }}</td>
                        <td class="guide-note">
                            {{ $row['guide']->storage_note }}
                            @if($row['guide']->needs_reheating)<span class="shelf-reminder shelf-heat"><i class="fa-solid fa-fire"></i> Perlu dipanaskan merata</span>@endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

<div class="shelf-sources">Masa simpan bergantung pada suhu nyata, kemasan, kondisi bahan, dan cara penanganan. Panduan suhu ruang untuk bahan mudah rusak mengikuti <a href="https://www.fda.gov/consumers/consumer-updates/are-you-storing-food-safely" target="_blank" rel="noopener noreferrer">aturan 2 jam FDA</a>. Untuk sachet dan produk kemasan, tanggal serta instruksi produsen selalu diutamakan.</div>
@endsection

<style>
.panel-input-card { width: 100%; margin: 14px 16px 0; }
@media (max-width: 900px) {
    .panel-input-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 600px) {
    .panel-input-grid { grid-template-columns: 1fr; }
}
</style>
