@extends('layouts.admin')

@section('title', 'Dashboard Admin — ATMOSFERA LAMPUNG')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 border-b border-border-neutral pb-4">
    <div>
        <h1 class="font-headline text-[28px] font-semibold text-marron-fonce">Dashboard Pengelola</h1>
        <p class="text-[14px] text-text-secondary">Ringkasan dataset NO₂, status publikasi, dan aktivitas terbaru.</p>
    </div>
    <a href="{{ route('admin.datasets.create') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded bg-bordeaux text-on-primary font-label text-[13px] font-semibold hover:bg-bordeaux-hover">
        <i data-lucide="plus" class="w-4 h-4" aria-hidden="true"></i>
        <span>Tambah Periode Baru</span>
    </a>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-surface border border-border-neutral rounded-md p-4">
        <span class="text-[12px] text-text-secondary font-label font-semibold">Periode Terpublikasi</span>
        <span class="block font-mono text-[28px] font-semibold text-bordeaux mt-1">{{ $publishedCount }}</span>
    </div>
    <div class="bg-surface border border-border-neutral rounded-md p-4">
        <span class="text-[12px] text-text-secondary font-label font-semibold">Draft / Revisi Aktif</span>
        <span class="block font-mono text-[28px] font-semibold text-status-review-text mt-1">{{ $draftCount }}</span>
    </div>
    <div class="bg-surface border border-border-neutral rounded-md p-4">
        <span class="text-[12px] text-text-secondary font-label font-semibold">Di Sampah</span>
        <span class="block font-mono text-[28px] font-semibold text-marron-fonce mt-1">{{ $trashedCount }}</span>
    </div>
    <div class="bg-surface border border-border-neutral rounded-md p-4">
        <span class="text-[12px] text-text-secondary font-label font-semibold">Layer Spasial / Wilayah</span>
        <span class="block font-mono text-[28px] font-semibold text-marron-fonce mt-1">{{ $layerCount }} / {{ $districtCount }}</span>
    </div>
</div>

<div class="bg-surface border border-border-neutral rounded-lg shadow-sm overflow-hidden">
    <div class="px-5 py-3 border-b border-border-neutral flex items-center justify-between">
        <h2 class="font-title text-[16px] font-bold text-marron-fonce">Riwayat Perubahan Terbaru</h2>
        <a href="{{ route('admin.audit-logs') }}" class="text-[12px] font-semibold text-bordeaux hover:underline">Lihat semua →</a>
    </div>
    <div class="divide-y divide-border-neutral text-[13px]">
        @forelse($recentLogs as $log)
            <div class="px-5 py-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="font-mono text-[11px] px-2 py-0.5 rounded bg-surface-alt border border-border-neutral">{{ $log->action }}</span>
                    <span class="font-semibold text-marron-fonce ml-2">{{ $log->object_label }}</span>
                    <span class="text-text-secondary ml-1">oleh {{ $log->actor_email }}</span>
                </div>
                <span class="font-mono text-[11px] text-text-secondary">{{ $log->created_at?->format('Y-m-d H:i') }}</span>
            </div>
        @empty
            <div class="px-5 py-6 text-center text-text-secondary">Belum ada aktivitas tercatat.</div>
        @endforelse
    </div>
</div>
@endsection
