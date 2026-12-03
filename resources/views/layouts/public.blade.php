<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ATMOSFERA LAMPUNG — Portal WebGIS NO₂')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Manrope:wght@400;500;600;700&family=Source+Serif+4:wght@600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="bg-page-bg text-marron-fonce font-body antialiased min-h-screen flex flex-col" x-data="{ mobileMenuOpen: false }">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:px-4 focus:py-2 focus:rounded focus:bg-bordeaux focus:text-on-primary">
        Loncat ke konten utama
    </a>

    <!-- Navbar Publik -->
    <header class="sticky top-0 z-40 bg-surface border-b border-border-neutral">
        <div class="{{ $fullWidthHeader ?? false ? 'px-4 lg:px-6 h-14' : 'max-w-[1360px] mx-auto px-4 sm:px-6 lg:px-8 h-16' }} flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-3 rounded focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-midnight-indigo">
                <span class="w-8 h-8 rounded bg-bordeaux text-on-primary flex items-center justify-center shrink-0">
                    <i data-lucide="layers" class="w-4 h-4" aria-hidden="true"></i>
                </span>
                <span class="font-title text-[16px] font-bold text-bordeaux tracking-tight whitespace-nowrap">ATMOSFERA LAMPUNG</span>
            </a>

            <nav aria-label="Navigasi Utama" class="hidden md:flex items-center gap-7">
                <a href="{{ route('home') }}"
                   @if(request()->routeIs('home')) aria-current="page" @endif
                   class="py-4 font-label text-[14px] font-semibold transition-colors {{ request()->routeIs('home') ? 'text-bordeaux border-b-2 border-bordeaux' : 'text-marron-fonce hover:text-bordeaux' }}">
                    Beranda
                </a>
                <a href="{{ route('map') }}"
                   @if(request()->routeIs('map')) aria-current="page" @endif
                   class="py-4 font-label text-[14px] font-semibold transition-colors {{ request()->routeIs('map') ? 'text-bordeaux border-b-2 border-bordeaux' : 'text-marron-fonce hover:text-bordeaux' }}">
                    Jelajahi Peta
                </a>
                <a href="{{ route('trends') }}"
                   @if(request()->routeIs('trends')) aria-current="page" @endif
                   class="py-4 font-label text-[14px] font-semibold transition-colors {{ request()->routeIs('trends') ? 'text-bordeaux border-b-2 border-bordeaux' : 'text-marron-fonce hover:text-bordeaux' }}">
                    Tren &amp; Data
                </a>
                <a href="{{ route('about') }}"
                   @if(request()->routeIs('about')) aria-current="page" @endif
                   class="py-4 font-label text-[14px] font-semibold transition-colors {{ request()->routeIs('about') ? 'text-bordeaux border-b-2 border-bordeaux' : 'text-marron-fonce hover:text-bordeaux' }}">
                    Tentang Platform
                </a>
            </nav>

            <div class="flex items-center gap-2">
                @auth
                    <a href="{{ route('admin.dashboard') }}" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded bg-bordeaux-soft border border-decanting text-bordeaux font-label text-[12px] font-semibold hover:bg-surface-alt transition-colors">
                        <i data-lucide="shield-check" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Panel Admin</span>
                    </a>
                @else
                    <a href="{{ route('admin.login') }}" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded text-text-secondary hover:bg-surface-alt hover:text-bordeaux transition-colors font-label text-[12px] font-semibold">
                        <i data-lucide="lock" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Masuk Admin</span>
                    </a>
                @endauth

                <button type="button"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                        :aria-expanded="mobileMenuOpen.toString()"
                        aria-label="Buka menu navigasi"
                        class="md:hidden w-9 h-9 rounded border border-border-neutral flex items-center justify-center text-marron-fonce hover:bg-surface-alt">
                    <i data-lucide="menu" class="w-4 h-4" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <!-- Mobile Drawer Menu -->
        <div x-show="mobileMenuOpen" x-cloak class="md:hidden border-t border-border-neutral bg-surface px-4 py-3 space-y-1">
            <a href="{{ route('home') }}" class="block px-3 py-2 rounded font-label text-[14px] font-semibold {{ request()->routeIs('home') ? 'bg-bordeaux-soft text-bordeaux' : 'text-marron-fonce hover:bg-surface-alt' }}">Beranda</a>
            <a href="{{ route('map') }}" class="block px-3 py-2 rounded font-label text-[14px] font-semibold {{ request()->routeIs('map') ? 'bg-bordeaux-soft text-bordeaux' : 'text-marron-fonce hover:bg-surface-alt' }}">Jelajahi Peta</a>
            <a href="{{ route('trends') }}" class="block px-3 py-2 rounded font-label text-[14px] font-semibold {{ request()->routeIs('trends') ? 'bg-bordeaux-soft text-bordeaux' : 'text-marron-fonce hover:bg-surface-alt' }}">Tren &amp; Data</a>
            <a href="{{ route('about') }}" class="block px-3 py-2 rounded font-label text-[14px] font-semibold {{ request()->routeIs('about') ? 'bg-bordeaux-soft text-bordeaux' : 'text-marron-fonce hover:bg-surface-alt' }}">Tentang Platform</a>
            <div class="pt-2 border-t border-border-neutral">
                @auth
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 px-3 py-2 rounded font-label text-[13px] font-semibold text-bordeaux bg-bordeaux-soft">Panel Admin</a>
                @else
                    <a href="{{ route('admin.login') }}" class="flex items-center gap-2 px-3 py-2 rounded font-label text-[13px] font-semibold text-text-secondary hover:bg-surface-alt">Masuk Admin</a>
                @endauth
            </div>
        </div>
    </header>

    <main id="main-content" class="flex-1 flex flex-col">
        @yield('content')
    </main>

    @if(!($hideFooter ?? false))
    <footer class="bg-bordeaux text-on-primary mt-auto">
        <div class="max-w-[1360px] mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-8 pb-8 border-b border-white/15">
                <div class="md:col-span-5">
                    <div class="flex items-center gap-3 mb-3">
                        <span class="w-8 h-8 rounded bg-bordeaux-soft text-bordeaux flex items-center justify-center">
                            <i data-lucide="layers" class="w-4 h-4" aria-hidden="true"></i>
                        </span>
                        <span class="font-title text-[16px] font-bold tracking-tight">ATMOSFERA LAMPUNG</span>
                    </div>
                    <p class="text-[14px] leading-relaxed text-white/80 max-w-md">
                        Portal WebGIS publik untuk menjelajahi sebaran dan dinamika kolom NO₂ troposferik di 37 kecamatan Kota Bandar Lampung dan Kabupaten Lampung Selatan.
                    </p>
                </div>
                <div class="md:col-span-4 space-y-2 text-[13px] text-white/80">
                    <p class="font-label font-semibold text-white uppercase tracking-wider text-[11px]">Sumber Data Utama</p>
                    <p>NO₂ Troposferik: Copernicus Sentinel-5P OFFL L3 (GEE)</p>
                    <p>Batas Kecamatan: BIG · Jalan &amp; SPBU: OpenStreetMap</p>
                    <p>Kawasan Industri: PALAPA · Pelabuhan: Digitasi Mandiri</p>
                </div>
                <div class="md:col-span-3 space-y-2 text-[13px]">
                    <p class="font-label font-semibold text-white uppercase tracking-wider text-[11px]">Navigasi</p>
                    <ul class="space-y-1.5 text-white/80">
                        <li><a href="{{ route('home') }}" class="hover:text-white">Beranda</a></li>
                        <li><a href="{{ route('map') }}" class="hover:text-white">Jelajahi Peta</a></li>
                        <li><a href="{{ route('trends') }}" class="hover:text-white">Tren &amp; Data</a></li>
                        <li><a href="{{ route('about') }}" class="hover:text-white">Tentang Platform &amp; Metode</a></li>
                    </ul>
                </div>
            </div>
            <div class="pt-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-[12px] text-white/70">
                <p>Catatan: Data berupa kolom NO₂ troposferik satelit (mol/m² → µmol/m²), bukan konsentrasi permukaan maupun peringatan kesehatan real-time.</p>
                <span class="font-mono">EPSG:4326 · WGS84</span>
            </div>
        </div>
    </footer>
    @endif

    @stack('scripts')
</body>
</html>
