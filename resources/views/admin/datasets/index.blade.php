@extends('layouts.admin')

@section('title', 'Daftar Data NO₂ — Admin ATMOSFERA LAMPUNG')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 border-b border-border-neutral pb-4">
    <div>
        <h1 class="font-headline text-[28px] font-semibold text-marron-fonce">Daftar Data NO₂</h1>
        <p class="text-[14px] text-text-secondary">Kelola periode observasi dan simulasi, draft revisi, serta status publikasi.</p>
    </div>
    <a href="{{ route('admin.datasets.create') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded bg-bordeaux text-on-primary font-label text-[13px] font-semibold hover:bg-bordeaux-hover">
        <i data-lucide="plus" class="w-4 h-4" aria-hidden="true"></i>
        <span>Tambah Periode</span>
    </a>
</div>

<form method="GET" action="{{ route('admin.datasets.index') }}" class="bg-surface border border-border-neutral rounded-lg p-4 flex flex-wrap items-end gap-3">
    <div>
        <label class="block font-label text-[11px] font-semibold text-text-secondary mb-1">Jenis Data</label>
        <select name="data_type" class="rounded border-border-neutral text-[13px]">
            <option value="">Semua</option>
            <option value="OBSERVASI" @selected(($filters['data_type'] ?? '') === 'OBSERVASI')>OBSERVASI</option>
            <option value="SIMULASI" @selected(($filters['data_type'] ?? '') === 'SIMULASI')>SIMULASI</option>
        </select>
    </div>
    <div>
        <label class="block font-label text-[11px] font-semibold text-text-secondary mb-1">Tahun</label>
        <input type="number" name="year" value="{{ $filters['year'] ?? '' }}" placeholder="Semua" class="w-28 rounded border-border-neutral text-[13px] font-mono">
    </div>
    <div>
        <label class="block font-label text-[11px] font-semibold text-text-secondary mb-1">Status</label>
        <select name="status" class="rounded border-border-neutral text-[13px]">
            <option value="">Semua</option>
            <option value="published" @selected(($filters['status'] ?? '') === 'published')>Terpublikasi</option>
            <option value="draft" @selected(($filters['status'] ?? '') === 'draft')>Belum Terpublikasi</option>
        </select>
    </div>
    <button type="submit" class="px-4 py-2 rounded bg-surface-alt border border-border-neutral text-[13px] font-semibold hover:bg-bordeaux-soft">Filter</button>
    <a href="{{ route('admin.datasets.index') }}" class="px-3 py-2 text-[12px] text-text-secondary hover:text-bordeaux">Reset</a>
</form>

<div class="bg-surface border border-border-neutral rounded-lg shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-[13px] border-collapse">
            <thead class="bg-surface-alt border-b border-border-neutral font-label text-[12px] text-marron-fonce">
                <tr>
                    <th class="px-4 py-3">Periode</th>
                    <th class="px-4 py-3">Jenis</th>
                    <th class="px-4 py-3">Status Publik</th>
                    <th class="px-4 py-3">Draft Revisi</th>
                    <th class="px-4 py-3">Sumber</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-neutral">
                @forelse($datasets as $ds)
                    @php
                        $latestDraft = $ds->versions->first(fn($v) => in_array($v->status, ['DRAFT', 'VALIDATED']));
                        $latestAny = $ds->activeVersion ?? $ds->versions->first();
                    @endphp
                    <tr class="hover:bg-page-bg">
                        <td class="px-4 py-3 font-semibold text-marron-fonce">
                            <span class="font-mono text-[12px] text-text-secondary mr-1.5">{{ $ds->period_key }}</span>
                            {{ $ds->period_label }}
                        </td>
                        <td class="px-4 py-3">
                            @if($ds->data_type === 'SIMULASI')
                                <span class="px-2 py-0.5 rounded-full bg-simulasi-bg border border-simulasi-border text-simulasi-text font-label text-[11px] font-semibold">SIMULASI</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-status-info-bg border border-status-info-border text-status-info-text font-label text-[11px] font-semibold">OBSERVASI</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if($ds->activeVersion)
                                <span class="px-2 py-0.5 rounded-full bg-status-published-bg border border-status-published-border text-status-published-text text-[11px] font-semibold">
                                    Terpublikasi (v{{ $ds->activeVersion->version_number }})
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-status-draft-bg border border-status-draft-border text-status-draft-text text-[11px] font-semibold">
                                    Draft / Ditarik
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if($latestDraft)
                                <span class="px-2 py-0.5 rounded-full bg-status-review-bg border border-status-review-border text-status-review-text text-[11px] font-semibold">
                                    v{{ $latestDraft->version_number }} · {{ $latestDraft->status }}
                                </span>
                            @else
                                <span class="text-text-secondary text-[12px]">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-[12px] text-text-secondary">{{ $latestAny?->source_name }}</td>
                        <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                            <a href="{{ route('admin.datasets.show', $ds->id) }}" class="text-bordeaux font-semibold hover:underline">Detail</a>
                            <a href="{{ route('admin.datasets.edit', $ds->id) }}" class="text-marron-fonce hover:underline">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-text-secondary">Belum ada dataset.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-t border-border-neutral bg-surface-alt">
        {{ $datasets->links() }}
    </div>
</div>
@endsection
