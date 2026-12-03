@extends('layouts.admin')

@section('title', "Detail {$dataset->period_label} — Admin ATMOSFERA LAMPUNG")

@section('content')
<div x-data="{ deleteModalOpen: false }" class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-border-neutral pb-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="font-mono text-[12px] text-text-secondary">{{ $dataset->period_key }}</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $dataset->data_type === 'SIMULASI' ? 'bg-simulasi-bg border border-simulasi-border text-simulasi-text' : 'bg-status-info-bg border border-status-info-border text-status-info-text' }}">
                    {{ $dataset->data_type }}
                </span>
                @if($dataset->activeVersion)
                    <span class="px-2 py-0.5 rounded-full bg-status-published-bg border border-status-published-border text-status-published-text text-[11px] font-semibold">
                        Publik Aktif v{{ $dataset->activeVersion->version_number }}
                    </span>
                @else
                    <span class="px-2 py-0.5 rounded-full bg-status-draft-bg border border-status-draft-border text-status-draft-text text-[11px] font-semibold">
                        Belum Terpublikasi
                    </span>
                @endif
            </div>
            <h1 class="font-headline text-[28px] font-semibold text-marron-fonce">{{ $dataset->period_label }}</h1>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.datasets.edit', $dataset->id) }}" class="px-4 py-2 rounded bg-bordeaux text-on-primary font-label text-[13px] font-semibold hover:bg-bordeaux-hover">
                {{ $dataset->activeVersion ? 'Edit sebagai Revisi Draft' : 'Edit Draft' }}
            </a>
            @if($draftVersion)
                <a href="{{ route('admin.datasets.validate.view', $dataset->id) }}" class="px-4 py-2 rounded border border-bordeaux text-bordeaux bg-surface text-[13px] font-semibold hover:bg-bordeaux-soft">
                    Validasi &amp; Publikasi (v{{ $draftVersion->version_number }})
                </a>
            @endif
            @if($dataset->activeVersion)
                <form method="POST" action="{{ route('admin.datasets.unpublish', $dataset->id) }}">
                    @csrf
                    <button type="submit" class="px-3 py-2 rounded border border-border-neutral bg-surface text-[13px] font-semibold hover:bg-surface-alt">
                        Tarik dari Publik
                    </button>
                </form>
            @endif
            <button type="button" @click="deleteModalOpen = true" class="px-3 py-2 rounded bg-destructive text-on-destructive hover:bg-destructive-hover text-[13px] font-semibold">
                Hapus Periode
            </button>
        </div>
    </div>

    <!-- Metadata & Ringkasan -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-surface border border-border-neutral rounded-md p-4">
            <span class="text-[12px] text-text-secondary">Sumber Data</span>
            <p class="font-semibold text-marron-fonce mt-1 text-[14px]">{{ $displayVersion?->source_name ?? '—' }}</p>
        </div>
        <div class="bg-surface border border-border-neutral rounded-md p-4">
            <span class="text-[12px] text-text-secondary">Cakupan Wilayah</span>
            <p class="font-mono font-semibold text-marron-fonce mt-1 text-[16px]">
                {{ $displayVersion?->observations->whereNotNull('value_mol_m2')->count() ?? 0 }} / 37 Kecamatan
            </p>
        </div>
        <div class="bg-surface border border-border-neutral rounded-md p-4">
            <span class="text-[12px] text-text-secondary">Versi Ditampilkan</span>
            <p class="font-mono font-semibold text-marron-fonce mt-1 text-[14px]">
                v{{ $displayVersion?->version_number ?? 1 }} ({{ $displayVersion?->status }})
            </p>
        </div>
    </div>

    <!-- Tabel 37 Kecamatan -->
    <div class="bg-surface border border-border-neutral rounded-lg shadow-sm overflow-hidden">
        <div class="px-5 py-3 bg-surface-alt border-b border-border-neutral flex items-center justify-between">
            <h2 class="font-title text-[15px] font-bold text-marron-fonce">Nilai per Kecamatan (µmol/m²)</h2>
            <span class="font-mono text-[11px] text-text-secondary">Disimpan kanonik dalam mol/m²</span>
        </div>
        <div class="overflow-x-auto max-h-[420px] overflow-y-auto">
            <table class="w-full text-left text-[13px] border-collapse">
                <thead class="bg-page-bg border-b border-border-neutral sticky top-0 font-label text-[12px]">
                    <tr>
                        <th class="px-4 py-2">Kode</th>
                        <th class="px-4 py-2">Kecamatan</th>
                        <th class="px-4 py-2">Kabupaten/Kota</th>
                        <th class="px-4 py-2 text-right">Nilai (µmol/m²)</th>
                        <th class="px-4 py-2 text-right">Kanonik (mol/m²)</th>
                        <th class="px-4 py-2">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-neutral">
                    @foreach(($displayVersion?->observations ?? collect())->sortBy('district.name') as $obs)
                        <tr>
                            <td class="px-4 py-2 font-mono text-[11px] text-text-secondary">{{ $obs->district->code }}</td>
                            <td class="px-4 py-2 font-semibold text-marron-fonce">{{ $obs->district->name }}</td>
                            <td class="px-4 py-2 text-text-secondary text-[12px]">{{ $obs->district->regency }}</td>
                            <td class="px-4 py-2 text-right font-mono font-semibold text-bordeaux">
                                {{ $obs->value_mol_m2 === null ? 'Tidak tersedia' : number_format($obs->value_mol_m2 * 1e6, 2, ',', '.') }}
                            </td>
                            <td class="px-4 py-2 text-right font-mono text-[11px] text-text-secondary">
                                {{ $obs->value_mol_m2 === null ? 'null' : sprintf('%.6e', $obs->value_mol_m2) }}
                            </td>
                            <td class="px-4 py-2 text-[12px] text-text-secondary">
                                {{ $obs->unavailable_reason ?? ($obs->is_negative ? 'Negatif dipertahankan' : 'Valid') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Riwayat Versi -->
    <div class="bg-surface border border-border-neutral rounded-lg p-5 shadow-sm space-y-3">
        <h2 class="font-title text-[15px] font-bold text-marron-fonce">Riwayat Versi Dataset</h2>
        <div class="divide-y divide-border-neutral text-[13px]">
            @foreach($dataset->versions as $v)
                <div class="py-2 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-mono font-semibold">v{{ $v->version_number }}</span>
                        <span class="ml-2 px-2 py-0.5 rounded bg-surface-alt text-[11px] font-mono">{{ $v->status }}</span>
                        <span class="ml-2 text-text-secondary text-[12px]">Validasi: {{ $v->validation_status }}</span>
                    </div>
                    <span class="font-mono text-[11px] text-text-secondary">{{ $v->updated_at?->format('Y-m-d H:i') }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Modal Konfirmasi Hapus (Soft Delete ke Sampah) -->
    <div x-show="deleteModalOpen" x-cloak class="fixed inset-0 z-50 bg-bordeaux/50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div class="bg-surface border border-border-neutral rounded-lg max-w-md w-full p-6 space-y-4 shadow-xl">
            <h3 class="font-title text-[18px] font-bold text-destructive">Konfirmasi Hapus Periode</h3>
            <div class="text-[13px] text-marron-fonce space-y-2">
                <p>Anda akan memindahkan dataset berikut ke <strong>Sampah</strong>:</p>
                <ul class="bg-surface-alt rounded p-3 space-y-1 font-mono text-[12px]">
                    <li>Periode: {{ $dataset->period_label }} ({{ $dataset->period_key }})</li>
                    <li>Jenis Data: {{ $dataset->data_type }}</li>
                    <li>Cakupan: {{ $displayVersion?->observations->whereNotNull('value_mol_m2')->count() ?? 0 }} / 37 kecamatan</li>
                </ul>
                <p class="text-text-secondary">Dampak: Dataset tidak akan muncul di peta, grafik, tabel, atau CSV publik, dan tidak dianggap sebagai nilai nol. Geometri batas 37 kecamatan <strong>tidak</strong> dihapus.</p>
            </div>
            <div class="flex items-center justify-end gap-3 pt-2">
                <button type="button" @click="deleteModalOpen = false" class="px-4 py-2 rounded border border-border-neutral bg-surface text-[13px] font-semibold">Batal</button>
                <form method="POST" action="{{ route('admin.datasets.destroy', $dataset->id) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-4 py-2 rounded bg-destructive text-on-destructive hover:bg-destructive-hover text-[13px] font-semibold">
                        Pindahkan ke Sampah
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
