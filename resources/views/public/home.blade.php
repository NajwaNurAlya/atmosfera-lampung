@extends('layouts.public')

@section('title', 'ATMOSFERA LAMPUNG — Beranda')

@section('content')
<!-- Hero Editorial Ringkas + Pratinjau Peta Leaflet Dominan -->
<section class="max-w-[1360px] w-full mx-auto px-4 sm:px-6 lg:px-8 pt-6 sm:pt-8 pb-8 sm:pb-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
        <!-- Kolom Kiri: Editorial (5 kolom) -->
        <div class="lg:col-span-5 flex flex-col gap-4">
            <div class="inline-flex items-center gap-2 self-start px-3 py-1 rounded-full bg-surface-alt border border-border-neutral">
                <span class="w-2 h-2 rounded-full bg-bordeaux" aria-hidden="true"></span>
                <span class="font-label text-[12px] font-semibold text-marron-fonce">
                    Portal Data NO₂ Lampung · {{ $publishedPeriodsCount }} Bulan Terpublikasi
                </span>
            </div>

            <h1 class="font-headline text-[30px] leading-[36px] sm:text-[44px] sm:leading-[50px] font-semibold tracking-[-0.5px] text-marron-fonce text-balance">
                Kenali pola NO₂ di wilayahmu.
            </h1>

            <p class="font-body text-[16px] leading-[26px] text-marron-fonce text-pretty">
                Jelajahi sebaran dan perubahan kolom NO₂ troposferik di Kota Bandar Lampung dan Kabupaten Lampung Selatan. Bandingkan wilayah dan periode, serta lihat konteks aktivitas di sekitarnya.
            </p>

            <div class="flex flex-wrap items-center gap-3 pt-1">
                <a href="{{ route('map') }}" class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded bg-bordeaux text-on-primary shadow-sm hover:bg-bordeaux-hover transition-colors font-label text-[14px] font-semibold whitespace-nowrap">
                    <i data-lucide="map" class="w-4 h-4 shrink-0" aria-hidden="true"></i>
                    <span>Jelajahi Peta</span>
                </a>

                <a href="#bagaimana-perubahannya" class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded bg-surface border border-bordeaux text-bordeaux hover:bg-bordeaux-soft transition-colors font-label text-[14px] font-semibold whitespace-nowrap">
                    <span>Lihat Tren NO₂</span>
                </a>
            </div>
        </div>

        <!-- Kolom Kanan: Peta Pratinjau Leaflet Asli (7 kolom) -->
        <div class="lg:col-span-7">
            <div class="bg-surface border border-border-neutral rounded-lg shadow-sm overflow-hidden">
                <div class="px-4 py-3 border-b border-border-neutral flex items-center justify-between gap-3 bg-surface">
                    <div class="flex items-center gap-2">
                        <i data-lucide="map-pin" class="w-4 h-4 text-bordeaux shrink-0" aria-hidden="true"></i>
                        <span class="font-label text-[14px] font-semibold text-marron-fonce">
                            Peta sebaran · {{ $choropleth['meta']['period_label'] ?? 'Rata-rata Kolom NO₂' }}
                        </span>
                    </div>
                    <span class="font-mono text-[12px] text-text-secondary tabular-nums">{{ $districtCount }} Kecamatan · µmol/m²</span>
                </div>

                <div class="relative h-[380px] sm:h-[400px] bg-surface-alt overflow-hidden">
                    <div id="home-preview-map" class="w-full h-full z-10" role="region" aria-label="Peta interaktif sebaran kolom NO₂ Bandar Lampung dan Lampung Selatan"></div>

                    <!-- Legenda Ringkas -->
                    <div class="absolute bottom-3 left-3 z-20 bg-surface/95 border border-border-neutral rounded-md px-3 py-2 shadow-sm pointer-events-none">
                        <div class="flex items-center justify-between gap-3 mb-1">
                            <span class="font-label text-[11px] font-semibold text-marron-fonce">Kolom NO₂ (µmol/m²)</span>
                        </div>
                        <div class="grid grid-cols-5 gap-1 w-44">
                            @foreach($choropleth['breaks'] as $b)
                                <span class="h-2.5 rounded-sm" style="background-color: {{ $b['color'] }}"></span>
                            @endforeach
                        </div>
                        <div class="flex justify-between mt-1 font-mono text-[10px] text-text-secondary">
                            <span>&lt;18</span>
                            <span>24</span>
                            <span>30</span>
                            <span>38+</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- A. Cakupan Data -->
