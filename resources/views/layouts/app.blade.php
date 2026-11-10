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

        <div class="canteen-switch" onclick="this.classList.toggle('open')" role="button" tabindex="0" aria-expanded="false" aria-label="Deskripsi pengelolaan kantin">
            <span class="switch-icon"><i class="fa-solid fa-shop"></i></span>
            <span><strong>Kantin Sejahtera</strong><small>Pengelolaan bahan baku</small></span>
            <i class="fa-solid fa-chevron-down switch-chevron"></i>
        </div>
        <div class="canteen-desc" id="canteen-desc">
            <p><strong>Pengelolaan Bahan Baku Kantin Sejahtera</strong></p>
            <p>Sistem ini membantu mengelola persediaan bahan baku kantin secara terstruktur: mencatat stok masuk dan keluar, memantau batas stok minimum, merencanakan daftar belanja, mengelola data pemasok, melacak ketahanan pangan (umur stok), serta melihat laporan bulanan pembelian. Setiap transaksi stok langsung memperbarui jumlah persediaan agar ketersediaan bahan selalu terpantau dan operasional kantin berjalan lancar.</p>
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
                <span class="notification" id="low-stock-bell" style="cursor:pointer" title="Peringatan stok menipis"><i class="fa-regular fa-bell"></i></span>
                @if(Auth::check())
                    <a href="{{ route('profile.edit') }}" class="topbar-profile" style="display:flex;align-items:center;gap:6px;padding:6px 10px;border-radius:6px;background:#f0f7f1;color:var(--green-dark);font-size:10px;font-weight:600">
                        @if(auth()->user()->avatar)
                            <img src="{{ asset(auth()->user()->avatar) }}" alt="Avatar" class="w-6 h-6 rounded-full object-cover">
                        @else
                            <span class="w-6 h-6 rounded-full bg-gray-200 flex items-center justify-center text-gray-500" style="font-size:9px"><i class="fa-solid fa-user"></i></span>
                        @endif
                        <span>{{ auth()->user()->name }}</span>
                    </a>
                    <form action="{{ route('logout') }}" method="POST" style="display:inline">
                        @csrf
                        <button type="submit" class="topbar-profile" style="color:#bf4039;font-size:10px;font-weight:600;padding:6px 8px;border-radius:4px" title="Keluar"><i class="fa-solid fa-sign-out-alt"></i></button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="topbar-profile" style="color:#758179;font-size:10px;font-weight:600;padding:6px 10px;border-radius:4px;border:1px solid #e1e8e2"><i class="fa-solid fa-sign-in-alt"></i> Masuk</a>
                @endif
            </div>
        </header>

        <audio id="low-stock-sound" src="data:audio/wav;base64,UklGRl9vT19XQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YUUAAA==" style="display:none"></audio>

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
            @if(isset($lowStockCount) && $lowStockCount > 0)
                <div class="alert-strip"><i class="fa-solid fa-triangle-exclamation"></i><span><strong>{{ $lowStockCount }} bahan stok menipis.</strong> Perlu dibeli segera agar operasional kantin tidak terganggu.</span><a href="{{ route('shopping-list.index') }}">Buka daftar belanja <i class="fa-solid fa-arrow-right"></i></a></div>
            @endif
            @yield('content')
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var bell = document.getElementById('low-stock-bell');
            var audio = document.getElementById('low-stock-sound');
            var hasLowStock = {{ isset($lowStockCount) ? $lowStockCount : 0 }};

            if (hasLowStock > 0 && bell && audio) {
                bell.classList.add('text-red', 'animate-bell');
                audio.play().catch(function () {});
            }
        });
    </script>
</body>
</html>
