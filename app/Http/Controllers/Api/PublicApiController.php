<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\SpatialFeature;
use App\Models\SpatialLayer;
use App\Services\No2QueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicApiController extends Controller
{
    public function __construct(private readonly No2QueryService $queryService)
    {
    }

    public function districts(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $query = District::query()->orderBy('regency')->orderBy('name');
        if ($q !== '') {
            $like = '%' . mb_strtolower($q) . '%';
            $query->where(function ($sub) use ($like) {
                $sub->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(regency) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(code) LIKE ?', [$like]);
            });
        }

        $items = $query->get([
            'id', 'code', 'name', 'regency', 'area_km2', 'road_km', 'main_road_km',
            'road_density_km_km2', 'spbu_count', 'industry_ha', 'in_port_buffer_edge',
            'in_port_buffer_centroid', 'pct_area_in_buffer', 'centroid_lat', 'centroid_lng',
        ]);

        return response()->json(['data' => $items]);
    }

    public function districtProfile(Request $request, District $district): JsonResponse
    {
        $dataType = (string) $request->query('data_type', 'OBSERVASI');
        return response()->json($this->queryService->getDistrictProfile($district, $dataType));
    }

    public function periods(Request $request): JsonResponse
    {
        $dataType = $request->query('data_type');
        return response()->json($this->queryService->getAvailablePeriods($dataType));
    }

    public function choropleth(Request $request): JsonResponse
    {
        $params = $request->only([
            'mode', 'data_type', 'period', 'year', 'start_year', 'end_year',
            'start_period', 'end_period', 'buffer_basis', 'buffer_group',
        ]);

        $cacheKey = 'choropleth_v' . No2QueryService::cacheVersion() . '_' . md5(json_encode($params));
        $data = Cache::remember($cacheKey, now()->addMinutes(30), fn () => $this->queryService->getChoroplethData($params));

        return response()->json($data);
    }

    public function layerGeoJson(string $slug): JsonResponse
    {
        if ($slug === 'kecamatan') {
            $cacheKey = 'layer_geojson_kecamatan';
            $geojson = Cache::remember($cacheKey, now()->addHours(6), function () {
                $districts = District::orderBy('id')->get();
                return [
                    'type' => 'FeatureCollection',
                    'features' => $districts->map(fn (District $d) => [
                        'type' => 'Feature',
                        'id' => $d->id,
                        'properties' => [
                            'district_id' => $d->id,
                            'code' => $d->code,
                            'name' => $d->name,
                            'regency' => $d->regency,
                            'area_km2' => round($d->area_km2, 2),
                            'spbu_count' => $d->spbu_count,
                            'industry_ha' => round($d->industry_ha, 2),
                            'road_density_km_km2' => round($d->road_density_km_km2, 2),
                            'in_port_buffer_edge' => $d->in_port_buffer_edge,
                            'in_port_buffer_centroid' => $d->in_port_buffer_centroid,
                            'pct_area_in_buffer' => round($d->pct_area_in_buffer, 2),
                        ],
                        'geometry' => $d->geom_geojson,
                    ])->values()->all(),
                ];
            });
            return response()->json($geojson);
        }

        $layer = SpatialLayer::where('slug', $slug)->firstOrFail();
        $cacheKey = "layer_geojson_{$slug}";
        $geojson = Cache::remember($cacheKey, now()->addHours(6), function () use ($layer) {
            $features = SpatialFeature::where('spatial_layer_id', $layer->id)
                ->orderBy('id')
                ->get(['id', 'district_id', 'name', 'properties', 'geom_geojson']);

            return [
                'type' => 'FeatureCollection',
                'metadata' => [
                    'slug' => $layer->slug,
                    'name' => $layer->name,
                    'source_name' => $layer->source_name,
                    'is_self_digitized' => $layer->is_self_digitized,
                    'feature_count' => $layer->feature_count,
                ],
                'features' => $features->map(fn ($f) => [
                    'type' => 'Feature',
                    'id' => $f->id,
                    'properties' => array_merge($f->properties ?? [], [
                        '_name' => $f->name,
                        '_district_id' => $f->district_id,
                    ]),
                    'geometry' => $f->geom_geojson,
                ])->values()->all(),
            ];
        });

        return response()->json($geojson);
    }

    public function trends(Request $request): JsonResponse
    {
        $filters = $request->only([
            'level', 'data_type', 'regency', 'search', 'year_from', 'year_to',
            'compare_ids', 'include_aggregate', 'sort_by', 'sort_dir', 'per_page', 'page',
        ]);

        return response()->json($this->queryService->getTrendsAndTableData($filters));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $level = $request->query('level', 'average');
        if (! in_array($level, ['monthly', 'yearly', 'average'], true)) {
            $level = 'average';
        }
        $dataType = strtoupper((string) $request->query('data_type', 'OBSERVASI')) === 'SIMULASI' ? 'SIMULASI' : 'OBSERVASI';
        $regency = (string) $request->query('regency', 'all');
        $search = trim((string) $request->query('search', ''));
        $yearFrom = (int) $request->query('year_from', 2021);
        $yearTo = (int) $request->query('year_to', 2025);

        $rows = $this->queryService->buildTableQuery($level, $dataType, $yearFrom, $yearTo, $regency, $search)
            ->orderBy('name')
            ->get();

        $filename = "atmosfera-lampung-no2-{$level}-{$dataType}-{$yearFrom}-{$yearTo}.csv";

        return response()->streamDownload(function () use ($rows, $level) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for Excel compatibility
            fwrite($out, "\xEF\xBB\xBF");

            if ($level === 'monthly') {
                fputcsv($out, ['Kode Wilayah', 'Kecamatan', 'Kabupaten/Kota', 'Periode', 'Tahun', 'Bulan', 'Jenis Data', 'Kolom NO2 (umol/m2)', 'Catatan']);
                foreach ($rows as $r) {
                    fputcsv($out, array_map([No2QueryService::class, 'escapeCsvCell'], [
                        $r->code, $r->name, $r->regency, $r->period_key, $r->year, $r->month,
                        $r->data_type, $r->value_umol, $r->unavailable_reason ?? ($r->is_negative ? 'Nilai negatif dipertahankan' : ''),
                    ]));
                }
            } elseif ($level === 'yearly') {
                fputcsv($out, ['Kode Wilayah', 'Kecamatan', 'Kabupaten/Kota', 'Tahun', 'Jenis Data', 'Rata-rata NO2 (umol/m2)', 'Bulan Valid', 'Total Bulan']);
                foreach ($rows as $r) {
                    fputcsv($out, array_map([No2QueryService::class, 'escapeCsvCell'], [
                        $r->code, $r->name, $r->regency, $r->year, $r->data_type, $r->value_umol, $r->valid_months, $r->total_months,
                    ]));
                }
            } else {
                fputcsv($out, ['Kode Wilayah', 'Kecamatan', 'Kabupaten/Kota', 'Jenis Data', 'Rata-rata NO2 (umol/m2)', 'Jumlah SPBU', 'Kerapatan Jalan (km/km2)', 'Luas Industri (ha)', 'Bulan Valid']);
                foreach ($rows as $r) {
                    fputcsv($out, array_map([No2QueryService::class, 'escapeCsvCell'], [
                        $r->code, $r->name, $r->regency, $r->data_type, $r->value_umol, $r->spbu_count,
                        round((float) $r->road_density_km_km2, 2), round((float) $r->industry_ha, 2), $r->valid_months,
                    ]));
                }
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
