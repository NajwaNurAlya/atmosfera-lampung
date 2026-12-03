<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin — ATMOSFERA LAMPUNG')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Manrope:wght@400;500;600;700&family=Source+Serif+4:wght@600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-page-bg text-marron-fonce font-body antialiased min-h-screen flex" x-data="{ mobileNav: false }">

    <!-- Sidebar Admin (#16131F) -->
    <aside class="hidden lg:flex w-64 shrink-0 bg-bordeaux text-on-primary flex-col justify-between min-h-screen sticky top-0">
        <div>
            <div class="px-5 h-16 flex items-center gap-3 border-b border-white/10">
                <span class="w-8 h-8 rounded bg-bordeaux-soft text-bordeaux flex items-center justify-center shrink-0">
                    <i data-lucide="layers" class="w-4 h-4" aria-hidden="true"></i>
                </span>
                <div>
                    <span class="block font-title text-[14px] font-bold tracking-tight leading-none">ATMOSFERA</span>
                    <span class="block font-mono text-[10px] text-white/65 mt-0.5">Panel Pengelola</span>
                </div>
            </div>

            <nav aria-label="Menu Admin" class="p-3 space-y-1 text-[13px]">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded {{ request()->routeIs('admin.dashboard') ? 'bg-white/15 text-white font-semibold' : 'text-white/80 hover:bg-white/10' }}">
                    <i data-lucide="layout-dashboard" class="w-4 h-4" aria-hidden="true"></i>
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('admin.datasets.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded {{ request()->routeIs('admin.datasets.index', 'admin.datasets.show', 'admin.datasets.edit', 'admin.datasets.validate.*', 'admin.datasets.preview') ? 'bg-white/15 text-white font-semibold' : 'text-white/80 hover:bg-white/10' }}">
                    <i data-lucide="database" class="w-4 h-4" aria-hidden="true"></i>
                    <span>Daftar Data NO₂</span>
                </a>
                <a href="{{ route('admin.datasets.create') }}" class="flex items-center gap-3 px-3 py-2.5 rounded {{ request()->routeIs('admin.datasets.create') ? 'bg-white/15 text-white font-semibold' : 'text-white/80 hover:bg-white/10' }}">
                    <i data-lucide="plus-circle" class="w-4 h-4" aria-hidden="true"></i>
                    <span>Tambah Periode</span>
                </a>
                <a href="{{ route('admin.spatial-layers') }}" class="flex items-center gap-3 px-3 py-2.5 rounded {{ request()->routeIs('admin.spatial-layers') ? 'bg-white/15 text-white font-semibold' : 'text-white/80 hover:bg-white/10' }}">
                    <i data-lucide="map" class="w-4 h-4" aria-hidden="true"></i>
                    <span>Data Spasial</span>
                </a>
                <a href="{{ route('admin.datasets.trash') }}" class="flex items-center gap-3 px-3 py-2.5 rounded {{ request()->routeIs('admin.datasets.trash') ? 'bg-white/15 text-white font-semibold' : 'text-white/80 hover:bg-white/10' }}">
                    <i data-lucide="trash-2" class="w-4 h-4" aria-hidden="true"></i>
                    <span>Sampah &amp; Pemulihan</span>
                </a>
                <a href="{{ route('admin.audit-logs') }}" class="flex items-center gap-3 px-3 py-2.5 rounded {{ request()->routeIs('admin.audit-logs') ? 'bg-white/15 text-white font-semibold' : 'text-white/80 hover:bg-white/10' }}">
                    <i data-lucide="history" class="w-4 h-4" aria-hidden="true"></i>
                    <span>Riwayat Perubahan</span>
                </a>
            </nav>
        </div>

        <div class="p-4 border-t border-white/10 space-y-2 text-[12px]">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-white/80 hover:text-white">
                <i data-lucide="external-link" class="w-3.5 h-3.5" aria-hidden="true"></i>
                <span>Lihat Portal Publik</span>
            </a>
            <div class="pt-2 border-t border-white/10 flex items-center justify-between gap-2">
                <span class="truncate text-white/80 font-mono text-[11px]">{{ auth()->user()->email }}</span>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="px-2 py-1 rounded bg-white/10 hover:bg-white/20 text-[11px] font-semibold">Keluar</button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main Column -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Mobile Admin Header -->
        <header class="lg:hidden bg-bordeaux text-on-primary px-4 h-14 flex items-center justify-between sticky top-0 z-40">
            <span class="font-title text-[15px] font-bold">ATMOSFERA · Admin</span>
            <button type="button" @click="mobileNav = !mobileNav" aria-label="Buka menu admin" class="w-9 h-9 rounded bg-white/10 flex items-center justify-center">
                <i data-lucide="menu" class="w-4 h-4" aria-hidden="true"></i>
            </button>
        </header>

        <div x-show="mobileNav" x-cloak class="lg:hidden bg-bordeaux text-on-primary px-4 py-3 space-y-1 border-b border-white/15">
            <a href="{{ route('admin.dashboard') }}" class="block px-3 py-2 rounded hover:bg-white/10 text-[13px]">Dashboard</a>
            <a href="{{ route('admin.datasets.index') }}" class="block px-3 py-2 rounded hover:bg-white/10 text-[13px]">Daftar Data NO₂</a>
            <a href="{{ route('admin.datasets.create') }}" class="block px-3 py-2 rounded hover:bg-white/10 text-[13px]">Tambah Periode</a>
            <a href="{{ route('admin.spatial-layers') }}" class="block px-3 py-2 rounded hover:bg-white/10 text-[13px]">Data Spasial</a>
            <a href="{{ route('admin.datasets.trash') }}" class="block px-3 py-2 rounded hover:bg-white/10 text-[13px]">Sampah &amp; Pemulihan</a>
            <a href="{{ route('admin.audit-logs') }}" class="block px-3 py-2 rounded hover:bg-white/10 text-[13px]">Riwayat Perubahan</a>
            <form method="POST" action="{{ route('admin.logout') }}" class="pt-2 border-t border-white/10">
                @csrf
                <button type="submit" class="w-full text-left px-3 py-2 rounded bg-white/10 text-[13px]">Keluar</button>
            </form>
        </div>

        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-[1200px] w-full mx-auto space-y-6">
            @if(session('status'))
                <div class="bg-status-published-bg border border-status-published-border text-status-published-text rounded-md px-4 py-3 text-[13px] flex items-center justify-between gap-3">
                    <span>{{ session('status') }}</span>
                    @if(session('published_period'))
                        <a href="{{ route('map', ['mode' => 'monthly', 'period' => session('published_period'), 'data_type' => session('published_type', 'OBSERVASI')]) }}"
                           class="font-semibold underline whitespace-nowrap">
                            Lihat di Peta →
                        </a>
                    @endif
                </div>
            @endif

            @if($errors->any())
                <div class="bg-status-error-bg border border-status-error-border text-status-error-text rounded-md px-4 py-3 text-[13px] space-y-1">
                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>
</html>
