@extends('layouts.app')

@section('title', 'Pengaturan - KantinKu')
@section('breadcrumb', 'Pengaturan')

@section('content')
<div class="page-heading">
    <div>
        <h1>Pengaturan batas stok</h1>
        <p>Atur batas maksimal bahan yang dikelola agar stok tidak menumpuk.</p>
    </div>
</div>

<form action="{{ route('settings.update') }}" method="POST">
    @csrf
    @method('PUT')

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h2>Batas maksimal bahan <span class="count-pill">{{ $materials->count() }} bahan</span></h2>
                <p>Kosongkan kolom batas jika bahan tidak memiliki batas maksimal.</p>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Bahan baku</th>
                        <th>Kategori</th>
                        <th>Stok saat ini</th>
                        <th>Batas maksimal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($materials as $material)
                        <tr>
                            <td>
                                <div class="material-name">
                                    <span>
                                        <strong>{{ $material->name }}</strong>
                                        <small>{{ $material->code }}</small>
                                    </span>
                                </div>
                            </td>
                            <td>{{ $material->category?->name ?: '-' }}</td>
                            <td>{{ number_format($material->stock) }} {{ $material->unit }}</td>
                            <td>
                                <div class="form-field">
                                    <label for="max-stock-{{ $material->id }}" class="sr-only">Batas maksimal {{ $material->name }}</label>
                                    <input
                                        type="number"
                                        id="max-stock-{{ $material->id }}"
                                        name="max_stock[{{ $material->id }}]"
                                        value="{{ old('max_stock.'.$material->id, $material->max_stock) }}"
                                        min="1"
                                        placeholder="Tanpa batas">
                                    <small class="form-hint">{{ $material->unit }}</small>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="empty-state">Belum ada bahan baku aktif yang dapat diatur.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="table-footer">
            <span>Perubahan berlaku untuk pencatatan stok, rencana belanja, dan penerimaan bahan.</span>
            @if($materials->isNotEmpty())
                <button type="submit" class="button button-primary">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan pengaturan
                </button>
            @endif
        </div>
    </section>
</form>
@endsection
