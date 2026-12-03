@extends('layouts.admin')

@section('title', 'Sampah & Pemulihan — Admin ATMOSFERA LAMPUNG')

@section('content')
<div class="border-b border-border-neutral pb-4">
    <h1 class="font-headline text-[28px] font-semibold text-marron-fonce">Sampah &amp; Pemulihan</h1>
    <p class="text-[14px] text-text-secondary">Dataset yang dihapus dapat dipulihkan sebagai Draft (tidak otomatis dipublikasikan).</p>
</div>

<div class="bg-surface border border-border-neutral rounded-lg shadow-sm overflow-hidden">
    <table class="w-full text-left text-[13px] border-collapse">
        <thead class="bg-surface-alt border-b border-border-neutral font-label text-[12px]">
            <tr>
                <th class="px-4 py-3">Periode</th>
                <th class="px-4 py-3">Jenis</th>
                <th class="px-4 py-3">Dihapus Pada</th>
                <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border-neutral">
            @forelse($trashed as $item)
                <tr>
                    <td class="px-4 py-3 font-semibold text-marron-fonce">{{ $item->period_label }} <span class="font-mono text-[11px] text-text-secondary">({{ $item->period_key }})</span></td>
                    <td class="px-4 py-3 font-mono text-[12px]">{{ $item->data_type }}</td>
                    <td class="px-4 py-3 font-mono text-[12px] text-text-secondary">{{ $item->deleted_at?->format('Y-m-d H:i') }}</td>
                    <td class="px-4 py-3 text-right">
                        <form method="POST" action="{{ route('admin.datasets.restore', $item->id) }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded bg-bordeaux text-on-primary text-[12px] font-semibold hover:bg-bordeaux-hover">
                                Pulihkan sebagai Draft
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-8 text-center text-text-secondary">Sampah kosong.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
