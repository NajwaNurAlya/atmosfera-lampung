@extends('layouts.public')

@section('title', 'ATMOSFERA LAMPUNG — Tren & Data')

@section('content')
<div class="max-w-[1360px] w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8"
     x-data="trendsExplorer(@js([
         'years' => $years,
         'districts' => $districts,
         'initial' => $initialFilters,
         'routes' => [
             'trends' => route('api.trends'),
             'csv' => route('api.export.csv'),
         ],
     ]))">

    <!-- Header Halaman -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 border-b border-border-neutral pb-6">
        <div>
            <span class="font-label text-[12px] font-semibold text-bordeaux uppercase tracking-wider">Eksplorasi Statistik &amp; Unduhan</span>
            <h1 class="font-headline text-[28px] sm:text-[34px] leading-tight font-semibold text-marron-fonce mt-1">
                Tren &amp; Data Kolom NO₂
            </h1>
            <p class="font-body text-[15px] text-text-secondary mt-1 max-w-2xl">
                Bandingkan dinamika bulanan, tahunan, dan rata-rata antarwilayah. Seluruh grafik, tabel, dan ekspor CSV menggunakan filter yang sama.
            </p>
        </div>
        <a :href="csvUrl()" class="inline-flex items-center gap-2 px-4 py-2.5 rounded bg-bordeaux text-on-primary font-label text-[13px] font-semibold hover:bg-bordeaux-hover transition-colors self-start md:self-auto shrink-0">
            <i data-lucide="download" class="w-4 h-4" aria-hidden="true"></i>
            <span>Unduh CSV</span>
        </a>
    </div>

    <!-- Filter Konsisten -->
    <section class="bg-surface border border-border-neutral rounded-lg p-4 sm:p-5 shadow-sm space-y-4" aria-label="Filter Data">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div>
                <label for="f-datatype" class="block font-label text-[11px] font-semibold text-text-secondary mb-1">Jenis Data</label>
                <select id="f-datatype" x-model="filters.data_type" @change="onFilterChange(true)" class="w-full rounded border-border-neutral text-[13px]">
                    <option value="OBSERVASI">Observasi</option>
                    <option value="SIMULASI">SIMULASI</option>
                </select>
            </div>
            <div>
                <label for="f-level" class="block font-label text-[11px] font-semibold text-text-secondary mb-1">Tingkat Agregasi</label>
                <select id="f-level" x-model="filters.level" @change="onFilterChange(true)" class="w-full rounded border-border-neutral text-[13px]">
                    <option value="average">Rata-rata Periode (1 baris/kec.)</option>
                    <option value="yearly">Tahunan (kec. × tahun)</option>
                    <option value="monthly">Bulanan (kec. × bulan)</option>
                </select>
            </div>
            <div>
                <label for="f-regency" class="block font-label text-[11px] font-semibold text-text-secondary mb-1">Kabupaten/Kota</label>
                <select id="f-regency" x-model="filters.regency" @change="onFilterChange(true)" class="w-full rounded border-border-neutral text-[13px]">
                    <option value="all">Semua Wilayah (37)</option>
                    <option value="Kota Bandar Lampung">Kota Bandar Lampung (20)</option>
                    <option value="Lampung Selatan">Kab. Lampung Selatan (17)</option>
                </select>
            </div>
            <div>
                <label for="f-yfrom" class="block font-label text-[11px] font-semibold text-text-secondary mb-1">Dari Tahun</label>
                <input id="f-yfrom" type="number" min="2020" max="2035" x-model.number="filters.year_from" @change="onFilterChange(true)" class="w-full rounded border-border-neutral text-[13px] font-mono">
            </div>
            <div>
                <label for="f-yto" class="block font-label text-[11px] font-semibold text-text-secondary mb-1">Sampai Tahun</label>
                <input id="f-yto" type="number" min="2020" max="2035" x-model.number="filters.year_to" @change="onFilterChange(true)" class="w-full rounded border-border-neutral text-[13px] font-mono">
            </div>
            <div>
                <label for="f-search" class="block font-label text-[11px] font-semibold text-text-secondary mb-1">Cari Kecamatan</label>
                <input id="f-search" type="search" x-model="filters.search" @input.debounce.350ms="onFilterChange(true)" placeholder="Nama kecamatan..." class="w-full rounded border-border-neutral text-[13px]">
            </div>
        </div>

        <div x-show="filters.data_type === 'SIMULASI'" x-cloak class="px-3 py-2 rounded bg-simulasi-bg border border-simulasi-border text-simulasi-text text-[12px] flex items-center gap-2">
            <span class="font-label font-bold">SIMULASI</span>
            <span>Anda sedang melihat data simulasi terpisah. Data simulasi tidak dicampurkan ke ringkasan observasi.</span>
        </div>
    </section>

    <!-- Perbandingan Wilayah (Maks 3 Kecamatan + Agregat Opsional) -->
    <section class="bg-surface border border-border-neutral rounded-lg p-5 shadow-sm space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h2 class="font-title text-[18px] font-bold text-marron-fonce">Perbandingan Deret Waktu (Maks. 3 Kecamatan)</h2>
                <p class="text-[13px] text-text-secondary">Pilih hingga 3 kecamatan untuk membandingkan tren bulanan (µmol/m²).</p>
            </div>
            <label class="inline-flex items-center gap-2 text-[13px] text-marron-fonce cursor-pointer">
                <input type="checkbox" x-model="includeAggregate" @change="fetchData()" class="rounded text-bordeaux">
                Tampilkan Agregat Seluruh Wilayah sebagai pembanding
            </label>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <select @change="addCompare($event.target.value); $event.target.value=''" aria-label="Tambah kecamatan pembanding" class="rounded border-border-neutral text-[13px] min-w-[240px]">
                <option value="">+ Pilih kecamatan pembanding...</option>
                <template x-for="d in districts" :key="d.id">
                    <option :value="d.id" :disabled="compareIds.includes(d.id) || compareIds.length >= 3" x-text="`${d.name} (${d.regency})`"></option>
                </template>
            </select>

            <template x-for="cid in compareIds" :key="'chip'+cid">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-bordeaux-soft border border-decanting text-bordeaux text-[12px] font-semibold">
                    <span x-text="districtName(cid)"></span>
                    <button type="button" @click="removeCompare(cid)" aria-label="Hapus pembanding" class="hover:text-destructive">×</button>
                </span>
            </template>
        </div>

        <div class="h-[260px] relative">
            <canvas id="trends-compare-chart"></canvas>
        </div>
    </section>

    <!-- Grafik Tahunan & Klimatologi Bulanan -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-surface border border-border-neutral rounded-lg p-5 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h2 class="font-title text-[16px] font-bold text-marron-fonce">Rata-rata Tahunan</h2>
                    <p class="text-[12px] text-text-secondary">Tahun parsial ditandai cakupan bulannya (&lt;12 bln).</p>
                </div>
                <span class="font-mono text-[11px] text-text-secondary">µmol/m²</span>
            </div>
            <div class="h-[220px] relative">
                <canvas id="trends-annual-chart"></canvas>
            </div>
        </section>

        <section class="bg-surface border border-border-neutral rounded-lg p-5 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h2 class="font-title text-[16px] font-bold text-marron-fonce">Pola Bulanan Kalender (Jan–Des)</h2>
                    <p class="text-[12px] text-text-secondary" x-text="`Agregasi rentang ${filters.year_from}–${filters.year_to} (${filters.data_type})`"></p>
                </div>
                <span class="font-mono text-[11px] text-text-secondary">µmol/m²</span>
            </div>
            <div class="h-[220px] relative">
                <canvas id="trends-climatology-chart"></canvas>
            </div>
        </section>
    </div>

    <!-- Tabel Data -->
    <section class="bg-surface border border-border-neutral rounded-lg shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-border-neutral flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-title text-[18px] font-bold text-marron-fonce">Tabel Data Terpublikasi</h2>
                <p class="text-[12px] text-text-secondary">
                    Menampilkan <span class="font-mono font-semibold text-marron-fonce" x-text="table.total"></span> baris sesuai tingkat agregasi
                    (<span x-text="filters.level === 'monthly' ? 'wilayah × bulan' : (filters.level === 'yearly' ? 'wilayah × tahun' : '1 baris per wilayah')"></span>).
                </p>
            </div>
            <div class="flex items-center gap-2 text-[12px]">
                <span class="text-text-secondary">Urutkan:</span>
                <select x-model="sortBy" @change="fetchData()" class="rounded border-border-neutral text-[12px] py-1">
                    <option value="value_umol">Nilai NO₂</option>
                    <option value="name">Nama Kecamatan</option>
                    <option value="regency">Kabupaten/Kota</option>
                </select>
                <button type="button" @click="sortDir = sortDir === 'desc' ? 'asc' : 'desc'; fetchData()" class="px-2.5 py-1 rounded border border-border-neutral bg-surface-alt font-mono text-[11px]">
                    <span x-text="sortDir === 'desc' ? '↓ Desc' : '↑ Asc'"></span>
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-[13px]">
                <thead class="bg-surface-alt border-b border-border-neutral text-marron-fonce font-label text-[12px]">
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Kecamatan</th>
                        <th class="px-4 py-3">Kabupaten/Kota</th>
                        <th class="px-4 py-3" x-show="filters.level !== 'average'">Periode</th>
                        <th class="px-4 py-3 text-right">Kolom NO₂ (µmol/m²)</th>
                        <th class="px-4 py-3 text-right" x-show="filters.level === 'average'">SPBU</th>
                        <th class="px-4 py-3 text-right" x-show="filters.level === 'average'">Kerapatan Jalan</th>
                        <th class="px-4 py-3 text-right">Cakupan / Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-neutral">
                    <template x-for="(row, i) in table.rows" :key="i">
                        <tr class="hover:bg-page-bg">
                            <td class="px-4 py-2.5 font-mono text-[11px] text-text-secondary" x-text="row.code"></td>
                            <td class="px-4 py-2.5 font-semibold text-marron-fonce" x-text="row.name"></td>
                            <td class="px-4 py-2.5 text-text-secondary" x-text="row.regency"></td>
                            <td class="px-4 py-2.5 font-mono text-[12px]" x-show="filters.level !== 'average'" x-text="row.period_key || row.year"></td>
                            <td class="px-4 py-2.5 text-right font-mono font-semibold" :class="row.value_umol === null ? 'text-text-secondary' : 'text-bordeaux'" x-text="row.value_umol === null ? 'Tidak tersedia' : Number(row.value_umol).toFixed(2).replace('.', ',')"></td>
                            <td class="px-4 py-2.5 text-right font-mono" x-show="filters.level === 'average'" x-text="row.spbu_count ?? '—'"></td>
                            <td class="px-4 py-2.5 text-right font-mono" x-show="filters.level === 'average'" x-text="row.road_density_km_km2 !== undefined ? Number(row.road_density_km_km2).toFixed(2) : '—'"></td>
                            <td class="px-4 py-2.5 text-right text-[11px] text-text-secondary font-mono">
                                <span x-show="filters.level === 'monthly'" x-text="row.unavailable_reason || (row.is_negative ? 'Negatif dipertahankan' : 'Valid')"></span>
                                <span x-show="filters.level === 'yearly'" x-text="`${row.valid_months}/${row.total_months} bln`"></span>
                                <span x-show="filters.level === 'average'" x-text="`${row.valid_months} bln`"></span>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="table.rows.length === 0">
                        <td colspan="8" class="px-4 py-8 text-center text-text-secondary">
                            Tidak ada data terpublikasi yang sesuai dengan filter saat ini.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="px-5 py-3 border-t border-border-neutral bg-surface-alt flex items-center justify-between text-[12px]">
            <span class="font-mono text-text-secondary">Halaman <span x-text="table.current_page"></span> dari <span x-text="table.last_page"></span></span>
            <div class="flex items-center gap-2">
                <button type="button" :disabled="page <= 1" @click="page--; fetchData()" class="px-3 py-1 rounded border border-border-neutral bg-surface disabled:opacity-40">Sebelumnya</button>
                <button type="button" :disabled="page >= table.last_page" @click="page++; fetchData()" class="px-3 py-1 rounded border border-border-neutral bg-surface disabled:opacity-40">Berikutnya</button>
            </div>
        </div>
    </section>

    <!-- Catatan Metodologi Agregasi -->
    <section class="bg-surface-alt border border-border-neutral rounded-lg p-4 text-[13px] text-marron-fonce">
        <p class="font-semibold mb-1">Metode Agregasi &amp; Perlakuan Data Kosong</p>
        <p class="text-text-secondary leading-relaxed">
            Nilai kolom NO₂ disimpan dalam satuan kanonik <code class="font-mono">mol/m²</code> dan ditampilkan dalam <code class="font-mono">µmol/m²</code> (<code class="font-mono">× 10⁶</code>).
            Nilai kosong (<code class="font-mono">null</code>) diperlakukan sebagai tidak tersedia dan tidak dikonversi menjadi nol dalam perhitungan rata-rata. Nilai negatif dari produk satelit Sentinel-5P tetap dipertahankan.
        </p>
    </section>
