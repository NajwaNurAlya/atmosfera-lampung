@extends('layouts.admin')

@section('title', "Validasi {$dataset->period_label} — Admin ATMOSFERA LAMPUNG")

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 border-b border-border-neutral pb-4">
    <div>
        <span class="font-mono text-[11px] text-text-secondary">Langkah 3 · Validasi Server</span>
        <h1 class="font-headline text-[28px] font-semibold text-marron-fonce">
            Validasi: {{ $dataset->period_label }} ({{ $dataset->data_type }})
        </h1>
        <p class="text-[13px] text-text-secondary">Versi v{{ $version->version_number }} · Status: <span class="font-mono font-semibold">{{ $version->status }}</span> · Validasi: <span class="font-mono font-semibold">{{ $version->validation_status }}</span></p>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.datasets.edit', $dataset->id) }}" class="px-3 py-2 rounded border border-border-neutral bg-surface text-[13px] font-semibold">Edit Data</a>
        <form method="POST" action="{{ route('admin.datasets.validate.run', $dataset->id) }}">
            @csrf
            <button type="submit" class="px-4 py-2 rounded bg-bordeaux text-on-primary font-label text-[13px] font-semibold hover:bg-bordeaux-hover">
                Jalankan Validasi Server
            </button>
        </form>
    </div>
</div>

@php $summary = $version->validation_summary; @endphp

@if($summary)
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="bg-surface border border-border-neutral rounded-md p-4">
            <span class="text-[12px] text-text-secondary">Total Wilayah</span>
            <span class="block font-mono text-[24px] font-semibold text-marron-fonce">{{ $summary['total_districts'] ?? 37 }}</span>
        </div>
        <div class="bg-surface border border-border-neutral rounded-md p-4">
            <span class="text-[12px] text-text-secondary">Nilai Valid</span>
            <span class="block font-mono text-[24px] font-semibold text-status-published-text">{{ $summary['valid_count'] ?? 0 }}</span>
        </div>
        <div class="bg-surface border border-border-neutral rounded-md p-4">
            <span class="text-[12px] text-text-secondary">Kosong (dengan alasan)</span>
            <span class="block font-mono text-[24px] font-semibold text-marron-fonce">{{ $summary['null_with_reason_count'] ?? 0 }}</span>
        </div>
        <div class="bg-surface border border-border-neutral rounded-md p-4">
            <span class="text-[12px] text-text-secondary">Nilai Negatif</span>
            <span class="block font-mono text-[24px] font-semibold text-status-review-text">{{ $summary['negative_count'] ?? 0 }}</span>
        </div>
    </div>

    @if(!empty($summary['errors']))
        <div class="bg-status-error-bg border border-status-error-border text-status-error-text rounded-lg p-4 space-y-1">
            <p class="font-bold text-[14px]">Validasi Gagal — Publikasi Diblokir</p>
            <ul class="list-disc pl-5 text-[13px]">
                @foreach($summary['errors'] as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(!empty($summary['warnings']))
        <div class="bg-status-review-bg border border-status-review-border text-status-review-text rounded-lg p-4 space-y-1">
            <p class="font-bold text-[14px]">Peringatan untuk Ditinjau</p>
            <ul class="list-disc pl-5 text-[13px]">
                @foreach($summary['warnings'] as $w)
                    <li>{{ $w }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(empty($summary['errors']))
        <div class="bg-status-published-bg border border-status-published-border text-status-published-text rounded-lg p-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="font-bold text-[14px]">Lolos Validasi Server</p>
                <p class="text-[13px]">Data siap ditinjau pada langkah Pratinjau sebelum konfirmasi publikasi.</p>
            </div>
            <a href="{{ route('admin.datasets.preview', $dataset->id) }}" class="px-5 py-2.5 rounded bg-bordeaux text-on-primary font-label text-[13px] font-semibold hover:bg-bordeaux-hover">
                Lanjut ke Pratinjau Publikasi →
            </a>
        </div>
    @endif
@else
    <div class="bg-surface border border-border-neutral rounded-lg p-6 text-center space-y-3">
        <p class="text-[14px] text-marron-fonce">Draft ini belum divalidasi (atau validasi sebelumnya telah dibatalkan karena ada perubahan data).</p>
        <form method="POST" action="{{ route('admin.datasets.validate.run', $dataset->id) }}">
            @csrf
            <button type="submit" class="px-5 py-2.5 rounded bg-bordeaux text-on-primary font-label text-[13px] font-semibold">Jalankan Validasi Server Sekarang</button>
        </form>
    </div>
@endif
@endsection
