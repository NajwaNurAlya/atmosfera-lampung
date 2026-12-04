@extends('layouts.admin')

@section('title', "Pratinjau Publikasi {$dataset->period_label} — Admin ATMOSFERA LAMPUNG")

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 border-b border-border-neutral pb-4">
    <div>
        <span class="font-mono text-[11px] text-text-secondary">Langkah 4–5 · Pratinjau &amp; Konfirmasi Publikasi</span>
        <h1 class="font-headline text-[28px] font-semibold text-marron-fonce">
            Pratinjau: {{ $dataset->period_label }} ({{ $dataset->data_type }})
        </h1>
        <p class="text-[13px] text-text-secondary">Versi v{{ $draft->version_number }} · Belum dipublikasikan. Periksa ringkasan dan perbandingan sebelum konfirmasi.</p>
    </div>
    <a href="{{ route('admin.datasets.validate.view', $dataset->id) }}" class="px-3 py-2 rounded border border-border-neutral bg-surface text-[12px] font-semibold">← Kembali ke Validasi</a>
</div>

<div class="bg-surface border border-border-neutral rounded-lg shadow-sm overflow-hidden">
    <div class="px-5 py-3 bg-surface-alt border-b border-border-neutral flex items-center justify-between">
        <h2 class="font-title text-[15px] font-bold text-marron-fonce">
            {{ $activeVersion ? "Perbandingan Nilai (Publik v{$activeVersion->version_number} → Revisi v{$draft->version_number})" : "Daftar Nilai v{$draft->version_number} (37 Kecamatan)" }}
        </h2>
        <span class="font-mono text-[12px] text-text-secondary">Satuan tampilan: µmol/m²</span>
    </div>
    <div class="overflow-x-auto max-h-[420px] overflow-y-auto">
        <table class="w-full text-left text-[13px] border-collapse">
            <thead class="bg-page-bg border-b border-border-neutral sticky top-0 font-label text-[12px]">
                <tr>
                    <th class="px-4 py-2">Kecamatan</th>
                    <th class="px-4 py-2">Kabupaten/Kota</th>
                    @if($activeVersion)
                        <th class="px-4 py-2 text-right">Nilai Lama</th>
                    @endif
                    <th class="px-4 py-2 text-right">Nilai Baru</th>
                    <th class="px-4 py-2">Catatan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-neutral">
                @foreach($draft->observations->sortBy('district.name') as $obs)
                    @php
                        $oldObs = $activeMap->get($obs->district_id);
                        $oldVal = $oldObs?->value_mol_m2;
                        $newVal = $obs->value_mol_m2;
                        $changed = $activeVersion && ($oldVal !== $newVal);
                    @endphp
                    <tr class="{{ $changed ? 'bg-bordeaux-soft/40' : '' }}">
                        <td class="px-4 py-2 font-semibold text-marron-fonce">{{ $obs->district->name }}</td>
                        <td class="px-4 py-2 text-text-secondary text-[12px]">{{ $obs->district->regency }}</td>
                        @if($activeVersion)
                            <td class="px-4 py-2 text-right font-mono text-text-secondary">
                                {{ $oldVal === null ? '—' : number_format($oldVal * 1e6, 2, ',', '.') }}
                            </td>
                        @endif
                        <td class="px-4 py-2 text-right font-mono font-semibold text-bordeaux">
                            {{ $newVal === null ? 'Tidak tersedia' : number_format($newVal * 1e6, 2, ',', '.') }}
                        </td>
                        <td class="px-4 py-2 text-[12px] text-text-secondary">
                            {{ $obs->unavailable_reason ?? ($obs->is_negative ? 'Negatif dipertahankan' : ($changed ? 'Diubah' : 'Valid')) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Konfirmasi Publikasi (mencegah double submit) -->
<div class="bg-surface border border-bordeaux rounded-lg p-5 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4"
     x-data="{ submitting: false }">
    <div class="space-y-1">
        <h3 class="font-title text-[16px] font-bold text-bordeaux">Konfirmasi Publikasi Atomik</h3>
        <p class="text-[13px] text-text-secondary">
            Setelah diterbitkan, periode <strong>{{ $dataset->period_label }} ({{ $dataset->data_type }})</strong> v{{ $draft->version_number }} langsung muncul di Peta, Grafik, Tabel, dan CSV publik.
        </p>
    </div>
    <form method="POST" action="{{ route('admin.datasets.publish', $dataset->id) }}" @submit="submitting = true" class="flex items-center gap-3 shrink-0">
        @csrf
        <input type="hidden" name="version_id" value="{{ $draft->id }}">
        <input type="hidden" name="lock_version" value="{{ $draft->lock_version }}">
        <a href="{{ route('admin.datasets.show', $dataset->id) }}" class="px-4 py-2 rounded border border-border-neutral bg-surface text-[13px] font-semibold">Batal</a>
        <button type="submit" :disabled="submitting" class="px-6 py-2.5 rounded bg-bordeaux text-on-primary font-label text-[13px] font-semibold hover:bg-bordeaux-hover disabled:opacity-50">
            <span x-show="!submitting">Publikasikan Sekarang</span>
            <span x-show="submitting" x-cloak>Memproses Publikasi...</span>
        </button>
    </form>
</div>
@endsection