<section class="bg-surface-alt border-y border-border-neutral py-8">
    <div class="max-w-[1360px] w-full mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
            <div class="lg:col-span-4 lg:pr-6 lg:border-r border-border-neutral">
                <span class="font-label text-[12px] font-semibold text-bordeaux uppercase tracking-wider">Cakupan Data</span>
                <h2 class="font-title text-[22px] sm:text-[24px] leading-[32px] font-bold text-marron-fonce mt-1">
                    Data historis terpublikasi
                </h2>
                <p class="font-body text-[14px] leading-[22px] text-marron-fonce mt-1">
                    Total <span class="font-mono font-semibold">{{ number_format($observationCount, 0, ',', '.') }}</span> pengamatan kecamatan-bulan pada periode observasi aktif.
                </p>
            </div>

            <div class="lg:col-span-8 grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-surface border border-border-neutral rounded-md p-4">
                    <span class="block font-mono text-[26px] sm:text-[28px] font-semibold text-bordeaux tabular-nums">{{ $districtCount }}</span>
                    <span class="block font-title text-[15px] font-bold text-marron-fonce mt-1">Kecamatan</span>
                    <span class="block font-body text-[13px] text-text-secondary mt-0.5">Bandar Lampung &amp; Lampung Selatan</span>
                </div>
                <div class="bg-surface border border-border-neutral rounded-md p-4">
                    <span class="block font-mono text-[26px] sm:text-[28px] font-semibold text-marron-fonce tabular-nums">{{ $publishedPeriodsCount }}</span>
                    <span class="block font-title text-[15px] font-bold text-marron-fonce mt-1">Bulan Pengamatan</span>
                    <span class="block font-body text-[13px] text-text-secondary mt-0.5">Copernicus Sentinel-5P</span>
                </div>
                <div class="bg-surface border border-border-neutral rounded-md p-4">
                    <span class="block font-mono text-[26px] sm:text-[28px] font-semibold text-marron-fonce tabular-nums">{{ $portCount }}</span>
                    <span class="block font-title text-[15px] font-bold text-marron-fonce mt-1">Fasilitas Pelabuhan</span>
                    <span class="block font-body text-[13px] text-text-secondary mt-0.5">Poligon digitasi mandiri</span>
                </div>
                <div class="bg-surface border border-border-neutral rounded-md p-4">
                    <span class="block font-mono text-[26px] sm:text-[28px] font-semibold text-marron-fonce tabular-nums">{{ $spbuCount }}</span>
                    <span class="block font-title text-[15px] font-bold text-marron-fonce mt-1">Titik SPBU</span>
                    <span class="block font-body text-[13px] text-text-secondary mt-0.5">Konteks aktivitas jalan</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- B. Bagaimana Perubahannya? & C. Sorotan Wilayah -->
