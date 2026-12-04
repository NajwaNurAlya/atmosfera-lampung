@extends('layouts.admin')

@section('title', 'Tambah Periode — Admin ATMOSFERA LAMPUNG')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 border-b border-border-neutral pb-4">
    <div>
        <span class="font-mono text-[11px] text-text-secondary">Langkah 1–2 · Informasi &amp; Input → Validasi → Pratinjau → Publikasi</span>
        <h1 class="font-headline text-[28px] font-semibold text-marron-fonce">Tambah Periode Data NO₂</h1>
    </div>
    <a href="{{ route('admin.datasets.template') }}" class="inline-flex items-center gap-2 px-3 py-2 rounded bg-surface border border-border-neutral text-[12px] font-semibold text-marron-fonce hover:bg-surface-alt">
        <i data-lucide="download" class="w-4 h-4" aria-hidden="true"></i>
        <span>Unduh Template CSV (37 Kecamatan)</span>
    </a>
</div>

<form method="POST" action="{{ route('admin.datasets.store') }}" enctype="multipart/form-data" class="space-y-6" x-data="{ mode: 'manual' }">
    @csrf

    <div class="bg-surface border border-border-neutral rounded-lg p-5 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div>
            <label for="year" class="block font-label text-[12px] font-semibold text-marron-fonce mb-1">Tahun</label>
            <input id="year" name="year" type="number" min="2020" max="2035" value="{{ old('year', 2026) }}" required class="w-full rounded border-border-neutral text-[13px] font-mono">
        </div>
        <div>
            <label for="month" class="block font-label text-[12px] font-semibold text-marron-fonce mb-1">Bulan (1–12)</label>
            <input id="month" name="month" type="number" min="1" max="12" value="{{ old('month', 2) }}" required class="w-full rounded border-border-neutral text-[13px] font-mono">
        </div>
        <div>
            <label for="data_type" class="block font-label text-[12px] font-semibold text-marron-fonce mb-1">Jenis Data</label>
            <select id="data_type" name="data_type" class="w-full rounded border-border-neutral text-[13px]">
                <option value="SIMULASI" @selected(old('data_type', 'SIMULASI') === 'SIMULASI')>SIMULASI (Uji / Demo)</option>
                <option value="OBSERVASI" @selected(old('data_type') === 'OBSERVASI')>OBSERVASI</option>
            </select>
        </div>
        <div>
            <label for="input_unit" class="block font-label text-[12px] font-semibold text-marron-fonce mb-1">Satuan Input</label>
            <select id="input_unit" name="input_unit" class="w-full rounded border-border-neutral text-[13px]">
                <option value="umol/m2" @selected(old('input_unit', 'umol/m2') === 'umol/m2')>µmol/m² (dikonversi 1× ke mol/m²)</option>
                <option value="mol/m2" @selected(old('input_unit') === 'mol/m2')>mol/m² (satuan kanonik)</option>
            </select>
        </div>
        <div class="sm:col-span-2">
            <label for="source_name" class="block font-label text-[12px] font-semibold text-marron-fonce mb-1">Sumber Data</label>
            <input id="source_name" name="source_name" type="text" value="{{ old('source_name', 'Simulasi Pengujian Portal') }}" required class="w-full rounded border-border-neutral text-[13px]">
        </div>
        <div class="sm:col-span-2">
            <label for="notes" class="block font-label text-[12px] font-semibold text-marron-fonce mb-1">Catatan Metodologis (Opsional)</label>
            <input id="notes" name="notes" type="text" value="{{ old('notes') }}" class="w-full rounded border-border-neutral text-[13px]">
        </div>
    </div>

    <!-- Metode Input -->
    <div class="bg-surface border border-border-neutral rounded-lg p-5 shadow-sm space-y-4">
        <div class="flex items-center gap-3 border-b border-border-neutral pb-3">
            <button type="button" @click="mode = 'manual'" :class="mode === 'manual' ? 'bg-bordeaux text-on-primary' : 'bg-surface-alt text-marron-fonce'" class="px-4 py-1.5 rounded font-label text-[13px] font-semibold">Input Manual (37 Kecamatan)</button>
            <button type="button" @click="mode = 'csv'" :class="mode === 'csv' ? 'bg-bordeaux text-on-primary' : 'bg-surface-alt text-marron-fonce'" class="px-4 py-1.5 rounded font-label text-[13px] font-semibold">Unggah CSV</button>
        </div>

        <div x-show="mode === 'csv'" x-cloak class="space-y-2 py-2">
            <label for="csv_file" class="block font-label text-[13px] font-semibold text-marron-fonce">Pilih File CSV (maks. 2 MB)</label>
            <input id="csv_file" name="csv_file" type="file" accept=".csv,text/csv" class="block w-full text-[13px]">
            <p class="text-[12px] text-text-secondary">Gunakan template CSV resmi agar kolom <code class="font-mono">code</code> memetakan Rajabasa (KBL) dan Raja Basa (LSL) secara akurat.</p>
        </div>

        <div x-show="mode === 'manual'" class="overflow-x-auto max-h-[460px] overflow-y-auto border border-border-neutral rounded">
            <table class="w-full text-left text-[13px] border-collapse">
                <thead class="bg-surface-alt border-b border-border-neutral sticky top-0 font-label text-[12px]">
                    <tr>
                        <th class="px-3 py-2">Kode</th>
                        <th class="px-3 py-2">Kecamatan</th>
                        <th class="px-3 py-2">Kabupaten/Kota</th>
                        <th class="px-3 py-2 w-44">Nilai NO₂</th>
                        <th class="px-3 py-2">Alasan Jika Kosong</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-neutral">
                    @foreach($districts as $d)
                        <tr>
                            <td class="px-3 py-1.5 font-mono text-[11px] text-text-secondary">{{ $d->code }}</td>
                            <td class="px-3 py-1.5 font-semibold text-marron-fonce">{{ $d->name }}</td>
                            <td class="px-3 py-1.5 text-text-secondary text-[12px]">{{ $d->regency }}</td>
                            <td class="px-3 py-1.5">
                                <input type="number" step="any" name="rows[{{ $d->id }}][value]" value="{{ old("rows.{$d->id}.value") }}" placeholder="Kosong = null" class="w-full rounded border-border-neutral text-[12px] font-mono py-1">
                            </td>
                            <td class="px-3 py-1.5">
                                <input type="text" name="rows[{{ $d->id }}][unavailable_reason]" value="{{ old("rows.{$d->id}.unavailable_reason") }}" placeholder="Opsional jika kosong" class="w-full rounded border-border-neutral text-[12px] py-1">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="flex items-center justify-end gap-3">
        <a href="{{ route('admin.datasets.index') }}" class="px-4 py-2 rounded border border-border-neutral bg-surface text-[13px] font-semibold">Batal</a>
        <button type="submit" class="px-6 py-2.5 rounded bg-bordeaux text-on-primary font-label text-[13px] font-semibold hover:bg-bordeaux-hover">
            Simpan Draft &amp; Lanjut Validasi →
        </button>
    </div>
</form>
@endsection
