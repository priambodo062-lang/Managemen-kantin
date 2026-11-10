@extends('layouts.app')

@section('title', 'Profil Pengguna - KantinKu')
@section('breadcrumb', 'Profil')

@section('content')
<div class="page-heading">
    <div>
        <h1>Profil Pengguna</h1>
        <p>Perbarui data pengelola kantin dan foto profil.</p>
    </div>
</div>

<div class="panel">
    <div class="panel-heading">
        <div>
            <h2>Data Pengguna</h2>
            <p>Ubah nama, email, kata sandi, dan foto profil pengelola kantin.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="notice notice-success"><i class="fa-solid fa-circle-check"></i>{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="notice notice-error">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data" class="profile-form">
        @csrf
        @method('PUT')

        <div class="form-field">
            <label for="avatar">Foto Profil</label>
            <div class="flex items-center gap-3">
                @if($user->avatar)
                    <img src="{{ asset($user->avatar) }}" alt="Foto profil" class="w-16 h-16 rounded-full object-cover border border-gray-200">
                @else
                    <div class="w-16 h-16 rounded-full bg-gray-200 flex items-center justify-center text-gray-500">
                        <i class="fa-solid fa-user"></i>
                    </div>
                @endif
                <div>
                    <input type="file" name="avatar" id="avatar" accept="image/*" class="block w-full text-sm text-gray-500 file:mr-4 file:py-1 file:px-3 file:rounded file:border-0 file:text-green-600 file:bg-green-50 hover:file:bg-green-100">
                    <p class="form-hint mt-1">Format: JPG, PNG, JPEG, GIF (Max 2MB)</p>
                </div>
            </div>
        </div>

        <div class="form-field">
            <label for="name">Nama Lengkap *</label>
            <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" required>
        </div>

        <div class="form-field">
            <label for="email">Email *</label>
            <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}" required>
        </div>

        <div class="form-field">
            <label for="password">Kata Sandi Baru (kosongkan jika tidak diubah)</label>
            <input type="password" name="password" id="password">
        </div>

        <div class="form-field">
            <label for="password_confirmation">Konfirmasi Kata Sandi</label>
            <input type="password" name="password_confirmation" id="password_confirmation">
        </div>

        <div class="form-submit">
            <button type="submit" class="button button-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan profil</button>
            <a href="{{ route('dashboard') }}" class="button button-outline">Kembali</a>
        </div>
    </form>
</div>
@endsection