<section id="bagaimana-perubahannya" class="max-w-[1360px] w-full mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- B. Bagaimana Perubahannya? (7 kolom) -->
        <div class="lg:col-span-7 bg-surface border border-border-neutral rounded-lg p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4 mb-4">
                <div>
                    <span class="font-label text-[12px] font-semibold text-bordeaux">Tren Tahunan Observasi</span>
                    <h2 class="font-headline text-[24px] sm:text-[34px] leading-[30px] sm:leading-[42px] font-semibold text-marron-fonce mt-1">
                        Bagaimana Perubahannya?
                    </h2>
                </div>
                <span class="px-3 py-1 rounded-full bg-surface-alt border border-border-neutral font-mono text-[12px] text-marron-fonce shrink-0">
                    Rata-rata (µmol/m²)
                </span>
            </div>

            <div class="h-[240px] relative">
                <canvas id="home-annual-chart" aria-label="Grafik rata-rata tahunan kolom NO₂"></canvas>
            </div>

            <div class="pt-4 mt-4 border-t border-border-neutral flex flex-wrap items-center justify-between gap-3">
                <p class="font-body text-[14px] text-marron-fonce">
                    Lihat perbandingan lengkap antarwilayah, pola musiman bulanan, dan ekspor CSV di halaman Tren &amp; Data.
                </p>
                <a href="{{ route('trends') }}" class="font-label text-[13px] font-semibold text-bordeaux hover:underline whitespace-nowrap">
                    Buka Tren &amp; Data →
                </a>
            </div>
        </div>

        <!-- C. Sorotan Wilayah (5 kolom) -->
        <div class="lg:col-span-5 flex flex-col gap-4">
            <div>
                <span class="font-label text-[12px] font-semibold text-bordeaux">Ringkasan Antarwilayah</span>
                <h2 class="font-headline text-[24px] sm:text-[34px] leading-[30px] sm:leading-[42px] font-semibold text-marron-fonce mt-1">
                    Sorotan Wilayah
                </h2>
            </div>

            <!-- Perubahan 2021-2025 -->
            <div class="bg-surface border border-border-neutral rounded-md p-4 flex items-start gap-3">
                <span class="w-9 h-9 rounded bg-bordeaux-soft text-bordeaux flex items-center justify-center shrink-0">
                    <i data-lucide="trending-down" class="w-4 h-4" aria-hidden="true"></i>
                </span>
                <div>
                    <h3 class="font-title text-[16px] font-bold text-marron-fonce">
                        Turun di {{ $decreasedCount }} dari {{ $totalChangeDistricts }} kecamatan (2021 → 2025)
                    </h3>
                    <p class="font-body text-[14px] text-text-secondary mt-1">
                        Median perubahan tahunan sebesar
                        <span class="font-mono text-marron-fonce font-medium">{{ $medianChange !== null ? number_format($medianChange, 2, ',', '.') : '—' }} µmol/m²</span>.
                    </p>
                </div>
            </div>

            <!-- Wilayah Tertinggi -->
            <div class="bg-surface border border-border-neutral rounded-md p-4 flex items-start gap-3">
                <span class="w-9 h-9 rounded bg-status-review-bg text-status-review-text flex items-center justify-center shrink-0">
                    <i data-lucide="arrow-up-right" class="w-4 h-4" aria-hidden="true"></i>
                </span>
                <div class="w-full">
                    <h3 class="font-title text-[15px] font-bold text-marron-fonce">Rata-rata Tertinggi (2021–2025)</h3>
                    <ul class="mt-2 space-y-1.5 text-[13px]">
                        @foreach($top3 as $item)
                        <li class="flex items-center justify-between border-b border-border-neutral/60 pb-1 last:border-0 last:pb-0">
                            <span class="text-marron-fonce font-medium">{{ $item->name }} <span class="text-text-secondary text-[12px]">({{ $item->regency }})</span></span>
                            <span class="font-mono font-semibold text-bordeaux">{{ number_format($item->value_umol, 2, ',', '.') }}</span>
                        </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <!-- Wilayah Terendah -->
            <div class="bg-surface border border-border-neutral rounded-md p-4 flex items-start gap-3">
                <span class="w-9 h-9 rounded bg-status-published-bg text-status-published-text flex items-center justify-center shrink-0">
                    <i data-lucide="arrow-down-right" class="w-4 h-4" aria-hidden="true"></i>
                </span>
                <div class="w-full">
                    <h3 class="font-title text-[15px] font-bold text-marron-fonce">Rata-rata Terendah (2021–2025)</h3>
                    <ul class="mt-2 space-y-1.5 text-[13px]">
                        @foreach($bottom3 as $item)
                        <li class="flex items-center justify-between border-b border-border-neutral/60 pb-1 last:border-0 last:pb-0">
                            <span class="text-marron-fonce font-medium">{{ $item->name }} <span class="text-text-secondary text-[12px]">({{ $item->regency }})</span></span>
                            <span class="font-mono font-semibold text-status-published-text">{{ number_format($item->value_umol, 2, ',', '.') }}</span>
                        </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- D. Jelajahi Wilayah Pilihanmu + E. Pahami Data yang Kamu Lihat -->
