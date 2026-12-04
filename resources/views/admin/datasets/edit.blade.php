@extends('layouts.admin')

@section('title', "Edit {$dataset->period_label} — Admin ATMOSFERA LAMPUNG")

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 border-b border-border-neutral pb-4">
    <div>
        <span class="font-mono text-[11px] text-text-secondary">
            {{ $dataset->period_key }} · {{ $dataset->data_type }} · Draft Revisi v{{ $draft->version_number }}
        </span>
        <h1 class="font-headline text-[28px] font-semibold text-marron-fonce">Edit Data {{ $dataset->period_label }}</h1>
        @if($dataset->activeVersion)
            <p class="text-[13px] text-status-info-text mt-1">
                Versi publik aktif (v{{ $dataset->activeVersion->version_number }}) tetap tayang ke publik hingga revisi v{{ $draft->version_number }} divalidasi dan diterbitkan.
            </p>
        @endif
    </div>
    <a href="{{ route('admin.datasets.show', $dataset->id) }}" class="px-3 py-2 rounded border border-border-neutral bg-surface text-[12px] font-semibold">← Kembali ke Detail</a>
</div>

<form method="POST" action="{{ route('admin.datasets.update', $dataset->id) }}" enctype="multipart/form-data" class="space-y-6"
      x-data="{
          unit: '{{ $draft->input_unit }}',
          convertDisplay(val) { return val; }
      }">
    @csrf
    @method('PUT')
    <input type="hidden" name="version_id" value="{{ $draft->id }}">
    <input type="hidden" name="lock_version" value="{{ $draft->lock_version }}">

    <div class="bg-surface border border-border-neutral rounded-lg p-5 shadow-sm grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label for="input_unit" class="block font-label text-[12px] font-semibold text-marron-fonce mb-1">Satuan Input</label>
            <select id="input_unit" name="input_unit" x-model="unit" class="w-full rounded border-border-neutral text-[13px]">
                <option value="umol/m2" @selected($draft->input_unit === 'umol/m2')>µmol/m²</option>
                <option value="mol/m2" @selected($draft->input_unit === 'mol/m2')>mol/m²</option>
            </select>
            <p class="text-[11px] text-text-secondary mt-1">Pastikan nilai di tabel sesuai satuan yang dipilih; sistem mengonversi ke mol/m² tepat 1× saat simpan.</p>
        </div>
        <div>
            <label for="source_name" class="block font-label text-[12px] font-semibold text-marron-fonce mb-1">Sumber Data</label>
            <input id="source_name" name="source_name" type="text" value="{{ old('source_name', $draft->source_name) }}" required class="w-full rounded border-border-neutral text-[13px]">
        </div>
        <div>
            <label for="notes" class="block font-label text-[12px] font-semibold text-marron-fonce mb-1">Catatan Revisi</label>
            <input id="notes" name="notes" type="text" value="{{ old('notes', $draft->notes) }}" class="w-full rounded border-border-neutral text-[13px]">
        </div>
    </div>

    <!-- Koreksi CSV Opsional -->
    <div class="bg-surface border border-border-neutral rounded-lg p-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <label for="csv_file" class="font-label text-[13px] font-semibold text-marron-fonce">Atau Impor Koreksi CSV</label>
            <p class="text-[12px] text-text-secondary">Jika file CSV dipilih, isi tabel di bawah akan digantikan oleh isi CSV dan perubahan direset validasinya.</p>
        </div>
        <input id="csv_file" name="csv_file" type="file" accept=".csv,text/csv" class="text-[12px]">
    </div>

    <!-- Tabel Nilai 37 Kecamatan -->
    <div class="bg-surface border border-border-neutral rounded-lg shadow-sm overflow-hidden">
        <div class="overflow-x-auto max-h-[480px] overflow-y-auto">
            <table class="w-full text-left text-[13px] border-collapse">
                <thead class="bg-surface-alt border-b border-border-neutral sticky top-0 font-label text-[12px]">
                    <tr>
                        <th class="px-3 py-2">Kode</th>
                        <th class="px-3 py-2">Kecamatan</th>
                        <th class="px-3 py-2">Kabupaten/Kota</th>
                        <th class="px-3 py-2 text-right">Nilai Tersimpan (µmol/m²)</th>
                        <th class="px-3 py-2 w-44">Nilai Input Baru</th>
                        <th class="px-3 py-2">Alasan Jika Kosong</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-neutral">
                    @foreach($districts as $d)
                        @php
                            $obs = $obsMap->get($d->id);
                            $molVal = $obs?->value_mol_m2;
                            $displayVal = $molVal === null ? '' : ($draft->input_unit === 'umol/m2' ? round($molVal * 1e6, 6) : $molVal);
                        @endphp
                        <tr>
                            <td class="px-3 py-1.5 font-mono text-[11px] text-text-secondary">{{ $d->code }}</td>
                            <td class="px-3 py-1.5 font-semibold text-marron-fonce">{{ $d->name }}</td>
                            <td class="px-3 py-1.5 text-text-secondary text-[12px]">{{ $d->regency }}</td>
                            <td class="px-3 py-1.5 text-right font-mono text-[12px] text-text-secondary">
                                {{ $molVal === null ? 'null' : number_format($molVal * 1e6, 2, ',', '.') }}
                            </td>
                            <td class="px-3 py-1.5">
                                <input type="number" step="any" name="rows[{{ $d->id }}][value]" value="{{ old("rows.{$d->id}.value", $displayVal) }}" class="w-full rounded border-border-neutral text-[12px] font-mono py-1">
                            </td>
                            <td class="px-3 py-1.5">
                                <input type="text" name="rows[{{ $d->id }}][unavailable_reason]" value="{{ old("rows.{$d->id}.unavailable_reason", $obs?->unavailable_reason) }}" class="w-full rounded border-border-neutral text-[12px] py-1">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="flex items-center justify-end gap-3">
        <a href="{{ route('admin.datasets.show', $dataset->id) }}" class="px-4 py-2 rounded border border-border-neutral bg-surface text-[13px] font-semibold">Batal</a>
        <button type="submit" class="px-6 py-2.5 rounded bg-bordeaux text-on-primary font-label text-[13px] font-semibold hover:bg-bordeaux-hover">
            Simpan Perubahan Draft &amp; Validasi Ulang →
        </button>
    </div>
</form>
@endsection
