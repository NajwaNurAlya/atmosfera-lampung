@extends('layouts.admin')

@section('title', 'Inventaris Data Spasial — Admin ATMOSFERA LAMPUNG')

@section('content')
<div class="border-b border-border-neutral pb-4">
    <h1 class="font-headline text-[28px] font-semibold text-marron-fonce">Inventaris Data Spasial</h1>
    <p class="text-[14px] text-text-secondary">Daftar layer spasial, metadata sumber, jumlah fitur, dan pratinjau geometri WGS84 (EPSG:4326).</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6" x-data="spatialInventory()">
    <div class="lg:col-span-6 space-y-3">
        <div class="bg-surface border border-border-neutral rounded-md p-4 flex items-center justify-between">
            <div>
                <h2 class="font-title text-[15px] font-bold text-marron-fonce">Batas Kecamatan (BIG)</h2>
                <p class="text-[12px] text-text-secondary">MultiPolygon · EPSG:4326 · {{ $districtCount }} fitur</p>
            </div>
            <button type="button" @click="previewLayer('kecamatan', 'Batas Kecamatan')" class="px-3 py-1.5 rounded bg-surface-alt border border-border-neutral text-[12px] font-semibold hover:bg-bordeaux-soft">Pratinjau</button>
        </div>

        @foreach($layers as $layer)
            <div class="bg-surface border border-border-neutral rounded-md p-4 flex items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="font-title text-[15px] font-bold text-marron-fonce">{{ $layer->name }}</h2>
                        @if($layer->is_self_digitized)
                            <span class="px-2 py-0.5 rounded-full bg-bordeaux-soft text-bordeaux text-[10px] font-semibold">Digitasi Mandiri</span>
                        @endif
                    </div>
                    <p class="text-[12px] text-text-secondary mt-0.5">
                        {{ $layer->geometry_type }} · {{ $layer->crs }} · <span class="font-mono">{{ number_format($layer->feature_count, 0, ',', '.') }}</span> fitur · {{ $layer->source_name }}
                    </p>
                </div>
                @if($layer->slug !== 'jalan_semua')
                    <button type="button" @click="previewLayer('{{ $layer->slug }}', '{{ $layer->name }}')" class="px-3 py-1.5 rounded bg-surface-alt border border-border-neutral text-[12px] font-semibold hover:bg-bordeaux-soft shrink-0">Pratinjau</button>
                @else
                    <span class="text-[11px] font-mono text-text-secondary shrink-0">Layer berat (peta utama)</span>
                @endif
            </div>
        @endforeach
    </div>

    <div class="lg:col-span-6 bg-surface border border-border-neutral rounded-lg shadow-sm overflow-hidden flex flex-col">
        <div class="px-4 py-3 border-b border-border-neutral bg-surface-alt flex items-center justify-between">
            <span class="font-label text-[13px] font-semibold text-marron-fonce" x-text="'Pratinjau: ' + activeName"></span>
            <span class="font-mono text-[11px] text-text-secondary">EPSG:4326</span>
        </div>
        <div id="admin-spatial-map" class="h-[420px] w-full"></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function spatialInventory() {
    return {
        map: null,
        activeLayer: null,
        activeName: 'Batas Kecamatan',
        init() {
            this.map = L.map('admin-spatial-map').setView([-5.58, 105.45], 9);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OSM' }).addTo(this.map);
            this.previewLayer('kecamatan', 'Batas Kecamatan');
        },
        async previewLayer(slug, name) {
            this.activeName = name;
            if (this.activeLayer) this.map.removeLayer(this.activeLayer);
            const res = await fetch(`/api/v1/layers/${slug}`);
            const gj = await res.json();
            this.activeLayer = L.geoJSON(gj, {
                pointToLayer: (_, ll) => L.circleMarker(ll, { radius: 5, fillColor: '#16131F', color: '#FFF', weight: 1, fillOpacity: 0.9 }),
                style: { color: '#16131F', weight: 1.5, fillColor: '#C1A0AC', fillOpacity: 0.35 }
            }).addTo(this.map);
            if (this.activeLayer.getBounds().isValid()) {
                this.map.fitBounds(this.activeLayer.getBounds(), { padding: [16, 16] });
            }
        }
    };
}
</script>
@endpush
