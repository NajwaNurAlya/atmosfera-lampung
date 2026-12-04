@extends('layouts.public')

@section('title', 'ATMOSFERA LAMPUNG — Tentang Platform & Metode')

@section('content')
<div class="max-w-[1360px] w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-10">
    <!-- Header Editorial -->
    <section class="max-w-3xl space-y-3 border-b border-border-neutral pb-6">
        <span class="font-label text-[12px] font-semibold text-bordeaux uppercase tracking-wider">Metodologi &amp; Sumber Data</span>
        <h1 class="font-headline text-[30px] sm:text-[40px] leading-tight font-semibold text-marron-fonce">
            Tentang Platform ATMOSFERA LAMPUNG
        </h1>
        <p class="font-body text-[16px] leading-[26px] text-marron-fonce">
            ATMOSFERA LAMPUNG adalah portal eksplorasi spasial-temporal kolom NO₂ troposferik di 37 kecamatan Kota Bandar Lampung dan Kabupaten Lampung Selatan untuk mendukung eksplorasi wilayah dan pemilihan lokasi pemantauan lingkungan lanjutan.
        </p>
    </section>

    <!-- Batasan Interpretasi Ilmiah -->
    <section class="bg-status-review-bg border border-status-review-border rounded-lg p-5 space-y-2">
        <h2 class="font-title text-[16px] font-bold text-status-review-text">Batasan &amp; Kejujuran Metodologis</h2>
        <ul class="list-disc pl-5 space-y-1 text-[14px] text-marron-fonce">
            <li>Nilai pada portal ini adalah <strong>kolom NO₂ troposferik satelit</strong> (mol/m² ditampilkan sebagai µmol/m²), <strong>bukan</strong> konsentrasi NO₂ permukaan (µg/m³).</li>
            <li>Portal ini <strong>bukan</strong> sistem peringatan kesehatan real-time dan tidak menggunakan label status kesehatan seperti “Aman” atau “Berbahaya”.</li>
            <li>Kedekatan geografis terhadap jalan, SPBU, kawasan industri, atau pelabuhan merupakan konteks spasial dan <strong>tidak membuktikan hubungan kausal emisi</strong>.</li>
            <li>Ringkasan uji statistik dasar di bawah ini memiliki cakupan tetap <strong>2021–2025</strong> dan tidak otomatis dihitung ulang ketika periode simulasi atau periode baru ditambahkan.</li>
        </ul>
    </section>

    <!-- Sumber Data Spasial -->
    <section class="space-y-4">
        <h2 class="font-headline text-[24px] font-semibold text-marron-fonce">Sumber Data &amp; Inventaris Layer</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div class="bg-surface border border-border-neutral rounded-md p-4">
                <span class="font-label text-[11px] font-semibold text-bordeaux uppercase">Data Atmosfer</span>
                <h3 class="font-title text-[15px] font-bold text-marron-fonce mt-1">Copernicus Sentinel-5P OFFL L3</h3>
                <p class="text-[13px] text-text-secondary mt-1">Diekstrak melalui Google Earth Engine dalam satuan kanonik mol/m² (resolusi piksel ~5,5 × 3,5 km).</p>
            </div>
            <div class="bg-surface border border-border-neutral rounded-md p-4">
                <span class="font-label text-[11px] font-semibold text-bordeaux uppercase">Batas Administrasi</span>
                <h3 class="font-title text-[15px] font-bold text-marron-fonce mt-1">Badan Informasi Geospasial (BIG)</h3>
                <p class="text-[13px] text-text-secondary mt-1">37 kecamatan di Kota Bandar Lampung (20) dan Kab. Lampung Selatan (17), termasuk pembedaan Rajabasa (KBL) dan Raja Basa (LSL).</p>
            </div>
            @foreach($layers as $layer)
            <div class="bg-surface border border-border-neutral rounded-md p-4">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-label text-[11px] font-semibold text-bordeaux uppercase">{{ $layer->category }}</span>
                    @if($layer->is_self_digitized)
                        <span class="px-2 py-0.5 rounded-full bg-bordeaux-soft text-bordeaux font-label text-[10px] font-semibold">Digitasi Mandiri</span>
                    @endif
                </div>
                <h3 class="font-title text-[15px] font-bold text-marron-fonce mt-1">{{ $layer->name }}</h3>
                <p class="text-[13px] text-text-secondary mt-1">
                    Sumber: {{ $layer->source_name }} · <span class="font-mono">{{ number_format($layer->feature_count, 0, ',', '.') }}</span> fitur ({{ $layer->crs }}).
                </p>
            </div>
            @endforeach
        </div>
    </section>

    <!-- Statistik Dasar Penelitian (Cakupan 2021-2025) -->
    <section class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-headline text-[24px] font-semibold text-marron-fonce">Ringkasan Statistik Dasar (Cakupan 2021–2025)</h2>
            @if($moransI)
                <span class="px-3 py-1 rounded-full bg-surface-alt border border-border-neutral font-mono text-[12px] text-marron-fonce">
                    Moran's I = {{ $moransI->payload['morans_i'] ?? '0.608' }} (p = {{ $moransI->payload['p_permutation'] ?? '0.0001' }})
                </span>
            @endif
        </div>

        @if($spearman)
        <div class="bg-surface border border-border-neutral rounded-lg shadow-sm overflow-hidden">
            <div class="px-5 py-3 bg-surface-alt border-b border-border-neutral flex items-center justify-between">
                <h3 class="font-title text-[15px] font-bold text-marron-fonce">{{ $spearman->title }}</h3>
                <span class="font-mono text-[11px] text-text-secondary">Cakupan: {{ $spearman->coverage_label }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-[13px] border-collapse">
                    <thead class="border-b border-border-neutral bg-page-bg font-label text-[12px]">
                        <tr>
                            <th class="px-4 py-2.5">Variabel Spasial</th>
                            <th class="px-4 py-2.5 text-right">n</th>
                            <th class="px-4 py-2.5 text-right">Spearman ρ</th>
                            <th class="px-4 py-2.5 text-right">p-value</th>
                            <th class="px-4 py-2.5 text-right">p-Holm (α = 0,05)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-neutral">
                        @foreach($spearman->payload as $row)
                        <tr>
                            <td class="px-4 py-2 text-marron-fonce">{{ $row['variabel'] ?? '' }}</td>
                            <td class="px-4 py-2 text-right font-mono">{{ $row['n'] ?? '' }}</td>
                            <td class="px-4 py-2 text-right font-mono">{{ isset($row['rho']) ? number_format((float)$row['rho'], 3, ',', '.') : '' }}</td>
                            <td class="px-4 py-2 text-right font-mono">{{ isset($row['p']) ? number_format((float)$row['p'], 4, ',', '.') : '' }}</td>
                            <td class="px-4 py-2 text-right font-mono">{{ isset($row['p_Holm']) ? number_format((float)$row['p_Holm'], 4, ',', '.') : '' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="px-5 py-3 text-[12px] text-text-secondary border-t border-border-neutral">{{ $spearman->methodology_note }}</p>
        </div>
        @endif

        @if($mannWhitney)
        <div class="bg-surface border border-border-neutral rounded-lg shadow-sm overflow-hidden">
            <div class="px-5 py-3 bg-surface-alt border-b border-border-neutral flex items-center justify-between">
                <h3 class="font-title text-[15px] font-bold text-marron-fonce">{{ $mannWhitney->title }}</h3>
                <span class="font-mono text-[11px] text-text-secondary">Cakupan: {{ $mannWhitney->coverage_label }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-[13px] border-collapse">
                    <thead class="border-b border-border-neutral bg-page-bg font-label text-[12px]">
                        <tr>
                            <th class="px-4 py-2.5">Perbandingan Kelompok</th>
                            <th class="px-4 py-2.5 text-right">n Dalam</th>
                            <th class="px-4 py-2.5 text-right">n Luar</th>
                            <th class="px-4 py-2.5 text-right">Median Dalam</th>
                            <th class="px-4 py-2.5 text-right">Median Luar</th>
                            <th class="px-4 py-2.5 text-right">p (dua arah)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-neutral">
                        @foreach($mannWhitney->payload as $row)
                        <tr>
                            <td class="px-4 py-2 text-marron-fonce">{{ $row['perbandingan'] ?? '' }}</td>
                            <td class="px-4 py-2 text-right font-mono">{{ $row['n_dalam'] ?? '' }}</td>
                            <td class="px-4 py-2 text-right font-mono">{{ $row['n_luar'] ?? '' }}</td>
                            <td class="px-4 py-2 text-right font-mono">{{ isset($row['median_dalam']) ? number_format((float)$row['median_dalam'], 2, ',', '.') : '' }}</td>
                            <td class="px-4 py-2 text-right font-mono">{{ isset($row['median_luar']) ? number_format((float)$row['median_luar'], 2, ',', '.') : '' }}</td>
                            <td class="px-4 py-2 text-right font-mono">{{ isset($row['p_dua_arah']) ? number_format((float)$row['p_dua_arah'], 4, ',', '.') : '' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="px-5 py-3 text-[12px] text-text-secondary border-t border-border-neutral">{{ $mannWhitney->methodology_note }}</p>
        </div>
        @endif
    </section>
</div>
@endsection
