<?php

namespace App\Services;

use App\Models\Dataset;
use App\Models\DatasetVersion;
use App\Models\District;
use App\Models\No2Observation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class No2QueryService
{
    public const CACHE_VERSION_KEY = 'atmosfera_public_cache_version';

    public static function cacheVersion(): int
    {
        return (int) Cache::get(self::CACHE_VERSION_KEY, 1);
    }

    public static function bumpCache(): void
    {
        Cache::put(self::CACHE_VERSION_KEY, self::cacheVersion() + 1, now()->addDays(7));
    }

    /**
     * Get all published periods (never includes drafts, unpublished, or soft-deleted datasets).
     */
    public function getAvailablePeriods(?string $dataType = null): array
    {
        $query = Dataset::query()
            ->published()
            ->with(['activeVersion:id,dataset_id,version_number,source_name,published_at,validation_summary'])
            ->orderBy('year')
            ->orderBy('month');

        if ($dataType !== null && in_array($dataType, [Dataset::TYPE_OBSERVASI, Dataset::TYPE_SIMULASI], true)) {
            $query->where('data_type', $dataType);
        }

        $datasets = $query->get();

        $years = [];
        $periods = [];

        foreach ($datasets as $ds) {
            $years[$ds->year][$ds->data_type][] = $ds->month;
            $periods[] = [
                'id' => $ds->id,
                'year' => $ds->year,
                'month' => $ds->month,
                'period_key' => $ds->period_key,
                'label' => $ds->period_label,
                'data_type' => $ds->data_type,
                'version_number' => $ds->activeVersion?->version_number,
                'source_name' => $ds->activeVersion?->source_name,
                'published_at' => $ds->activeVersion?->published_at?->toIso8601String(),
            ];
        }

        $yearSummaries = [];
        foreach ($years as $year => $byType) {
            foreach ($byType as $type => $months) {
                $uniqueMonths = array_values(array_unique($months));
                sort($uniqueMonths);
                $yearSummaries[] = [
                    'year' => (int) $year,
                    'data_type' => $type,
                    'months_count' => count($uniqueMonths),
                    'is_partial' => count($uniqueMonths) < 12,
                    'coverage_label' => count($uniqueMonths) . '/12 bulan',
                ];
            }
        }

        return [
            'periods' => $periods,
            'years' => $yearSummaries,
        ];
    }

    /**
     * Compute choropleth values for all 37 districts in µmol/m² (converted from canonical mol/m²).
     */
    public function getChoroplethData(array $params): array
    {
        $mode = $params['mode'] ?? 'average'; // average | yearly | monthly | change
        $dataType = $this->normalizeDataType($params['data_type'] ?? Dataset::TYPE_OBSERVASI);
        $bufferBasis = ($params['buffer_basis'] ?? 'edge') === 'centroid' ? 'centroid' : 'edge';
        $bufferGroup = $params['buffer_group'] ?? 'all'; // all | inside | outside

        $districts = District::query()
            ->orderBy('regency')
            ->orderBy('name')
            ->get([
                'id', 'code', 'name', 'regency', 'area_km2', 'road_density_km_km2',
                'spbu_count', 'industry_ha', 'in_port_buffer_edge', 'in_port_buffer_centroid',
                'pct_area_in_buffer', 'centroid_lat', 'centroid_lng',
            ]);

        $valuesByDistrict = [];
        $meta = [
            'mode' => $mode,
            'data_type' => $dataType,
            'unit' => 'µmol/m²',
            'period_label' => '',
            'is_partial' => false,
            'coverage_note' => null,
            'available_period_fallback' => null,
        ];

        if ($mode === 'monthly') {
            $periodKey = $params['period'] ?? null;
            $ds = $this->findPublishedPeriod($periodKey, $dataType);
            if (! $ds) {
                $latest = Dataset::published()->where('data_type', $dataType)->orderByDesc('year')->orderByDesc('month')->first();
                $meta['period_unavailable'] = true;
                $meta['available_period_fallback'] = $latest ? [
                    'period_key' => $latest->period_key,
                    'label' => $latest->period_label,
                    'data_type' => $latest->data_type,
                ] : null;
                $meta['period_label'] = ($periodKey ?: 'Periode') . ' (tidak tersedia)';
            } else {
                $meta['period_label'] = $ds->period_label;
                $meta['period_key'] = $ds->period_key;
                $obs = No2Observation::where('dataset_version_id', $ds->active_version_id)
                    ->get(['district_id', 'value_mol_m2', 'unavailable_reason']);
                foreach ($obs as $o) {
                    $valuesByDistrict[$o->district_id] = [
                        'value' => $o->value_mol_m2 === null ? null : round($o->value_mol_m2 * 1e6, 4),
                        'reason' => $o->unavailable_reason,
                    ];
                }
            }
        } elseif ($mode === 'yearly') {
            $year = (int) ($params['year'] ?? 2025);
            $versionIds = $this->publishedVersionIdsForYear($year, $dataType);
            $monthCount = count($versionIds);
            $meta['year'] = $year;
            $meta['months_count'] = $monthCount;
            $meta['is_partial'] = $monthCount > 0 && $monthCount < 12;
            $meta['period_label'] = "Tahunan {$year}" . ($meta['is_partial'] ? " (parsial {$monthCount}/12 bln)" : ' (12 bulan)');
            if ($monthCount > 0) {
                $rows = No2Observation::query()
                    ->whereIn('dataset_version_id', $versionIds)
                    ->whereNotNull('value_mol_m2')
                    ->select('district_id', DB::raw('AVG(value_mol_m2) as avg_mol'), DB::raw('COUNT(*) as n'))
                    ->groupBy('district_id')
                    ->get();
                foreach ($rows as $r) {
                    $valuesByDistrict[$r->district_id] = [
                        'value' => round(((float) $r->avg_mol) * 1e6, 4),
                        'n' => (int) $r->n,
                    ];
                }
            }
        } elseif ($mode === 'change') {
            $startYear = (int) ($params['start_year'] ?? 2021);
            $endYear = (int) ($params['end_year'] ?? 2025);
            $vStart = $this->publishedVersionIdsForYear($startYear, $dataType);
            $vEnd = $this->publishedVersionIdsForYear($endYear, $dataType);
            $meta['start_year'] = $startYear;
            $meta['end_year'] = $endYear;
            $meta['period_label'] = "Perubahan {$endYear} − {$startYear}";
            if (count($vStart) < 12 || count($vEnd) < 12) {
                $meta['is_partial'] = true;
                $meta['coverage_note'] = sprintf('Cakupan %d: %d/12 bln; %d: %d/12 bln.', $startYear, count($vStart), $endYear, count($vEnd));
            }
            if ($vStart !== [] && $vEnd !== []) {
                $startMap = No2Observation::whereIn('dataset_version_id', $vStart)
                    ->whereNotNull('value_mol_m2')
                    ->select('district_id', DB::raw('AVG(value_mol_m2) as avg_mol'))
                    ->groupBy('district_id')
                    ->pluck('avg_mol', 'district_id');
                $endMap = No2Observation::whereIn('dataset_version_id', $vEnd)
                    ->whereNotNull('value_mol_m2')
                    ->select('district_id', DB::raw('AVG(value_mol_m2) as avg_mol'))
                    ->groupBy('district_id')
                    ->pluck('avg_mol', 'district_id');

                foreach ($districts as $d) {
                    if (isset($startMap[$d->id], $endMap[$d->id])) {
                        $diff = (((float) $endMap[$d->id]) - ((float) $startMap[$d->id])) * 1e6;
                        $valuesByDistrict[$d->id] = ['value' => round($diff, 4)];
                    }
                }
            }
        } else {
            // average mode across published periods in optional range
            $startPeriod = $params['start_period'] ?? null;
            $endPeriod = $params['end_period'] ?? null;
            $dsQuery = Dataset::published()->where('data_type', $dataType);
            if ($startPeriod) {
                $dsQuery->where('period_key', '>=', $startPeriod);
            }
            if ($endPeriod) {
                $dsQuery->where('period_key', '<=', $endPeriod);
            }
            $dsList = $dsQuery->orderBy('period_key')->get(['id', 'period_key', 'active_version_id']);
            $versionIds = $dsList->pluck('active_version_id')->filter()->values()->all();
            $minP = $dsList->first()?->period_key ?? '2021-01';
            $maxP = $dsList->last()?->period_key ?? '2025-12';
            $meta['period_label'] = "Rata-rata {$minP} s.d. {$maxP} (" . count($versionIds) . ' bulan)';
            $meta['months_count'] = count($versionIds);

            if ($versionIds !== []) {
                $rows = No2Observation::whereIn('dataset_version_id', $versionIds)
                    ->whereNotNull('value_mol_m2')
                    ->select('district_id', DB::raw('AVG(value_mol_m2) as avg_mol'), DB::raw('COUNT(*) as n'))
                    ->groupBy('district_id')
                    ->get();
                foreach ($rows as $r) {
                    $valuesByDistrict[$r->district_id] = [
                        'value' => round(((float) $r->avg_mol) * 1e6, 4),
                        'n' => (int) $r->n,
                    ];
                }
            }
        }

        // Fixed class breaks per mode/variable so comparing periods uses the same scale
        $breaks = $mode === 'change'
            ? [
                ['min' => null, 'max' => -6.0, 'color' => '#1D4ED8', 'label' => '< −6,0'],
                ['min' => -6.0, 'max' => -2.0, 'color' => '#60A5FA', 'label' => '−6,0 s.d. −2,0'],
                ['min' => -2.0, 'max' => 0.0, 'color' => '#DBEAFE', 'label' => '−2,0 s.d. 0,0'],
                ['min' => 0.0, 'max' => 2.0, 'color' => '#FEE2E2', 'label' => '0,0 s.d. +2,0'],
                ['min' => 2.0, 'max' => null, 'color' => '#DC2626', 'label' => '> +2,0'],
            ]
            : [
                ['min' => null, 'max' => 18.0, 'color' => '#FEF08A', 'label' => '< 18,0'],
                ['min' => 18.0, 'max' => 24.0, 'color' => '#FDBA74', 'label' => '18,0 – 24,0'],
                ['min' => 24.0, 'max' => 30.0, 'color' => '#FB923C', 'label' => '24,0 – 30,0'],
                ['min' => 30.0, 'max' => 38.0, 'color' => '#DC2626', 'label' => '30,0 – 38,0'],
                ['min' => 38.0, 'max' => null, 'color' => '#7F1D1D', 'label' => '> 38,0'],
            ];

        $items = [];
        $insideEdgeCount = 0;
        $insideCentroidCount = 0;

        foreach ($districts as $d) {
            if ($d->in_port_buffer_edge) {
                $insideEdgeCount++;
            }
            if ($d->in_port_buffer_centroid) {
                $insideCentroidCount++;
            }

            $inBuffer = $bufferBasis === 'centroid' ? $d->in_port_buffer_centroid : $d->in_port_buffer_edge;
            $matchesFilter = match ($bufferGroup) {
                'inside' => $inBuffer,
                'outside' => ! $inBuffer,
                default => true,
            };

            $valEntry = $valuesByDistrict[$d->id] ?? ['value' => null];
            $val = $valEntry['value'];

            $items[$d->id] = [
                'district_id' => $d->id,
                'code' => $d->code,
                'name' => $d->name,
                'regency' => $d->regency,
                'value_umol' => $val,
                'unavailable_reason' => $valEntry['reason'] ?? null,
                'color' => $this->classifyColor($val, $breaks),
                'matches_filter' => $matchesFilter,
                'in_port_buffer_edge' => $d->in_port_buffer_edge,
                'in_port_buffer_centroid' => $d->in_port_buffer_centroid,
                'pct_area_in_buffer' => round($d->pct_area_in_buffer, 2),
                'spbu_count' => $d->spbu_count,
                'industry_ha' => round($d->industry_ha, 2),
                'road_density_km_km2' => round($d->road_density_km_km2, 2),
                'centroid_lat' => $d->centroid_lat,
                'centroid_lng' => $d->centroid_lng,
            ];
        }

        return [
            'meta' => $meta,
            'breaks' => $breaks,
            'buffer_counts' => [
                'edge_inside' => $insideEdgeCount,
                'centroid_inside' => $insideCentroidCount,
                'total' => $districts->count(),
            ],
            'items' => $items,
        ];
    }

    public function getDistrictProfile(District $district, string $dataType = Dataset::TYPE_OBSERVASI): array
    {
        $dataType = $this->normalizeDataType($dataType);

        $series = DB::table('no2_observations as o')
            ->join('dataset_versions as dv', 'dv.id', '=', 'o.dataset_version_id')
            ->join('datasets as ds', 'ds.active_version_id', '=', 'dv.id')
            ->whereNull('ds.deleted_at')
            ->where('dv.status', DatasetVersion::STATUS_PUBLISHED)
            ->where('ds.data_type', $dataType)
            ->where('o.district_id', $district->id)
            ->orderBy('ds.year')
            ->orderBy('ds.month')
            ->get([
                'ds.year', 'ds.month', 'ds.period_key', 'ds.data_type',
                'o.value_mol_m2', 'o.is_negative', 'o.unavailable_reason',
            ]);

        $monthly = [];
        $byYear = [];
        foreach ($series as $row) {
            $umol = $row->value_mol_m2 === null ? null : round(((float) $row->value_mol_m2) * 1e6, 4);
            $monthly[] = [
                'period_key' => $row->period_key,
                'year' => (int) $row->year,
                'month' => (int) $row->month,
                'value_umol' => $umol,
                'is_negative' => (bool) $row->is_negative,
                'unavailable_reason' => $row->unavailable_reason,
            ];
            if ($umol !== null) {
                $byYear[$row->year][] = $umol;
            }
        }

        $annual = [];
        foreach ($byYear as $yr => $vals) {
            $annual[] = [
                'year' => (int) $yr,
                'mean_umol' => round(array_sum($vals) / count($vals), 2),
                'months_count' => count($vals),
                'is_partial' => count($vals) < 12,
            ];
        }

        $allVals = array_values(array_filter(array_column($monthly, 'value_umol'), fn ($v) => $v !== null));
        $overallMean = $allVals !== [] ? round(array_sum($allVals) / count($allVals), 2) : null;

        return [
            'district' => [
                'id' => $district->id,
                'code' => $district->code,
                'name' => $district->name,
                'regency' => $district->regency,
                'area_km2' => round($district->area_km2, 2),
                'road_km' => round($district->road_km, 2),
                'main_road_km' => round($district->main_road_km, 2),
                'road_density_km_km2' => round($district->road_density_km_km2, 2),
                'spbu_count' => $district->spbu_count,
                'industry_ha' => round($district->industry_ha, 2),
                'industry_pct_area' => round($district->industry_pct_area, 2),
                'dist_industry_centroid_km' => $district->dist_industry_centroid_km !== null ? round($district->dist_industry_centroid_km, 2) : null,
                'dist_port_centroid_km' => $district->dist_port_centroid_km !== null ? round($district->dist_port_centroid_km, 2) : null,
                'dist_port_edge_km' => $district->dist_port_edge_km !== null ? round($district->dist_port_edge_km, 2) : null,
                'in_port_buffer_edge' => $district->in_port_buffer_edge,
                'in_port_buffer_centroid' => $district->in_port_buffer_centroid,
                'pct_area_in_buffer' => round($district->pct_area_in_buffer, 2),
                'centroid_lat' => $district->centroid_lat,
                'centroid_lng' => $district->centroid_lng,
            ],
            'data_type' => $dataType,
            'overall_mean_umol' => $overallMean,
            'observation_count' => count($allVals),
            'annual' => $annual,
            'monthly' => $monthly,
        ];
    }

    /**
     * Query trends, climatology, comparison (max 3 districts), and paginated/sorted table rows.
     */
    public function getTrendsAndTableData(array $filters): array
    {
        $level = $filters['level'] ?? 'average'; // monthly | yearly | average
        if (! in_array($level, ['monthly', 'yearly', 'average'], true)) {
            $level = 'average';
        }
        $dataType = $this->normalizeDataType($filters['data_type'] ?? Dataset::TYPE_OBSERVASI);
        $regency = $filters['regency'] ?? '';
        $search = trim((string) ($filters['search'] ?? ''));
        $yearFrom = (int) ($filters['year_from'] ?? 2021);
        $yearTo = (int) ($filters['year_to'] ?? 2025);
        $compareIds = array_slice(array_values(array_filter(array_map('intval', (array) ($filters['compare_ids'] ?? [])))), 0, 3);
        $includeAggregate = (bool) ($filters['include_aggregate'] ?? true);

        // Base published observations in year range
        $obsQuery = DB::table('no2_observations as o')
            ->join('dataset_versions as dv', 'dv.id', '=', 'o.dataset_version_id')
            ->join('datasets as ds', 'ds.active_version_id', '=', 'dv.id')
            ->join('districts as d', 'd.id', '=', 'o.district_id')
            ->whereNull('ds.deleted_at')
            ->where('dv.status', DatasetVersion::STATUS_PUBLISHED)
            ->where('ds.data_type', $dataType)
            ->whereBetween('ds.year', [$yearFrom, $yearTo]);

        if ($regency !== '' && $regency !== 'all') {
            $obsQuery->where('d.regency', $regency);
        }

        // Annual aggregate chart (all selected districts)
        $annualSummary = (clone $obsQuery)
            ->whereNotNull('o.value_mol_m2')
            ->select(
                'ds.year',
                DB::raw('AVG(o.value_mol_m2) * 1000000.0 as mean_umol'),
                DB::raw('MIN(o.value_mol_m2) * 1000000.0 as min_umol'),
                DB::raw('MAX(o.value_mol_m2) * 1000000.0 as max_umol'),
                DB::raw('COUNT(DISTINCT ds.month) as months_count')
            )
            ->groupBy('ds.year')
            ->orderBy('ds.year')
            ->get()
            ->map(fn ($r) => [
                'year' => (int) $r->year,
                'mean_umol' => round((float) $r->mean_umol, 2),
                'min_umol' => round((float) $r->min_umol, 2),
                'max_umol' => round((float) $r->max_umol, 2),
                'months_count' => (int) $r->months_count,
                'is_partial' => (int) $r->months_count < 12,
            ])
            ->values()
            ->all();

        // Monthly climatology (1..12) across selected year range
        $climatology = (clone $obsQuery)
            ->whereNotNull('o.value_mol_m2')
            ->select(
                'ds.month',
                DB::raw('AVG(o.value_mol_m2) * 1000000.0 as mean_umol'),
                DB::raw('COUNT(*) as n')
            )
            ->groupBy('ds.month')
            ->orderBy('ds.month')
            ->get()
            ->map(fn ($r) => [
                'month' => (int) $r->month,
                'mean_umol' => round((float) $r->mean_umol, 2),
                'n' => (int) $r->n,
            ])
            ->values()
            ->all();

        // Comparison series (max 3 districts + optional all-district aggregate)
        $comparisonSeries = [];
        if ($includeAggregate) {
            $aggPts = (clone $obsQuery)
                ->whereNotNull('o.value_mol_m2')
                ->select('ds.period_key', DB::raw('AVG(o.value_mol_m2) * 1000000.0 as mean_umol'))
                ->groupBy('ds.period_key')
                ->orderBy('ds.period_key')
                ->pluck('mean_umol', 'period_key')
                ->map(fn ($v) => round((float) $v, 2))
                ->all();
            $comparisonSeries[] = [
                'label' => 'Agregat Seluruh Wilayah',
                'is_aggregate' => true,
                'data' => $aggPts,
            ];
        }

        if ($compareIds !== []) {
            $compDistricts = District::whereIn('id', $compareIds)->get()->keyBy('id');
            foreach ($compareIds as $cid) {
                if (! isset($compDistricts[$cid])) {
                    continue;
                }
                $d = $compDistricts[$cid];
                $pts = DB::table('no2_observations as o')
                    ->join('dataset_versions as dv', 'dv.id', '=', 'o.dataset_version_id')
                    ->join('datasets as ds', 'ds.active_version_id', '=', 'dv.id')
                    ->whereNull('ds.deleted_at')
                    ->where('dv.status', DatasetVersion::STATUS_PUBLISHED)
                    ->where('ds.data_type', $dataType)
                    ->whereBetween('ds.year', [$yearFrom, $yearTo])
                    ->where('o.district_id', $cid)
                    ->orderBy('ds.period_key')
                    ->get(['ds.period_key', 'o.value_mol_m2'])
                    ->mapWithKeys(fn ($r) => [
                        $r->period_key => $r->value_mol_m2 === null ? null : round(((float) $r->value_mol_m2) * 1e6, 2),
                    ])
                    ->all();

                $comparisonSeries[] = [
                    'district_id' => $d->id,
                    'label' => "{$d->name} ({$d->regency})",
                    'is_aggregate' => false,
                    'data' => $pts,
                ];
            }
        }

        // Table rows strictly matching aggregation level
        $rowsQuery = $this->buildTableQuery($level, $dataType, $yearFrom, $yearTo, $regency, $search);
        $sortBy = $filters['sort_by'] ?? 'default';
        $sortDir = strtolower((string) ($filters['sort_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

        if ($level === 'monthly') {
            $allowedSort = ['name', 'regency', 'period_key', 'value_umol'];
            $col = in_array($sortBy, $allowedSort, true) ? $sortBy : 'period_key';
            $rowsQuery->orderBy($col, $sortDir)->orderBy('name');
        } elseif ($level === 'yearly') {
            $allowedSort = ['name', 'regency', 'year', 'value_umol'];
            $col = in_array($sortBy, $allowedSort, true) ? $sortBy : 'year';
            $rowsQuery->orderBy($col, $sortDir)->orderBy('name');
        } else {
            $allowedSort = ['name', 'regency', 'value_umol', 'spbu_count', 'road_density_km_km2'];
            $col = in_array($sortBy, $allowedSort, true) ? $sortBy : 'value_umol';
            $rowsQuery->orderBy($col, $sortDir);
        }

        $perPage = min(max((int) ($filters['per_page'] ?? 15), 5), 100);
        $paginated = $rowsQuery->paginate($perPage);

        return [
            'filters' => [
                'level' => $level,
                'data_type' => $dataType,
                'regency' => $regency ?: 'all',
                'search' => $search,
                'year_from' => $yearFrom,
                'year_to' => $yearTo,
            ],
            'annual_summary' => $annualSummary,
            'climatology' => $climatology,
            'comparison' => $comparisonSeries,
            'table' => [
                'total' => $paginated->total(),
                'per_page' => $paginated->perPage(),
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'rows' => $paginated->items(),
            ],
        ];
    }

    public function buildTableQuery(
        string $level,
        string $dataType,
        int $yearFrom,
        int $yearTo,
        string $regency,
        string $search
    ) {
        $base = DB::table('no2_observations as o')
            ->join('dataset_versions as dv', 'dv.id', '=', 'o.dataset_version_id')
            ->join('datasets as ds', 'ds.active_version_id', '=', 'dv.id')
            ->join('districts as d', 'd.id', '=', 'o.district_id')
            ->whereNull('ds.deleted_at')
            ->where('dv.status', DatasetVersion::STATUS_PUBLISHED)
            ->where('ds.data_type', $dataType)
            ->whereBetween('ds.year', [$yearFrom, $yearTo]);

        if ($regency !== '' && $regency !== 'all') {
            $base->where('d.regency', $regency);
        }

        if ($search !== '') {
            $like = '%' . mb_strtolower($search) . '%';
            $base->where(function ($q) use ($like) {
                $q->whereRaw('LOWER(d.name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(d.regency) LIKE ?', [$like]);
            });
        }

        if ($level === 'monthly') {
            return $base->select(
                'd.id as district_id',
                'd.code',
                'd.name',
                'd.regency',
                'ds.year',
                'ds.month',
                'ds.period_key',
                'ds.data_type',
                DB::raw('CASE WHEN o.value_mol_m2 IS NULL THEN NULL ELSE ROUND((o.value_mol_m2 * 1000000.0)::numeric, 4) END as value_umol'),
                'o.is_negative',
                'o.unavailable_reason'
            );
        }

        if ($level === 'yearly') {
            return $base->select(
                'd.id as district_id',
                'd.code',
                'd.name',
                'd.regency',
                'ds.year',
                'ds.data_type',
                DB::raw('ROUND((AVG(o.value_mol_m2) * 1000000.0)::numeric, 4) as value_umol'),
                DB::raw('COUNT(o.value_mol_m2) as valid_months'),
                DB::raw('COUNT(*) as total_months')
            )->groupBy('d.id', 'd.code', 'd.name', 'd.regency', 'ds.year', 'ds.data_type');
        }

        return $base->select(
            'd.id as district_id',
            'd.code',
            'd.name',
            'd.regency',
            'd.spbu_count',
            'd.road_density_km_km2',
            'd.industry_ha',
            'd.in_port_buffer_edge',
            'd.in_port_buffer_centroid',
            'ds.data_type',
            DB::raw('ROUND((AVG(o.value_mol_m2) * 1000000.0)::numeric, 4) as value_umol'),
            DB::raw('COUNT(o.value_mol_m2) as valid_months')
        )->groupBy(
            'd.id', 'd.code', 'd.name', 'd.regency', 'd.spbu_count',
            'd.road_density_km_km2', 'd.industry_ha', 'd.in_port_buffer_edge',
            'd.in_port_buffer_centroid', 'ds.data_type'
        );
    }

    public static function escapeCsvCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        $str = (string) $value;
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
            $str = "'" . $str;
        }
        return $str;
    }

    private function normalizeDataType(string $type): string
    {
        return strtoupper($type) === Dataset::TYPE_SIMULASI
            ? Dataset::TYPE_SIMULASI
            : Dataset::TYPE_OBSERVASI;
    }

    private function findPublishedPeriod(?string $periodKey, string $dataType): ?Dataset
    {
        $q = Dataset::published()->where('data_type', $dataType);
        if ($periodKey) {
            $q->where('period_key', $periodKey);
        } else {
            $q->orderByDesc('year')->orderByDesc('month');
        }
        return $q->first();
    }

    private function publishedVersionIdsForYear(int $year, string $dataType): array
    {
        return Dataset::published()
            ->where('year', $year)
            ->where('data_type', $dataType)
            ->pluck('active_version_id')
            ->filter()
            ->values()
            ->all();
    }

    private function classifyColor(?float $value, array $breaks): string
    {
        if ($value === null) {
            return '#9CA3AF';
        }
        foreach ($breaks as $b) {
            $minOk = $b['min'] === null || $value >= $b['min'];
            $maxOk = $b['max'] === null || $value < $b['max'];
            if ($minOk && $maxOk) {
                return $b['color'];
            }
        }
        return '#9CA3AF';
    }
}
