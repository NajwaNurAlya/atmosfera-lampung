<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Admin — ATMOSFERA LAMPUNG</title>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Manrope:wght@400;500;600;700&family=Source+Serif+4:wght@600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-page-bg text-marron-fonce font-body antialiased min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-surface border border-border-neutral rounded-lg shadow-sm p-6 sm:p-8 space-y-6">
        <div class="flex items-center gap-3">
            <span class="w-10 h-10 rounded bg-bordeaux text-on-primary flex items-center justify-center">
                <i data-lucide="shield-check" class="w-5 h-5" aria-hidden="true"></i>
            </span>
            <div>
                <h1 class="font-title text-[20px] font-bold text-bordeaux">Masuk Pengelola</h1>
                <p class="text-[13px] text-text-secondary">ATMOSFERA LAMPUNG · Akses Terbatas</p>
            </div>
        </div>

        @if($errors->any())
            <div class="bg-status-error-bg border border-status-error-border text-status-error-text rounded-md px-3 py-2.5 text-[13px]">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block font-label text-[13px] font-semibold text-marron-fonce mb-1">Username atau Email Admin</label>
                <input id="email" name="email" type="text" value="{{ old('email') }}" required autofocus autocomplete="username"
                       class="w-full rounded border-border-neutral text-[14px] focus:border-bordeaux focus:ring-bordeaux">
            </div>

            <div>
                <label for="password" class="block font-label text-[13px] font-semibold text-marron-fonce mb-1">Kata Sandi</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       class="w-full rounded border-border-neutral text-[14px] focus:border-bordeaux focus:ring-bordeaux">
            </div>

            <label class="flex items-center gap-2 text-[13px] text-text-secondary cursor-pointer">
                <input type="checkbox" name="remember" class="rounded text-bordeaux">
                Pertahankan sesi masuk
            </label>

            <button type="submit" class="w-full py-2.5 rounded bg-bordeaux text-on-primary font-label text-[14px] font-semibold hover:bg-bordeaux-hover transition-colors">
                Masuk ke Panel Admin
            </button>
        </form>

        <div class="pt-4 border-t border-border-neutral flex items-center justify-between text-[12px] text-text-secondary">
            <a href="{{ route('home') }}" class="hover:text-bordeaux">← Kembali ke Beranda</a>
            <span>Tidak ada registrasi publik</span>
        </div>
    </div>
</body>
</html>
