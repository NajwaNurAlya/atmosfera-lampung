@extends('layouts.public', ['fullWidthHeader' => true, 'hideFooter' => true])

@section('title', 'ATMOSFERA LAMPUNG — Jelajahi Peta')

@section('content')
<div class="flex-1 flex flex-col lg:flex-row relative min-h-[calc(100vh-3.5rem)] overflow-hidden"
     x-data="mapExplorer(@js([
         'periods' => $periods,
         'years' => $years,
         'districts' => $districts,
         'initial' => $initialParams,
         'routes' => [
             'choropleth' => route('api.choropleth'),
             'layerBase' => url('/api/v1/layers'),
             'districtBase' => url('/api/v1/districts'),
             'trends' => route('trends'),
         ],
     ]))">

    <!-- Mobile Control Toggle Bar -->
    <div class="lg:hidden bg-surface border-b border-border-neutral px-3 py-2 flex items-center justify-between gap-2 z-30">
        <button type="button" @click="sidebarOpen = !sidebarOpen" class="inline-flex items-center gap-2 px-3 py-1.5 rounded bg-bordeaux text-on-primary font-label text-[12px] font-semibold">
            <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5" aria-hidden="true"></i>
            <span x-text="sidebarOpen ? 'Tutup Kontrol' : 'Kontrol & Layer'"></span>
        </button>
        <span class="font-mono text-[11px] text-marron-fonce truncate" x-text="meta.period_label || 'Memuat...'"></span>
    </div>

    <!-- Sidebar Kontrol Kiri -->
    <aside x-show="sidebarOpen"
           x-cloak
           class="w-full lg:w-[348px] shrink-0 bg-surface border-r border-border-neutral flex flex-col overflow-y-auto z-30 lg:z-20 max-h-[75vh] lg:max-h-[calc(100vh-3.5rem)]"
           aria-label="Kontrol Jelajahi Peta">
        <div class="p-4 flex flex-col gap-4">
            <!-- Header Sidebar -->
            <div class="flex items-center justify-between border-b border-border-neutral pb-3">
                <div>
                    <h1 class="font-title text-[18px] font-bold text-marron-fonce">Kontrol Peta</h1>
                    <p class="font-body text-[12px] text-text-secondary">37 Kecamatan · Bandar Lampung &amp; Lampung Selatan</p>
                </div>
                <button type="button" @click="sidebarOpen = false" aria-label="Tutup sidebar kontrol" class="lg:hidden w-8 h-8 rounded border border-border-neutral flex items-center justify-center text-marron-fonce hover:bg-surface-alt">
                    <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
                </button>
            </div>

            <!-- 0. Preset Peta (P1-P5) -->
            <div>
                <span class="block font-label text-[12px] font-semibold text-text-secondary mb-1.5">Preset Tampilan</span>
                <div class="grid grid-cols-5 gap-1">
                    <template x-for="p in presets" :key="p.id">
                        <button type="button"
                                @click="applyPreset(p.id)"
                                :title="p.title"
                                :class="activePreset === p.id ? 'border-bordeaux bg-bordeaux text-on-primary' : 'border-border-neutral bg-surface text-marron-fonce hover:bg-surface-alt'"
                                class="px-1.5 py-1.5 rounded border font-mono text-[11px] font-semibold text-center transition-colors">
                            <span x-text="p.id"></span>
                        </button>
                    </template>
                </div>
                <p class="font-body text-[11px] text-text-secondary mt-1" x-text="presets.find(x => x.id === activePreset)?.title || ''"></p>
            </div>

            <!-- 1. Pencarian Kecamatan -->
            <div class="relative">
                <label for="search-kecamatan" class="block font-label text-[13px] font-semibold text-marron-fonce mb-1">Cari Kecamatan</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-text-secondary pointer-events-none">
                        <i data-lucide="search" class="w-4 h-4" aria-hidden="true"></i>
                    </span>
                    <input id="search-kecamatan"
                           type="search"
                           x-model="searchQuery"
                           placeholder="Ketik nama kecamatan..."
                           class="w-full pl-9 pr-3 py-2 rounded bg-surface border border-border-neutral text-[13px] text-marron-fonce focus:border-bordeaux focus:ring-1 focus:ring-bordeaux">
                </div>
                <div x-show="searchQuery.trim().length > 0" x-cloak class="mt-1 bg-surface border border-border-neutral rounded shadow-md max-h-48 overflow-y-auto divide-y divide-border-neutral">
                    <template x-for="d in filteredDistricts" :key="d.id">
                        <button type="button" @click="selectDistrict(d.id, true)" class="w-full text-left flex items-center justify-between px-3 py-2 hover:bg-bordeaux-soft transition-colors">
                            <div>
                                <span class="block font-label text-[13px] font-semibold text-marron-fonce" x-text="d.name"></span>
                                <span class="block font-body text-[11px] text-text-secondary" x-text="d.regency"></span>
                            </div>
                            <span class="font-mono text-[11px] text-bordeaux" x-text="formatDistrictValue(d.id)"></span>
                        </button>
                    </template>
                    <div x-show="filteredDistricts.length === 0" class="px-3 py-2 text-[12px] text-text-secondary">
                        Kecamatan tidak ditemukan.
                    </div>
                </div>
            </div>

            <!-- 2. Jenis Data & Mode Periode -->
            <div class="space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="font-label text-[13px] font-semibold text-marron-fonce">Mode &amp; Periode</span>
                    <select x-model="dataType" @change="onDataTypeChange()" aria-label="Jenis data" class="px-2 py-1 rounded border border-border-neutral bg-surface font-label text-[11px] font-semibold text-marron-fonce">
                        <option value="OBSERVASI">Observasi</option>
                        <option value="SIMULASI">SIMULASI</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-1.5">
                    <button type="button" @click="setMode('average')" :class="mode === 'average' ? 'border-bordeaux bg-bordeaux-soft text-bordeaux font-semibold' : 'border-border-neutral bg-surface text-marron-fonce hover:bg-surface-alt'" class="px-2 py-1.5 rounded border text-[12px] text-center">Rata-rata</button>
                    <button type="button" @click="setMode('yearly')" :class="mode === 'yearly' ? 'border-bordeaux bg-bordeaux-soft text-bordeaux font-semibold' : 'border-border-neutral bg-surface text-marron-fonce hover:bg-surface-alt'" class="px-2 py-1.5 rounded border text-[12px] text-center">Tahunan</button>
                    <button type="button" @click="setMode('monthly')" :class="mode === 'monthly' ? 'border-bordeaux bg-bordeaux-soft text-bordeaux font-semibold' : 'border-border-neutral bg-surface text-marron-fonce hover:bg-surface-alt'" class="px-2 py-1.5 rounded border text-[12px] text-center">Bulanan</button>
                    <button type="button" @click="setMode('change')" :class="mode === 'change' ? 'border-bordeaux bg-bordeaux-soft text-bordeaux font-semibold' : 'border-border-neutral bg-surface text-marron-fonce hover:bg-surface-alt'" class="px-2 py-1.5 rounded border text-[12px] text-center">Perubahan</button>
                </div>

                <!-- Mode Yearly selector -->
                <div x-show="mode === 'yearly'" x-cloak>
                    <label for="select-year" class="block font-label text-[11px] font-semibold text-text-secondary mb-1">Pilih Tahun</label>
                    <select id="select-year" x-model="selectedYear" @change="fetchChoropleth()" class="w-full px-3 py-1.5 rounded bg-surface border border-border-neutral text-[13px] text-marron-fonce">
                        <template x-for="y in availableYearsForType" :key="y.year">
                            <option :value="y.year" x-text="y.is_partial ? `${y.year} (parsial ${y.coverage_label})` : y.year"></option>
                        </template>
                    </select>
                </div>

                <!-- Mode Monthly selector -->
                <div x-show="mode === 'monthly'" x-cloak>
                    <label for="select-period" class="block font-label text-[11px] font-semibold text-text-secondary mb-1">Pilih Bulan</label>
                    <select id="select-period" x-model="selectedPeriod" @change="fetchChoropleth()" class="w-full px-3 py-1.5 rounded bg-surface border border-border-neutral text-[13px] text-marron-fonce">
                        <template x-for="p in availablePeriodsForType" :key="p.period_key">
                            <option :value="p.period_key" x-text="p.label"></option>
                        </template>
                    </select>
                </div>

                <!-- Mode Change selector -->
                <div x-show="mode === 'change'" x-cloak class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="change-start" class="block font-label text-[11px] font-semibold text-text-secondary mb-1">Tahun Awal</label>
                        <select id="change-start" x-model="startYear" @change="fetchChoropleth()" class="w-full px-2 py-1.5 rounded bg-surface border border-border-neutral text-[12px]">
                            <template x-for="y in availableYearsForType" :key="'s'+y.year">
                                <option :value="y.year" x-text="y.year"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label for="change-end" class="block font-label text-[11px] font-semibold text-text-secondary mb-1">Tahun Akhir</label>
                        <select id="change-end" x-model="endYear" @change="fetchChoropleth()" class="w-full px-2 py-1.5 rounded bg-surface border border-border-neutral text-[12px]">
                            <template x-for="y in availableYearsForType" :key="'e'+y.year">
                                <option :value="y.year" x-text="y.year"></option>
                            </template>
                        </select>
                    </div>
                </div>
            </div>

            <!-- 3. Filter Area Sekitar Pelabuhan (5 km) -->
            <div class="border border-border-neutral rounded-md p-3 bg-surface-alt space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="font-label text-[13px] font-semibold text-marron-fonce">Area sekitar pelabuhan</span>
                    <span class="font-mono text-[11px] text-bordeaux">5 km</span>
                </div>

                <div class="space-y-1.5">
                    <label class="flex items-center justify-between px-2.5 py-1.5 rounded bg-surface border cursor-pointer" :class="bufferBasis === 'edge' ? 'border-bordeaux' : 'border-border-neutral'">
                        <span class="flex items-center gap-2 text-[12px] text-marron-fonce">
                            <input type="radio" name="buffer_basis" value="edge" x-model="bufferBasis" @change="fetchChoropleth()" class="text-bordeaux">
                            Sebagian wilayah bersinggungan
                        </span>
                        <span class="font-mono text-[11px] text-bordeaux" x-text="bufferCounts.edge_inside"></span>
                    </label>
                    <label class="flex items-center justify-between px-2.5 py-1.5 rounded bg-surface border cursor-pointer" :class="bufferBasis === 'centroid' ? 'border-bordeaux' : 'border-border-neutral'">
                        <span class="flex items-center gap-2 text-[12px] text-marron-fonce">
                            <input type="radio" name="buffer_basis" value="centroid" x-model="bufferBasis" @change="fetchChoropleth()" class="text-bordeaux">
                            Centroid di dalam buffer
                        </span>
                        <span class="font-mono text-[11px] text-text-secondary" x-text="bufferCounts.centroid_inside"></span>
                    </label>
                </div>

                <div class="grid grid-cols-3 gap-1">
                    <button type="button" @click="bufferGroup = 'all'; fetchChoropleth()" :class="bufferGroup === 'all' ? 'border-bordeaux bg-bordeaux-soft text-bordeaux font-semibold' : 'border-border-neutral bg-surface text-marron-fonce'" class="px-1 py-1 rounded border text-[11px]">Semua</button>
                    <button type="button" @click="bufferGroup = 'inside'; fetchChoropleth()" :class="bufferGroup === 'inside' ? 'border-bordeaux bg-bordeaux-soft text-bordeaux font-semibold' : 'border-border-neutral bg-surface text-marron-fonce'" class="px-1 py-1 rounded border text-[11px]">Di Dalam</button>
                    <button type="button" @click="bufferGroup = 'outside'; fetchChoropleth()" :class="bufferGroup === 'outside' ? 'border-bordeaux bg-bordeaux-soft text-bordeaux font-semibold' : 'border-border-neutral bg-surface text-marron-fonce'" class="px-1 py-1 rounded border text-[11px]">Di Luar</button>
                </div>
            </div>

            <!-- 4. Basemap -->
            <div>
                <span class="block font-label text-[13px] font-semibold text-marron-fonce mb-1.5">Basemap</span>
                <div class="grid grid-cols-3 gap-1.5">
                    <button type="button" @click="setBasemap('osm')" :class="basemap === 'osm' ? 'border-bordeaux bg-bordeaux-soft text-bordeaux font-semibold' : 'border-border-neutral bg-surface text-marron-fonce'" class="px-2 py-1.5 rounded border text-[11px]">Default</button>
                    <button type="button" @click="setBasemap('sat')" :class="basemap === 'sat' ? 'border-bordeaux bg-bordeaux-soft text-bordeaux font-semibold' : 'border-border-neutral bg-surface text-marron-fonce'" class="px-2 py-1.5 rounded border text-[11px]">Satelit</button>
                    <button type="button" @click="setBasemap('terrain')" :class="basemap === 'terrain' ? 'border-bordeaux bg-bordeaux-soft text-bordeaux font-semibold' : 'border-border-neutral bg-surface text-marron-fonce'" class="px-2 py-1.5 rounded border text-[11px]">Terrain</button>
                </div>
            </div>

            <!-- 5. Layer Spasial -->
            <div class="border-t border-border-neutral pt-3 space-y-2.5">
                <span class="block font-label text-[13px] font-semibold text-marron-fonce">Layer Spasial</span>

                <div class="bg-surface-alt rounded p-2.5 space-y-1.5">
                    <label class="flex items-center justify-between cursor-pointer text-[12px] text-marron-fonce">
                        <span class="flex items-center gap-2">
                            <input type="checkbox" x-model="layerVisibility.choropleth" @change="restylChoropleth()" class="rounded text-bordeaux">
                            Choropleth NO₂ (Sentinel-5P)
                        </span>
                        <span class="font-mono text-[11px]" x-text="choroplethOpacity + '%'"></span>
                    </label>
                    <input type="range" min="0" max="100" x-model="choroplethOpacity" @input="restylChoropleth()" aria-label="Opasitas Choropleth NO₂" class="w-full accent-bordeaux h-1.5">
                </div>

                <label class="flex items-center justify-between px-1 cursor-pointer text-[12px] text-marron-fonce">
                    <span class="flex items-center gap-2">
                        <input type="checkbox" x-model="layerVisibility.borders" @change="restylChoropleth()" class="rounded text-bordeaux">
                        Batas kecamatan (BIG)
                    </span>
                    <span class="font-mono text-[11px] text-text-secondary">37</span>
                </label>

                <div class="border border-border-neutral rounded p-2.5 bg-surface space-y-2 text-[12px]">
                    <label class="flex items-center justify-between cursor-pointer">
                        <span class="flex items-center gap-2">
                            <input type="checkbox" x-model="layerVisibility.fasilitas_pelabuhan" @change="toggleOverlay('fasilitas_pelabuhan')" class="rounded text-bordeaux">
                            <span>Poligon pelabuhan <span class="text-[10px] text-text-secondary">(digitasi mandiri)</span></span>
                        </span>
                        <span class="font-mono text-[11px] text-text-secondary">{{ $layers['fasilitas_pelabuhan']->feature_count ?? 15 }}</span>
                    </label>
                    <label class="flex items-center justify-between cursor-pointer">
                        <span class="flex items-center gap-2">
                            <input type="checkbox" x-model="layerVisibility.pelabuhan_buffer5km" @change="toggleOverlay('pelabuhan_buffer5km')" class="rounded text-bordeaux">
                            Buffer pelabuhan 5 km
                        </span>
                        <span class="font-mono text-[11px] text-text-secondary">5 km</span>
                    </label>
                    <label class="flex items-center justify-between cursor-pointer">
                        <span class="flex items-center gap-2">
                            <input type="checkbox" x-model="layerVisibility.kawasan_industri" @change="toggleOverlay('kawasan_industri')" class="rounded text-bordeaux">
                            Kawasan industri (PALAPA)
                        </span>
                        <span class="font-mono text-[11px] text-text-secondary">{{ $layers['kawasan_industri']->feature_count ?? 44 }}</span>
                    </label>
                    <label class="flex items-center justify-between cursor-pointer">
                        <span class="flex items-center gap-2">
                            <input type="checkbox" x-model="layerVisibility.spbu" @change="toggleOverlay('spbu')" class="rounded text-bordeaux">
                            Titik SPBU (OSM)
                        </span>
                        <span class="font-mono text-[11px] text-text-secondary">{{ $layers['spbu']->feature_count ?? 68 }}</span>
                    </label>
                    <label class="flex items-center justify-between cursor-pointer">
                        <span class="flex items-center gap-2">
                            <input type="checkbox" x-model="layerVisibility.jalan_utama" @change="toggleOverlay('jalan_utama')" class="rounded text-bordeaux">
                            Jalan utama (OSM)
                        </span>
                        <span class="font-mono text-[11px] text-text-secondary">{{ number_format($layers['jalan_utama']->feature_count ?? 2385, 0, ',', '.') }}</span>
                    </label>
                    <label class="flex items-center justify-between cursor-pointer pt-1.5 border-t border-border-neutral">
                        <span class="flex items-center gap-2">
                            <input type="checkbox" x-model="layerVisibility.jalan_semua" @change="toggleOverlay('jalan_semua')" class="rounded text-bordeaux">
                            <span>
                                <span class="block text-marron-fonce">Seluruh jaringan jalan</span>
                                <span class="block text-[10px] text-text-secondary">Muat on-demand ({{ number_format($layers['jalan_semua']->feature_count ?? 42333, 0, ',', '.') }} fitur)</span>
                            </span>
                        </span>
                    </label>
                </div>
            </div>
        </div>
    </aside>

    <!-- Area Peta Utama -->
    <main class="flex-1 relative bg-surface-alt flex flex-col min-h-[540px] lg:min-h-[calc(100vh-3.5rem)]">
        <div id="explorer-map" class="flex-1 w-full z-10"></div>

        <!-- Badge Periode, Jenis Data & Satuan -->
        <div class="absolute top-3 left-3 z-20 flex flex-wrap items-center gap-2 max-w-[calc(100%-6rem)] pointer-events-none">
            <div class="bg-surface/95 border border-border-neutral rounded-md px-3 py-1.5 shadow-sm flex items-center gap-2 pointer-events-auto">
                <span x-show="dataType === 'SIMULASI'" x-cloak class="px-2 py-0.5 rounded-full bg-simulasi-bg border border-simulasi-border text-simulasi-text font-label text-[11px] font-semibold">SIMULASI</span>
                <span x-show="dataType === 'OBSERVASI'" class="px-2 py-0.5 rounded-full bg-status-published-bg border border-status-published-border text-status-published-text font-label text-[11px] font-semibold">Observasi</span>
                <span class="font-mono text-[12px] text-marron-fonce" x-text="meta.period_label || 'Memuat...'"></span>
                <span class="text-border-neutral">|</span>
                <span class="font-mono text-[11px] text-text-secondary">µmol/m²</span>
            </div>

            <div x-show="loadingOverlay" x-cloak class="bg-bordeaux text-on-primary rounded-md px-3 py-1.5 shadow-sm font-label text-[11px]">
                Memuat layer spasial...
            </div>
        </div>

        <!-- Peringatan Periode Tidak Tersedia -->
        <div x-show="meta.period_unavailable" x-cloak class="absolute top-14 left-3 z-20 bg-status-review-bg border border-status-review-border text-status-review-text rounded-md px-3 py-2 shadow-sm text-[12px] max-w-md">
            <p class="font-semibold">Periode yang diminta belum tersedia atau telah ditarik.</p>
            <template x-if="meta.available_period_fallback">
                <button type="button" @click="selectedPeriod = meta.available_period_fallback.period_key; fetchChoropleth()" class="mt-1 underline font-semibold">
                    Gunakan periode tersedia: <span x-text="meta.available_period_fallback.label"></span>
                </button>
            </template>
        </div>

        <!-- Kontrol Zoom, Reset Extent & Arah Utara -->
        <div class="absolute top-3 right-3 z-20 flex flex-col gap-2">
            <div class="flex flex-col bg-surface border border-border-neutral rounded shadow-sm overflow-hidden">
                <button type="button" @click="map && map.zoomIn()" aria-label="Perbesar peta" class="w-9 h-9 flex items-center justify-center text-marron-fonce hover:bg-surface-alt border-b border-border-neutral">
                    <i data-lucide="plus" class="w-4 h-4" aria-hidden="true"></i>
                </button>
                <button type="button" @click="map && map.zoomOut()" aria-label="Perkecil peta" class="w-9 h-9 flex items-center justify-center text-marron-fonce hover:bg-surface-alt">
                    <i data-lucide="minus" class="w-4 h-4" aria-hidden="true"></i>
                </button>
            </div>
            <button type="button" @click="resetExtent()" aria-label="Kembali ke seluruh wilayah" title="Reset extent wilayah studi" class="w-9 h-9 bg-surface border border-border-neutral rounded shadow-sm flex items-center justify-center text-marron-fonce hover:bg-surface-alt">
                <i data-lucide="maximize-2" class="w-4 h-4" aria-hidden="true"></i>
            </button>
            <div class="w-9 h-9 bg-surface border border-border-neutral rounded shadow-sm flex flex-col items-center justify-center" aria-label="Arah utara">
                <span class="font-mono text-[10px] font-semibold text-bordeaux leading-none">U</span>
                <i data-lucide="navigation" class="w-3 h-3 text-marron-fonce" aria-hidden="true"></i>
            </div>
        </div>

        <!-- Timeline Slider (HANYA pada mode Bulanan) -->
        <div x-show="mode === 'monthly' && availablePeriodsForType.length > 0"
             x-cloak
             class="absolute bottom-24 lg:bottom-6 left-1/2 -translate-x-1/2 z-20 bg-surface/95 border border-border-neutral rounded-lg px-4 py-2.5 shadow-md w-[min(92%,520px)] flex items-center gap-3">
            <button type="button" @click="togglePlay()" :aria-label="playing ? 'Jeda linimasa' : 'Putar linimasa bulanan'" class="w-8 h-8 rounded bg-bordeaux text-on-primary flex items-center justify-center shrink-0 hover:bg-bordeaux-hover">
                <i x-show="!playing" data-lucide="play" class="w-4 h-4" aria-hidden="true"></i>
                <i x-show="playing" data-lucide="pause" class="w-4 h-4" aria-hidden="true"></i>
            </button>
            <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between text-[11px] mb-1">
                    <span class="font-label font-semibold text-marron-fonce">Linimasa Bulanan</span>
                    <span class="font-mono text-bordeaux font-semibold" x-text="meta.period_label"></span>
                </div>
                <input type="range"
                       min="0"
                       :max="Math.max(0, availablePeriodsForType.length - 1)"
                       x-model.number="timelineIndex"
                       @input="onTimelineSlide()"
                       aria-label="Pilih bulan pada linimasa"
                       class="w-full accent-bordeaux h-1.5">
            </div>
        </div>

        <!-- Legenda Dinamis -->
        <div class="hidden sm:block absolute bottom-4 left-3 z-20 bg-surface/95 border border-border-neutral rounded-md p-3 shadow-sm w-72">
            <div class="flex items-center justify-between gap-2 mb-1.5">
                <span class="font-label text-[12px] font-semibold text-marron-fonce" x-text="mode === 'change' ? 'Perubahan NO₂ (µmol/m²)' : 'Kolom NO₂ (µmol/m²)'"></span>
                <span class="font-mono text-[10px] text-text-secondary">Kelas Tetap</span>
            </div>
            <div class="grid grid-cols-5 gap-1 mb-1">
                <template x-for="(b, idx) in breaks" :key="idx">
                    <div class="flex flex-col items-center">
                        <span class="w-full h-2.5 rounded-sm" :style="`background-color: ${b.color}`"></span>
                        <span class="font-mono text-[9px] text-text-secondary mt-0.5 text-center leading-tight" x-text="b.label"></span>
                    </div>
                </template>
            </div>
            <div class="flex items-center gap-3 pt-1.5 mt-1.5 border-t border-border-neutral text-[10px] text-text-secondary">
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-no-data inline-block"></span> Tidak tersedia</span>
                <span>Sentinel-5P · © OSM</span>
            </div>
        </div>

        <!-- Drawer Profil Wilayah (Kanan) -->
        <aside x-show="selectedProfile !== null"
               x-cloak
               class="absolute top-0 right-0 bottom-0 w-full sm:w-[360px] bg-surface border-l border-border-neutral shadow-xl z-30 flex flex-col overflow-y-auto"
               aria-label="Profil Kecamatan Terpilih">
            <template x-if="selectedProfile">
                <div class="p-4 flex flex-col gap-4">
                    <div class="flex items-start justify-between gap-2 border-b border-border-neutral pb-3">
                        <div>
                            <span class="font-mono text-[11px] text-text-secondary" x-text="selectedProfile.district.code"></span>
                            <h2 class="font-headline text-[22px] leading-tight font-semibold text-marron-fonce" x-text="selectedProfile.district.name"></h2>
                            <p class="font-body text-[13px] text-text-secondary" x-text="selectedProfile.district.regency"></p>
                        </div>
                        <button type="button" @click="closeDrawer()" aria-label="Tutup profil kecamatan" class="w-8 h-8 rounded border border-border-neutral flex items-center justify-center text-marron-fonce hover:bg-surface-alt">
                            <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
                        </button>
                    </div>

                    <!-- Nilai Periode Aktif -->
                    <div class="bg-surface-alt border border-border-neutral rounded-md p-3">
                        <span class="block font-label text-[11px] font-semibold text-text-secondary" x-text="meta.period_label"></span>
                        <div class="flex items-baseline justify-between mt-1">
                            <span class="font-mono text-[24px] font-semibold text-bordeaux" x-text="formatDistrictValue(selectedProfile.district.id)"></span>
                            <span class="font-mono text-[11px] text-text-secondary" x-text="`Rata-rata historis: ${selectedProfile.overall_mean_umol ?? '—'} µmol/m²`"></span>
                        </div>
                    </div>

                    <!-- Grafik Mini Deret Waktu -->
                    <div class="border border-border-neutral rounded-md p-3">
                        <span class="block font-label text-[12px] font-semibold text-marron-fonce mb-2">Deret Waktu Bulanan (µmol/m²)</span>
                        <div class="h-36 relative">
                            <canvas id="drawer-series-chart"></canvas>
                        </div>
                    </div>

                    <!-- Konteks Spasial & Buffer Pelabuhan -->
                    <div class="space-y-2 text-[13px]">
                        <h3 class="font-title text-[14px] font-bold text-marron-fonce">Konteks Wilayah &amp; Infrastruktur</h3>
                        <div class="grid grid-cols-2 gap-2">
                            <div class="bg-page-bg border border-border-neutral rounded p-2">
                                <span class="block text-[11px] text-text-secondary">Luas Wilayah</span>
                                <span class="font-mono font-semibold text-marron-fonce" x-text="`${selectedProfile.district.area_km2} km²`"></span>
                            </div>
                            <div class="bg-page-bg border border-border-neutral rounded p-2">
                                <span class="block text-[11px] text-text-secondary">Kerapatan Jalan</span>
                                <span class="font-mono font-semibold text-marron-fonce" x-text="`${selectedProfile.district.road_density_km_km2} km/km²`"></span>
                            </div>
                            <div class="bg-page-bg border border-border-neutral rounded p-2">
                                <span class="block text-[11px] text-text-secondary">Jumlah SPBU</span>
                                <span class="font-mono font-semibold text-marron-fonce" x-text="selectedProfile.district.spbu_count"></span>
                            </div>
                            <div class="bg-page-bg border border-border-neutral rounded p-2">
                                <span class="block text-[11px] text-text-secondary">Kawasan Industri</span>
                                <span class="font-mono font-semibold text-marron-fonce" x-text="`${selectedProfile.district.industry_ha} ha`"></span>
                            </div>
                        </div>

                        <div class="border border-border-neutral rounded p-2.5 space-y-1 text-[12px]">
                            <div class="flex items-center justify-between">
                                <span class="text-text-secondary">Bersinggungan buffer 5 km pelabuhan:</span>
                                <span class="font-semibold" :class="selectedProfile.district.in_port_buffer_edge ? 'text-bordeaux' : 'text-text-secondary'" x-text="selectedProfile.district.in_port_buffer_edge ? 'Ya' : 'Tidak'"></span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-text-secondary">Centroid di dalam buffer 5 km:</span>
                                <span class="font-semibold" :class="selectedProfile.district.in_port_buffer_centroid ? 'text-bordeaux' : 'text-text-secondary'" x-text="selectedProfile.district.in_port_buffer_centroid ? 'Ya' : 'Tidak'"></span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-text-secondary">Jarak tepi ke pelabuhan:</span>
                                <span class="font-mono" x-text="`${selectedProfile.district.dist_port_edge_km ?? '—'} km`"></span>
                            </div>
                        </div>
                    </div>

                    <a :href="`${routes.trends}?compare=${selectedProfile.district.id}`" class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded bg-bordeaux text-on-primary font-label text-[13px] font-semibold hover:bg-bordeaux-hover">
                        <i data-lucide="line-chart" class="w-4 h-4" aria-hidden="true"></i>
                        <span>Bandingkan di Tren &amp; Data</span>
                    </a>
                </div>
            </template>
        </aside>
    </main>
