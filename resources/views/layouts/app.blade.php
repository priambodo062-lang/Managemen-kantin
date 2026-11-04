<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'KantinKu — Persediaan Bahan')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('css/kantin.css') }}" rel="stylesheet">
</head>
<body class="app-shell">
    <aside class="sidebar">
        <a href="{{ route('dashboard') }}" class="brand">
            <span class="brand-mark"><i class="fa-solid fa-leaf"></i></span>
            <span>Kantin<span class="brand-light">Ku</span></span>
        </a>

        <div class="canteen-switch">
            <span class="switch-icon"><i class="fa-solid fa-shop"></i></span>
            <span><strong>Kantin Sejahtera</strong><small>Pengelolaan bahan baku</small></span>
            <i class="fa-solid fa-chevron-down switch-chevron"></i>
        </div>

        <p class="nav-caption">KELOLA KANTIN</p>
        <nav class="side-nav" aria-label="Navigasi utama">
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard', 'raw-materials.*') ? 'active' : '' }}">
                <i class="fa-solid fa-boxes-stacked"></i><span>Persediaan bahan</span>
            </a>
            <a href="{{ route('shopping-list.index') }}" class="{{ request()->routeIs('shopping-list.*') ? 'active' : '' }}">
                <i class="fa-solid fa-basket-shopping"></i><span>Daftar belanja</span>
            </a>
            <a href="{{ route('suppliers.index') }}" class="{{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
                <i class="fa-solid fa-truck-fast"></i><span>Pemasok</span>
            </a>
            <a href="{{ route('monthly-report') }}" class="{{ request()->routeIs('monthly-report') ? 'active' : '' }}">
                <i class="fa-solid fa-chart-column"></i><span>Laporan bulanan</span>
            </a>
            <a href="{{ route('shelf-life.index') }}" class="{{ request()->routeIs('shelf-life.*') ? 'active' : '' }}">
                <i class="fa-solid fa-hourglass-half"></i><span>Ketahanan bahan</span>
            </a>
        </nav>

        <div class="sidebar-tip">
            <i class="fa-solid fa-seedling"></i>
            <strong>Stok pas, kantin untung.</strong>
            <p>Catat setiap bahan masuk dan keluar agar persediaan selalu terpantau.</p>
            <a href="{{ route('stock-transactions.index') }}">Riwayat stok <i class="fa-solid fa-arrow-right"></i></a>
        </div>
        <a href="{{ route('settings.index') }}" class="sidebar-footer {{ request()->routeIs('settings.*') ? 'active' : '' }}"><i class="fa-solid fa-gear"></i> Pengaturan</a>
    </aside>

    <main class="main-shell">
        <header class="topbar">
            <div class="breadcrumbs"><span>Kelola kantin</span><i class="fa-solid fa-chevron-right"></i><strong>@yield('breadcrumb', 'Persediaan bahan')</strong></div>
            <div class="topbar-right">
                <span class="today-label"><i class="fa-regular fa-calendar"></i> {{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
                <span class="topbar-divider"></span>
                <span class="notification"><i class="fa-regular fa-bell"></i></span>
                <span class="avatar">KS</span>
                <span class="user-label"><strong>Pengelola kantin</strong><small>Kantin Sejahtera</small></span>
            </div>
        </header>

        <div class="page-content">
            @if(session('success'))
                <div class="notice notice-success"><i class="fa-solid fa-circle-check"></i>{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="notice notice-error">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
        </div>
    </main>
</body>
</html>
