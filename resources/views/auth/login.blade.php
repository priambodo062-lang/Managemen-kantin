<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — KantinKu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('css/kantin.css') }}" rel="stylesheet">
    <style>
        body { background: #f5f7f4; }
    </style>
</head>
<body class="app-shell flex items-center justify-center min-h-screen px-4">
    <div class="max-w-md w-full">
        <div class="bg-white rounded-9 shadow p-8">
            <div class="text-center mb-8">
                <div class="brand-mark mx-auto mb-3" style="width:29px;height:29px;display:grid;place-items:center;color:white;background:#23885f;border-radius:8px;font-size:15px;">
                    <i class="fa-solid fa-leaf"></i>
                </div>
                <h1 class="text-2xl font-bold text-gray-800">Masuk ke KantinKu</h1>
                <p class="text-gray-600 text-sm">Selamat datang kembali ke sistem pengelolaan bahan baku kantin.</p>
            </div>

            @if(session('error'))
                <div class="notice notice-error mb-6"><i class="fa-solid fa-triangle-exclamation"></i>{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="notice notice-error mb-6">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <form action="{{ route('login.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500"
                           placeholder="pengelola@kantinku.local">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Kata Sandi</label>
                    <input type="password" name="password" id="password" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" name="remember" id="remember" class="rounded border-gray-300 text-green-600 focus:ring-green-500">
                    <label for="remember" class="text-sm text-gray-700">Ingat saya</label>
                </div>

                <button type="submit" class="w-full button button-primary mt-2">
                    <i class="fa-solid fa-sign-in"></i> Masuk
                </button>
            </form>

            <div class="mt-6 pt-4 border-t border-gray-200 text-center">
                <p class="text-sm text-gray-600">Akun default:</p>
                <p class="text-xs text-gray-500 mb-4">Email: <code class="bg-gray-100 px-1 py-0.5 rounded">pengelola@kantinku.local</code><br>
                Kata sandi: <code class="bg-gray-100 px-1 py-0.5 rounded">password</code></p>
                <p class="text-xs text-gray-500">Belum memiliki akun? Silakan hubungi administrator kantin.</p>
            </div>
        </div>
    </div>
</body>
</html>