<section class="bg-surface-alt border-t border-border-neutral py-12">
    <div class="max-w-[1360px] w-full mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch">
        <!-- D. Jelajahi Wilayah Pilihanmu (7 kolom) -->
        <div class="lg:col-span-7 bg-surface border border-border-neutral rounded-lg p-6 flex flex-col justify-between gap-5 shadow-sm">
            <div>
                <span class="font-label text-[12px] font-semibold text-bordeaux">Pencarian Cepat Kecamatan</span>
                <h2 class="font-headline text-[24px] sm:text-[32px] leading-tight font-semibold text-marron-fonce mt-1">
                    Jelajahi Wilayah Pilihanmu
                </h2>
                <p class="font-body text-[14px] text-text-secondary mt-1.5">
                    Pilih kecamatan di Bandar Lampung atau Lampung Selatan untuk langsung membuka profil nilai NO₂ dan konteks fasilitas di sekitarnya pada peta.
                </p>
            </div>

            <form action="{{ route('map') }}" method="GET" class="flex flex-col sm:flex-row gap-2.5" x-data="{ selectedId: '' }">
                <label for="beranda-search" class="sr-only">Pilih nama kecamatan</label>
                <div class="relative flex-1">
                    <select id="beranda-search" name="district" x-model="selectedId" class="w-full px-3 py-2.5 rounded bg-surface border border-border-neutral text-[14px] text-marron-fonce focus:border-bordeaux focus:ring-bordeaux">
                        <option value="">Pilih kecamatan, mis. Bakauheni, Kedaton, Natar...</option>
                        @foreach($choropleth['items'] as $dItem)
                            <option value="{{ $dItem['district_id'] }}">{{ $dItem['name'] }} ({{ $dItem['regency'] }})</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="px-5 py-2.5 rounded bg-bordeaux text-on-primary font-label text-[14px] font-semibold hover:bg-bordeaux-hover transition-colors whitespace-nowrap">
                    Buka Profil Wilayah
                </button>
            </form>

            <div class="flex flex-wrap items-center gap-2 pt-1">
                <span class="font-label text-[12px] font-semibold text-text-secondary">Pilihan kecamatan:</span>
                @foreach(collect($choropleth['items'])->filter(fn($i) => in_array($i['name'], ['Bakauheni', 'Ketapang', 'Raja Basa', 'Telukbetung Barat'])) as $chip)
                    <a href="{{ route('map', ['district' => $chip['district_id']]) }}" class="px-3 py-1 rounded-full bg-surface-alt border border-border-neutral font-label text-[12px] font-semibold text-marron-fonce hover:border-bordeaux hover:text-bordeaux transition-colors">
                        {{ $chip['name'] }}
                    </a>
                @endforeach
            </div>
        </div>

        <!-- E. Pahami Data yang Kamu Lihat (5 kolom) -->
        <div class="lg:col-span-5 bg-surface border border-border-neutral rounded-lg p-6 flex flex-col justify-between gap-5 shadow-sm">
            <div>
                <div class="flex items-center gap-2.5 mb-3">
                    <span class="w-8 h-8 rounded bg-surface-alt text-midnight-indigo flex items-center justify-center">
                        <i data-lucide="info" class="w-4 h-4" aria-hidden="true"></i>
                    </span>
                    <h2 class="font-title text-[18px] font-bold text-marron-fonce">
                        Pahami Data yang Kamu Lihat
                    </h2>
                </div>
                <p class="font-body text-[15px] leading-relaxed text-marron-fonce">
                    Data menunjukkan kolom NO₂ troposferik dari pengamatan satelit, bukan pengukuran kualitas udara di permukaan.
                </p>
                <p class="font-body text-[14px] leading-relaxed text-text-secondary mt-2">
                    Portal ini mendukung eksplorasi wilayah dan penentuan lokasi pemantauan lingkungan lanjutan. Kedekatan fasilitas pada peta tidak membuktikan sebab-akibat emisi.
                </p>
            </div>

            <div class="pt-4 border-t border-border-neutral flex items-center justify-between gap-3">
                <a href="{{ route('about') }}" class="inline-flex items-center gap-1.5 font-label text-[14px] font-semibold text-bordeaux hover:underline">
                    <span>Metode &amp; Sumber Data</span>
                    <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i>
                </a>
                <span class="font-mono text-[12px] text-text-secondary">Sentinel-5P · BIG · OSM</span>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', async () => {
    // 1. Real Leaflet Preview Map
    const mapEl = document.getElementById('home-preview-map');
    if (mapEl && window.L) {
        const map = L.map(mapEl, { zoomControl: true, scrollWheelZoom: false }).setView([-5.58, 105.45], 9);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; OpenStreetMap · Sentinel-5P'
        }).addTo(map);

        const choroplethItems = @json($choropleth['items']);
        try {
            const res = await fetch('{{ route("api.layers.geojson", "kecamatan") }}');
            const gj = await res.json();
            const layer = L.geoJSON(gj, {
                style: (feature) => {
                    const id = feature.properties.district_id;
                    const item = choroplethItems[id];
                    return {
                        color: '#FFFFFF',
                        weight: 1.2,
                        fillColor: item ? item.color : '#9CA3AF',
                        fillOpacity: 0.8
                    };
                },
                onEachFeature: (feature, lyr) => {
                    const id = feature.properties.district_id;
                    const item = choroplethItems[id];
                    const valText = item && item.value_umol !== null
                        ? `${Number(item.value_umol).toFixed(2).replace('.', ',')} µmol/m²`
                        : 'Tidak tersedia';
                    lyr.bindTooltip(`<strong>${feature.properties.name}</strong><br>${feature.properties.regency}<br><span style="font-family:IBM Plex Mono,monospace">${valText}</span>`, { sticky: true });
                    lyr.on('click', () => {
                        window.location.href = `{{ route('map') }}?district=${id}`;
                    });
                }
            }).addTo(map);
            map.fitBounds(layer.getBounds(), { padding: [16, 16] });
        } catch (e) {
            console.error('Gagal memuat pratinjau peta:', e);
        }
    }

    // 2. Real Chart.js Annual Trend Chart
    const chartEl = document.getElementById('home-annual-chart');
    if (chartEl && window.Chart) {
        const annual = @json($annualSummary);
        new Chart(chartEl, {
            type: 'line',
            data: {
                labels: annual.map(r => r.is_partial ? `${r.year} (${r.months_count}/12 bln)` : `${r.year}`),
                datasets: [{
                    label: 'Rata-rata Kolom NO₂ (µmol/m²)',
                    data: annual.map(r => r.mean_umol),
                    borderColor: '#4A3F4B',
                    backgroundColor: 'rgba(240, 217, 228, 0.55)',
                    borderWidth: 2.5,
                    pointBackgroundColor: '#FFFFFF',
                    pointBorderColor: '#4A3F4B',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    fill: true,
                    tension: 0.25,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#16131F',
                        callbacks: {
                            label: (ctx) => `${ctx.parsed.y.toFixed(2)} µmol/m²`
                        }
                    }
                },
                scales: {
                    y: {
                        grid: { color: '#E5D9E0', borderDash: [4, 4] },
                        ticks: { font: { family: 'IBM Plex Mono', size: 11 }, color: '#806C79' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { family: 'IBM Plex Mono', size: 11 }, color: '#4A3F4B' }
                    }
                }
            }
        });
    }
});
</script>
@endpush
