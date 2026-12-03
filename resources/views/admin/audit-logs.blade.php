@extends('layouts.admin')

@section('title', 'Riwayat Perubahan — Admin ATMOSFERA LAMPUNG')

@section('content')
<div class="border-b border-border-neutral pb-4">
    <h1 class="font-headline text-[28px] font-semibold text-marron-fonce">Riwayat Perubahan (Audit Log)</h1>
    <p class="text-[14px] text-text-secondary">Catatan baca-saja untuk seluruh operasi yang berhasil dijalankan.</p>
</div>

<div class="bg-surface border border-border-neutral rounded-lg shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-[13px] border-collapse">
            <thead class="bg-surface-alt border-b border-border-neutral font-label text-[12px]">
                <tr>
                    <th class="px-4 py-3">Waktu</th>
                    <th class="px-4 py-3">Aktor</th>
                    <th class="px-4 py-3">Aksi</th>
                    <th class="px-4 py-3">Objek</th>
                    <th class="px-4 py-3">Detail Perubahan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-neutral">
                @forelse($logs as $log)
                    <tr>
                        <td class="px-4 py-2.5 font-mono text-[11px] text-text-secondary whitespace-nowrap">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                        <td class="px-4 py-2.5 font-mono text-[12px]">{{ $log->actor_email }}</td>
                        <td class="px-4 py-2.5"><span class="px-2 py-0.5 rounded bg-surface-alt border border-border-neutral font-mono text-[11px]">{{ $log->action }}</span></td>
                        <td class="px-4 py-2.5 font-semibold text-marron-fonce">{{ $log->object_label }}</td>
                        <td class="px-4 py-2.5 font-mono text-[11px] text-text-secondary">{{ json_encode($log->changes) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-text-secondary">Belum ada riwayat perubahan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-t border-border-neutral bg-surface-alt">
        {{ $logs->links() }}
    </div>
</div>
@endsection