</div>
@endsection

@push('scripts')
<script>
function mapExplorer(config) {
    return {
        periods: config.periods,
        years: config.years,
        districts: config.districts,
        routes: config.routes,
        sidebarOpen: window.innerWidth >= 1024,
        activePreset: config.initial.preset || 'P2',
        presets: [
            { id: 'P1', title: 'P1: Lokasi Studi & Batas Wilayah' },
            { id: 'P2', title: 'P2: Sebaran Rata-rata NO₂ 2021–2025' },
            { id: 'P3', title: 'P3: Perubahan NO₂ 2025 − 2021' },
            { id: 'P4', title: 'P4: Sumber Potensial (SPBU, Industri, Jalan)' },
            { id: 'P5', title: 'P5: Dinamis Bulanan & Linimasa' },
        ],
        mode: config.initial.mode || 'average',
        dataType: config.initial.data_type || 'OBSERVASI',
        selectedYear: Number(config.initial.year || 2025),
        selectedPeriod: config.initial.period || '',
        startYear: 2021,
        endYear: 2025,
        bufferBasis: 'edge',
        bufferGroup: 'all',
        bufferCounts: { edge_inside: 20, centroid_inside: 12, total: 37 },
        basemap: 'osm',
        layerVisibility: {
            choropleth: true,
            borders: true,
            fasilitas_pelabuhan: true,
            pelabuhan_buffer5km: true,
            kawasan_industri: false,
            spbu: false,
            jalan_utama: false,
            jalan_semua: false,
        },
        choroplethOpacity: 80,
        searchQuery: '',
        meta: {},
        breaks: [],
        choroplethItems: {},
        selectedProfile: null,
        selectedDistrictId: null,
        playing: false,
        playTimer: null,
        timelineIndex: 0,
        loadingOverlay: false,
        map: null,
        tileLayer: null,
        kecamatanLayer: null,
        overlayLayers: {},
        drawerChart: null,

        get availablePeriodsForType() {
            return this.periods.filter(p => p.data_type === this.dataType);
        },
        get availableYearsForType() {
            return this.years.filter(y => y.data_type === this.dataType);
        },
        get filteredDistricts() {
            const q = this.searchQuery.trim().toLowerCase();
            if (!q) return [];
            return this.districts.filter(d => d.name.toLowerCase().includes(q) || d.regency.toLowerCase().includes(q)).slice(0, 10);
        },

        async init() {
            if (!this.selectedPeriod && this.availablePeriodsForType.length > 0) {
                this.selectedPeriod = this.availablePeriodsForType[this.availablePeriodsForType.length - 1].period_key;
            }
            this.syncTimelineIndex();

            this.map = L.map('explorer-map', { zoomControl: false }).setView([-5.58, 105.45], 9);
            L.control.scale({ imperial: false, position: 'bottomright' }).addTo(this.map);
            this.setBasemap('osm');

            await this.loadKecamatanLayer();
            await this.fetchChoropleth();
            await this.toggleOverlay('fasilitas_pelabuhan');
            await this.toggleOverlay('pelabuhan_buffer5km');

            const urlParams = new URLSearchParams(window.location.search);
            const distId = urlParams.get('district');
            if (distId) {
                await this.selectDistrict(Number(distId), true);
            }
        },

        setBasemap(type) {
            this.basemap = type;
            if (this.tileLayer) this.map.removeLayer(this.tileLayer);
            const configs = {
                osm: ['https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', '&copy; OpenStreetMap contributors', 19],
                sat: ['https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', 'Tiles &copy; Esri', 19],
                terrain: ['https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', 'Map data: &copy; OpenStreetMap contributors, SRTM | &copy; OpenTopoMap', 17],
            };
            const [url, attr, maxZoom] = configs[type] || configs.osm;
            this.tileLayer = L.tileLayer(url, { maxZoom, attribution: attr }).addTo(this.map);
        },

        async loadKecamatanLayer() {
            const res = await fetch(`${this.routes.layerBase}/kecamatan`);
            const gj = await res.json();
            this.kecamatanLayer = L.geoJSON(gj, {
                style: () => ({ color: '#FFFFFF', weight: 1.3, fillColor: '#9CA3AF', fillOpacity: 0.75 }),
                onEachFeature: (feature, lyr) => {
                    const id = feature.properties.district_id;
                    lyr.on('click', () => this.selectDistrict(id, false));
                    lyr.bindTooltip('', { sticky: true });
                }
            }).addTo(this.map);
            this.map.fitBounds(this.kecamatanLayer.getBounds(), { padding: [24, 24] });
        },

        resetExtent() {
            if (this.kecamatanLayer) {
                this.map.fitBounds(this.kecamatanLayer.getBounds(), { padding: [24, 24] });
            }
        },

        async fetchChoropleth() {
            const params = new URLSearchParams({
                mode: this.mode,
                data_type: this.dataType,
                year: this.selectedYear,
                period: this.selectedPeriod,
                start_year: this.startYear,
                end_year: this.endYear,
                buffer_basis: this.bufferBasis,
                buffer_group: this.bufferGroup,
            });
            const res = await fetch(`${this.routes.choropleth}?${params.toString()}`);
            const data = await res.json();
            this.meta = data.meta || {};
            this.breaks = data.breaks || [];
            this.bufferCounts = data.buffer_counts || this.bufferCounts;
            this.choroplethItems = data.items || {};
            this.restylChoropleth();
        },

        restylChoropleth() {
            if (!this.kecamatanLayer) return;
            const fillOp = this.layerVisibility.choropleth ? (Number(this.choroplethOpacity) / 100) : 0;
            this.kecamatanLayer.eachLayer((lyr) => {
                const id = lyr.feature.properties.district_id;
                const item = this.choroplethItems[id];
                const isSelected = this.selectedDistrictId === id;
                const dimmed = item && !item.matches_filter;
                lyr.setStyle({
                    color: isSelected ? '#16131F' : (this.layerVisibility.borders ? '#FFFFFF' : 'transparent'),
                    weight: isSelected ? 2.8 : (this.layerVisibility.borders ? 1.2 : 0),
                    fillColor: item ? item.color : '#9CA3AF',
                    fillOpacity: dimmed ? 0.12 : fillOp,
                });
                const valTxt = this.formatDistrictValue(id);
                lyr.setTooltipContent(`<strong>${lyr.feature.properties.name}</strong><br>${lyr.feature.properties.regency}<br><span style="font-family:IBM Plex Mono,monospace">${valTxt}</span>`);
            });
        },

        formatDistrictValue(id) {
            const item = this.choroplethItems[id];
            if (!item || item.value_umol === null || item.value_umol === undefined) return 'Tidak tersedia';
            const prefix = this.mode === 'change' && item.value_umol > 0 ? '+' : '';
            return `${prefix}${Number(item.value_umol).toFixed(2).replace('.', ',')} µmol/m²`;
        },

        async toggleOverlay(slug) {
            const visible = this.layerVisibility[slug];
            if (!visible) {
                if (this.overlayLayers[slug]) {
                    this.map.removeLayer(this.overlayLayers[slug]);
                }
                return;
            }
            if (this.overlayLayers[slug]) {
                this.overlayLayers[slug].addTo(this.map);
                return;
            }
            this.loadingOverlay = true;
            try {
                const res = await fetch(`${this.routes.layerBase}/${slug}`);
                const gj = await res.json();
                const layer = L.geoJSON(gj, {
                    pointToLayer: (feat, latlng) => L.circleMarker(latlng, {
                        radius: 5,
                        fillColor: '#16131F',
                        color: '#FFFFFF',
                        weight: 1.5,
                        fillOpacity: 0.9,
                    }),
                    style: () => {
                        if (slug === 'fasilitas_pelabuhan') return { color: '#16131F', weight: 2, fillColor: '#16131F', fillOpacity: 0.55 };
                        if (slug === 'pelabuhan_buffer5km') return { color: '#16131F', weight: 1.5, dashArray: '5 4', fillColor: '#16131F', fillOpacity: 0.08 };
                        if (slug === 'kawasan_industri') return { color: '#853F56', weight: 1.5, fillColor: '#C1A0AC', fillOpacity: 0.45 };
                        if (slug === 'jalan_utama') return { color: '#4A3F4B', weight: 1.6, opacity: 0.75 };
                        return { color: '#806C79', weight: 0.8, opacity: 0.55 };
                    },
                    onEachFeature: (feat, lyr) => {
                        const label = feat.properties?._name || feat.properties?.nama || feat.properties?.NAMOBJ || feat.properties?.name || slug;
                        if (label && slug !== 'jalan_semua') {
                            lyr.bindPopup(`<strong>${label}</strong>`);
                        }
                    }
                });
                this.overlayLayers[slug] = layer;
                layer.addTo(this.map);
            } finally {
                this.loadingOverlay = false;
            }
        },

        setMode(newMode) {
            this.stopPlay();
            this.mode = newMode;
            if (newMode === 'monthly' && !this.selectedPeriod && this.availablePeriodsForType.length > 0) {
                this.selectedPeriod = this.availablePeriodsForType[this.availablePeriodsForType.length - 1].period_key;
            }
            this.syncTimelineIndex();
            this.fetchChoropleth();
        },

        onDataTypeChange() {
            this.stopPlay();
            if (this.availablePeriodsForType.length > 0) {
                this.selectedPeriod = this.availablePeriodsForType[this.availablePeriodsForType.length - 1].period_key;
            }
            if (this.availableYearsForType.length > 0) {
                this.selectedYear = this.availableYearsForType[this.availableYearsForType.length - 1].year;
            }
            this.syncTimelineIndex();
            this.fetchChoropleth();
        },

        syncTimelineIndex() {
            const idx = this.availablePeriodsForType.findIndex(p => p.period_key === this.selectedPeriod);
            this.timelineIndex = idx >= 0 ? idx : 0;
        },

        onTimelineSlide() {
            const item = this.availablePeriodsForType[this.timelineIndex];
            if (item) {
                this.selectedPeriod = item.period_key;
                this.fetchChoropleth();
            }
        },

        togglePlay() {
            if (this.playing) {
                this.stopPlay();
                return;
            }
            this.playing = true;
            this.playTimer = setInterval(() => {
                if (this.availablePeriodsForType.length === 0) return;
                this.timelineIndex = (this.timelineIndex + 1) % this.availablePeriodsForType.length;
                this.onTimelineSlide();
            }, 900);
        },

        stopPlay() {
            this.playing = false;
            if (this.playTimer) {
                clearInterval(this.playTimer);
                this.playTimer = null;
            }
        },

        async applyPreset(id) {
            this.activePreset = id;
            this.stopPlay();
            if (id === 'P1') {
                this.layerVisibility.choropleth = false;
                this.layerVisibility.fasilitas_pelabuhan = true;
                this.layerVisibility.jalan_utama = true;
                this.mode = 'average';
            } else if (id === 'P2') {
                this.layerVisibility.choropleth = true;
                this.layerVisibility.fasilitas_pelabuhan = true;
                this.layerVisibility.pelabuhan_buffer5km = true;
                this.mode = 'average';
            } else if (id === 'P3') {
                this.layerVisibility.choropleth = true;
                this.mode = 'change';
            } else if (id === 'P4') {
                this.layerVisibility.choropleth = true;
                this.layerVisibility.fasilitas_pelabuhan = true;
                this.layerVisibility.pelabuhan_buffer5km = true;
                this.layerVisibility.kawasan_industri = true;
                this.layerVisibility.spbu = true;
                this.layerVisibility.jalan_utama = true;
                this.mode = 'average';
            } else if (id === 'P5') {
                this.layerVisibility.choropleth = true;
                this.mode = 'monthly';
            }
            await this.fetchChoropleth();
            for (const slug of ['fasilitas_pelabuhan', 'pelabuhan_buffer5km', 'kawasan_industri', 'spbu', 'jalan_utama']) {
                await this.toggleOverlay(slug);
            }
        },

        async selectDistrict(id, zoomTo) {
            this.selectedDistrictId = id;
            this.searchQuery = '';
            this.restylChoropleth();

            if (zoomTo && this.kecamatanLayer) {
                this.kecamatanLayer.eachLayer((lyr) => {
                    if (lyr.feature.properties.district_id === id) {
                        this.map.fitBounds(lyr.getBounds(), { padding: [40, 40], maxZoom: 12 });
                    }
                });
            }

            const res = await fetch(`${this.routes.districtBase}/${id}?data_type=${this.dataType}`);
            this.selectedProfile = await res.json();
            this.$nextTick(() => {
                window.renderLucideIcons();
                this.renderDrawerChart();
            });
        },

        closeDrawer() {
            this.selectedProfile = null;
            this.selectedDistrictId = null;
            this.restylChoropleth();
        },

        renderDrawerChart() {
            const canvas = document.getElementById('drawer-series-chart');
            if (!canvas || !this.selectedProfile || !window.Chart) return;
            if (this.drawerChart) this.drawerChart.destroy();
            const monthly = this.selectedProfile.monthly || [];
            this.drawerChart = new Chart(canvas, {
                type: 'line',
                data: {
                    labels: monthly.map(m => m.period_key),
                    datasets: [{
                        label: 'µmol/m²',
                        data: monthly.map(m => m.value_umol),
                        borderColor: '#16131F',
                        backgroundColor: 'rgba(240,217,228,0.45)',
                        borderWidth: 1.8,
                        pointRadius: 0,
                        fill: true,
                        spanGaps: false,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { ticks: { maxTicksLimit: 6, font: { family: 'IBM Plex Mono', size: 10 } } },
                        y: { ticks: { font: { family: 'IBM Plex Mono', size: 10 } } }
                    }
                }
            });
        }
    };
}
</script>
@endpush