</div>
@endsection

@push('scripts')
<script>
function trendsExplorer(config) {
    return {
        districts: config.districts,
        routes: config.routes,
        filters: { ...config.initial, search: '' },
        compareIds: [],
        includeAggregate: true,
        sortBy: 'value_umol',
        sortDir: 'desc',
        page: 1,
        table: { total: 0, current_page: 1, last_page: 1, rows: [] },
        charts: { compare: null, annual: null, climatology: null },

        async init() {
            const p = new URLSearchParams(window.location.search).get('compare');
            if (p) this.compareIds = [Number(p)];
            await this.fetchData();
        },

        onFilterChange(resetPage) {
            if (resetPage) this.page = 1;
            this.fetchData();
        },

        addCompare(idStr) {
            const id = Number(idStr);
            if (!id || this.compareIds.includes(id) || this.compareIds.length >= 3) return;
            this.compareIds.push(id);
            this.fetchData();
        },

        removeCompare(id) {
            this.compareIds = this.compareIds.filter(x => x !== id);
            this.fetchData();
        },

        districtName(id) {
            const d = this.districts.find(x => x.id === id);
            return d ? `${d.name} (${d.regency})` : `#${id}`;
        },

        csvUrl() {
            const p = new URLSearchParams({
                level: this.filters.level,
                data_type: this.filters.data_type,
                regency: this.filters.regency,
                year_from: this.filters.year_from,
                year_to: this.filters.year_to,
                search: this.filters.search,
            });
            return `${this.routes.csv}?${p.toString()}`;
        },

        async fetchData() {
            const p = new URLSearchParams({
                level: this.filters.level,
                data_type: this.filters.data_type,
                regency: this.filters.regency,
                year_from: this.filters.year_from,
                year_to: this.filters.year_to,
                search: this.filters.search,
                include_aggregate: this.includeAggregate ? '1' : '0',
                sort_by: this.sortBy,
                sort_dir: this.sortDir,
                page: this.page,
                per_page: 15,
            });
            this.compareIds.forEach(id => p.append('compare_ids[]', id));

            const res = await fetch(`${this.routes.trends}?${p.toString()}`);
            const data = await res.json();
            this.table = data.table;
            this.renderCharts(data);
        },

        renderCharts(data) {
            if (!window.Chart) return;
            const palette = ['#16131F', '#853F56', '#2563EB', '#D97706'];

            // 1. Compare chart
            const cEl = document.getElementById('trends-compare-chart');
            if (cEl) {
                if (this.charts.compare) this.charts.compare.destroy();
                const series = data.comparison || [];
                const labels = Array.from(new Set(series.flatMap(s => Object.keys(s.data || {})))).sort();
                this.charts.compare = new Chart(cEl, {
                    type: 'line',
                    data: {
                        labels,
                        datasets: series.map((s, idx) => ({
                            label: s.label,
                            data: labels.map(k => s.data[k] ?? null),
                            borderColor: s.is_aggregate ? '#806C79' : palette[idx % palette.length],
                            borderDash: s.is_aggregate ? [5, 4] : [],
                            borderWidth: s.is_aggregate ? 2 : 2.2,
                            pointRadius: 1.5,
                            spanGaps: false,
                        }))
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: { ticks: { maxTicksLimit: 12, font: { family: 'IBM Plex Mono', size: 10 } } },
                            y: { ticks: { font: { family: 'IBM Plex Mono', size: 11 } } }
                        }
                    }
                });
            }

            // 2. Annual chart
            const aEl = document.getElementById('trends-annual-chart');
            if (aEl) {
                if (this.charts.annual) this.charts.annual.destroy();
                const ann = data.annual_summary || [];
                this.charts.annual = new Chart(aEl, {
                    type: 'bar',
                    data: {
                        labels: ann.map(r => r.is_partial ? `${r.year} (${r.months_count}/12)` : `${r.year}`),
                        datasets: [{
                            label: 'Rata-rata (µmol/m²)',
                            data: ann.map(r => r.mean_umol),
                            backgroundColor: ann.map(r => r.is_partial ? '#F0D9E4' : '#4A3F4B'),
                            borderColor: '#16131F',
                            borderWidth: 1,
                            borderRadius: 4,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            y: { ticks: { font: { family: 'IBM Plex Mono', size: 11 } } },
                            x: { ticks: { font: { family: 'IBM Plex Mono', size: 11 } } }
                        }
                    }
                });
            }

            // 3. Climatology chart
            const mEl = document.getElementById('trends-climatology-chart');
            if (mEl) {
                if (this.charts.climatology) this.charts.climatology.destroy();
                const mNames = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
                const clim = data.climatology || [];
                this.charts.climatology = new Chart(mEl, {
                    type: 'line',
                    data: {
                        labels: clim.map(r => mNames[r.month - 1] || r.month),
                        datasets: [{
                            label: 'Rata-rata Bulanan (µmol/m²)',
                            data: clim.map(r => r.mean_umol),
                            borderColor: '#853F56',
                            backgroundColor: 'rgba(240, 217, 228, 0.5)',
                            fill: true,
                            borderWidth: 2,
                            tension: 0.25,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            y: { ticks: { font: { family: 'IBM Plex Mono', size: 11 } } },
                            x: { ticks: { font: { family: 'IBM Plex Mono', size: 11 } } }
                        }
                    }
                });
            }
        }
    };
}
</script>
@endpush
