<?php

namespace App\Console\Commands;

use App\Models\BaselineResearchStat;
use App\Models\Dataset;
use App\Models\DatasetVersion;
use App\Models\District;
use App\Models\No2Observation;
use App\Models\SpatialFeature;
use App\Models\SpatialLayer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportGisDataCommand extends Command
{
    protected $signature = 'gis:import
        {--path= : Path root folder PROYEK_GIS_NO2_SIAP}
        {--skip-all-roads : Lewati impor layer jalan_semua (42.333 fitur) jika ingin cepat}';

    protected $description = 'Impor idempoten data GIS asli (kecamatan, NO2 bulanan 2021-2025, layer spasial, dan statistik dasar)';

    public function handle(): int
    {
        $basePath = $this->option('path')
            ?: env('GIS_SOURCE_PATH')
            ?: base_path('../PROYEK_GIS_NO2_SIAP_QGIS/PROYEK_GIS_NO2_SIAP');

        $basePath = rtrim(str_replace('\\', '/', $basePath), '/');

        if (! is_dir($basePath)) {
            $this->error("Folder sumber data tidak ditemukan: {$basePath}");
            return self::FAILURE;
        }

        $this->info("Mengimpor data dari: {$basePath}");

        $hasPostgis = $this->hasPostgis();
        $this->line('Status PostGIS: ' . ($hasPostgis ? 'AKTIF' : 'TIDAK TERPASANG (menggunakan penyimpanan jsonb GeoJSON)'));

        $districtMap = $this->importDistricts($basePath, $hasPostgis);
        $this->importMonthlyNo2($basePath, $districtMap);
        $this->importSpatialLayers($basePath, $districtMap, $hasPostgis);
        $this->importBaselineStats($basePath);

        $this->info('Impor data GIS selesai dengan sukses.');
        return self::SUCCESS;
    }

    private function hasPostgis(): bool
    {
        if (DB::getDriverName() !== 'pgsql') {
            return false;
        }
        $ext = DB::selectOne("SELECT 1 AS ok FROM pg_extension WHERE extname = 'postgis'");
        return (bool) $ext;
    }

    /**
     * @return array<string, District> keyed by "NAME|REGENCY"
     */
    private function importDistricts(string $basePath, bool $hasPostgis): array
    {
        $file = "{$basePath}/08_EKSPOR_GEOJSON/kecamatan_no2.geojson";
        $json = json_decode(file_get_contents($file), true);
        $features = $json['features'] ?? [];

        $this->info('Mengimpor kecamatan: ' . count($features) . ' fitur...');
        $map = [];

        DB::transaction(function () use ($features, &$map, $hasPostgis) {
            foreach ($features as $feature) {
                $props = $feature['properties'] ?? [];
                $geom = $feature['geometry'] ?? null;
                $name = trim((string) ($props['WADMKC'] ?? ''));
                $regency = trim((string) ($props['WADMKK'] ?? ''));

                if ($name === '' || $regency === '' || ! $geom) {
                    continue;
                }

                $prefix = str_contains(strtolower($regency), 'bandar lampung') ? 'KBL' : 'LSL';
                $code = $prefix . '-' . strtoupper(Str::slug($name, '-'));
                [$lat, $lng] = $this->computeGeometryCentroid($geom);

                $district = District::updateOrCreate(
                    ['name' => $name, 'regency' => $regency],
                    [
                        'code' => $code,
                        'source_fid' => isset($props['fid']) ? (int) $props['fid'] : null,
                        'area_km2' => (float) ($props['luas_km2'] ?? 0),
                        'road_km' => (float) ($props['jalan_km'] ?? 0),
                        'main_road_km' => (float) ($props['jalan_utama_km'] ?? 0),
                        'road_density_km_km2' => (float) ($props['kerapatan_jalan_km_km2'] ?? 0),
                        'spbu_count' => (int) ($props['spbu_n'] ?? 0),
                        'industry_ha' => (float) ($props['industri_ha'] ?? 0),
                        'industry_pct_area' => (float) ($props['industri_persen_luas'] ?? 0),
                        'industry_present' => (bool) ($props['industri_ada'] ?? false),
                        'dist_industry_centroid_km' => isset($props['jarak_industri_centroid_km']) ? (float) $props['jarak_industri_centroid_km'] : null,
                        'dist_industry_edge_km' => isset($props['jarak_industri_tepi_km']) ? (float) $props['jarak_industri_tepi_km'] : null,
                        'dist_port_centroid_km' => isset($props['jarak_pelabuhan_centroid_km']) ? (float) $props['jarak_pelabuhan_centroid_km'] : null,
                        'dist_port_edge_km' => isset($props['jarak_pelabuhan_tepi_km']) ? (float) $props['jarak_pelabuhan_tepi_km'] : null,
                        'in_port_buffer_edge' => (bool) ($props['dalam_buffer5km_tepi'] ?? false),
                        'in_port_buffer_centroid' => (bool) ($props['dalam_buffer5km_centroid'] ?? false),
                        'pct_area_in_buffer' => (float) ($props['persen_luas_dalam_buffer'] ?? 0),
                        'centroid_lat' => $lat,
                        'centroid_lng' => $lng,
                        'geom_geojson' => $geom,
                        'geom_valid' => true,
                    ]
                );

                if ($hasPostgis) {
                    $gjStr = json_encode($geom);
                    DB::statement(
                        'UPDATE districts SET geom = ST_Multi(ST_CollectionExtract(ST_MakeValid(ST_SetSRID(ST_GeomFromGeoJSON(?), 4326)), 3)) WHERE id = ?',
                        [$gjStr, $district->id]
                    );
                }

                $map[$this->districtKey($name, $regency)] = $district;
            }
        });

        $this->line('  -> Kecamatan tersimpan: ' . count($map) . ' (termasuk pembedaan Rajabasa [KBL] vs Raja Basa [LSL]).');
        return $map;
    }

    private function importMonthlyNo2(string $basePath, array $districtMap): void
    {
        $csvFile = "{$basePath}/01_DATA_NO2/NO2_Kecamatan_GABUNG_FINAL.csv";
        $handle = fopen($csvFile, 'r');
        $header = fgetcsv($handle);

        $grouped = [];
        $unmatched = [];

        while (($row = fgetcsv($handle)) !== false) {
            $assoc = array_combine($header, $row);
            $name = trim((string) ($assoc['WADMKC'] ?? ''));
            $regency = trim((string) ($assoc['WADMKK'] ?? ''));
            $year = (int) ($assoc['tahun'] ?? 0);
            $month = (int) round((float) ($assoc['bulan'] ?? 0));
            $valRaw = $assoc['mean'] ?? null;

            $key = $this->districtKey($name, $regency);
            if (! isset($districtMap[$key])) {
                $unmatched[] = "{$name} ({$regency})";
                continue;
            }

            $val = ($valRaw === null || $valRaw === '') ? null : (float) $valRaw;
            $periodKey = sprintf('%04d-%02d', $year, $month);
            $grouped[$periodKey]['year'] = $year;
            $grouped[$periodKey]['month'] = $month;
            $grouped[$periodKey]['rows'][$districtMap[$key]->id] = $val;
        }
        fclose($handle);

        if ($unmatched !== []) {
            $this->warn('Wilayah tidak cocok: ' . implode(', ', array_unique($unmatched)));
        }

        $this->info('Mengimpor dataset NO2 bulanan: ' . count($grouped) . ' periode...');
        $totalObs = 0;

        DB::transaction(function () use ($grouped, &$totalObs) {
            foreach ($grouped as $periodKey => $payload) {
                $dataset = Dataset::withTrashed()->firstOrNew([
                    'year' => $payload['year'],
                    'month' => $payload['month'],
                    'data_type' => Dataset::TYPE_OBSERVASI,
                ]);

                if ($dataset->trashed()) {
                    $dataset->restore();
                }

                $dataset->period_key = $periodKey;
                $dataset->save();

                $version = DatasetVersion::firstOrCreate(
                    [
                        'dataset_id' => $dataset->id,
                        'version_number' => 1,
                    ],
                    [
                        'status' => DatasetVersion::STATUS_PUBLISHED,
                        'source_name' => 'COPERNICUS/S5P/OFFL/L3_NO2',
                        'input_unit' => 'mol/m2',
                        'canonical_unit' => 'mol/m2',
                        'notes' => 'Impor awal data observasi Sentinel-5P OFFL L3 (2021–2025).',
                        'validation_status' => DatasetVersion::VALIDATION_PASSED_WITH_WARNINGS,
                        'published_at' => now(),
                    ]
                );

                $negativeCount = 0;
                foreach ($payload['rows'] as $districtId => $val) {
                    $isNeg = $val !== null && $val < 0;
                    if ($isNeg) {
                        $negativeCount++;
                    }
                    No2Observation::updateOrCreate(
                        [
                            'dataset_version_id' => $version->id,
                            'district_id' => $districtId,
                        ],
                        [
                            'value_mol_m2' => $val,
                            'is_negative' => $isNeg,
                            'unavailable_reason' => null,
                        ]
                    );
                    $totalObs++;
                }

                $version->update([
                    'content_hash' => $version->computeContentHash(),
                    'validated_at' => $version->validated_at ?? now(),
                    'validation_status' => $negativeCount > 0
                        ? DatasetVersion::VALIDATION_PASSED_WITH_WARNINGS
                        : DatasetVersion::VALIDATION_PASSED,
                    'validation_summary' => [
                        'total_districts' => count($payload['rows']),
                        'valid_count' => count($payload['rows']),
                        'null_count' => 0,
                        'negative_count' => $negativeCount,
                        'errors' => [],
                        'warnings' => $negativeCount > 0
                            ? ["Terdapat {$negativeCount} nilai negatif dipertahankan sesuai data asli Sentinel-5P."]
                            : [],
                    ],
                ]);

                if ($dataset->active_version_id === null) {
                    $dataset->update(['active_version_id' => $version->id]);
                }
            }
        });

        $this->line("  -> Pengamatan NO2 tersimpan/diperbarui: {$totalObs} baris.");
    }

    private function importSpatialLayers(string $basePath, array $districtMap, bool $hasPostgis): void
    {
        $layers = [
            [
                'slug' => 'fasilitas_pelabuhan',
                'file' => 'fasilitas_pelabuhan.geojson',
                'name' => 'Fasilitas Pelabuhan (Digitasi Mandiri)',
                'category' => 'pelabuhan',
                'geometry_type' => 'Polygon',
                'source_name' => 'Digitasi mandiri dari citra',
                'is_self_digitized' => true,
                'name_field' => 'nama',
            ],
            [
                'slug' => 'pelabuhan_buffer5km',
                'file' => 'pelabuhan_buffer5km.geojson',
                'name' => 'Buffer Pelabuhan 5 km',
                'category' => 'analisis',
                'geometry_type' => 'MultiPolygon',
                'source_name' => 'Analisis buffer 5 km (EPSG:32748 -> EPSG:4326)',
                'is_self_digitized' => false,
                'name_field' => 'buffer_km',
            ],
            [
                'slug' => 'spbu',
                'file' => 'spbu.geojson',
                'name' => 'Titik SPBU',
                'category' => 'energi',
                'geometry_type' => 'Point',
                'source_name' => 'OpenStreetMap / Overpass',
                'is_self_digitized' => false,
                'name_field' => 'name',
            ],
            [
                'slug' => 'kawasan_industri',
                'file' => 'kawasan_industri.geojson',
                'name' => 'Kawasan Industri',
                'category' => 'industri',
                'geometry_type' => 'MultiPolygon',
                'source_name' => 'PALAPA (Data Sekunder)',
                'is_self_digitized' => false,
                'name_field' => 'NAMOBJ',
            ],
            [
                'slug' => 'jalan_utama',
                'file' => 'jalan_utama.geojson',
                'name' => 'Jaringan Jalan Utama',
                'category' => 'transportasi',
                'geometry_type' => 'LineString',
                'source_name' => 'OpenStreetMap (motorway–tertiary)',
                'is_self_digitized' => false,
                'name_field' => 'name',
            ],
            [
                'slug' => 'jalan_semua',
                'file' => 'jalan_semua.geojson',
                'name' => 'Jaringan Seluruh Jalan (Detail Opsional)',
                'category' => 'transportasi',
                'geometry_type' => 'LineString',
                'source_name' => 'OpenStreetMap (semua jalan kendaraan)',
                'is_self_digitized' => false,
                'name_field' => 'name',
            ],
        ];

        $districtByName = [];
        foreach ($districtMap as $d) {
            $districtByName[strtolower($d->name)][] = $d;
        }

        foreach ($layers as $cfg) {
            if ($cfg['slug'] === 'jalan_semua' && $this->option('skip-all-roads')) {
                $this->line('  -> Melewati jalan_semua (--skip-all-roads).');
                continue;
            }

            $file = "{$basePath}/08_EKSPOR_GEOJSON/{$cfg['file']}";
            if (! file_exists($file)) {
                $this->warn("File layer tidak ditemukan: {$file}");
                continue;
            }

            $json = json_decode(file_get_contents($file), true);
            $features = $json['features'] ?? [];
            $this->info("Mengimpor layer {$cfg['slug']}: " . count($features) . ' fitur...');

            DB::transaction(function () use ($cfg, $features, $districtByName, $hasPostgis) {
                $layer = SpatialLayer::updateOrCreate(
                    ['slug' => $cfg['slug']],
                    [
                        'name' => $cfg['name'],
                        'category' => $cfg['category'],
                        'geometry_type' => $cfg['geometry_type'],
                        'source_name' => $cfg['source_name'],
                        'is_self_digitized' => $cfg['is_self_digitized'],
                        'feature_count' => count($features),
                        'crs' => 'EPSG:4326',
                        'metadata' => ['file' => $cfg['file']],
                    ]
                );

                // Idempotent replace for spatial_features of this layer
                SpatialFeature::where('spatial_layer_id', $layer->id)->delete();

                $now = now()->toDateTimeString();
                $batch = [];
                foreach ($features as $idx => $feat) {
                    $props = $feat['properties'] ?? [];
                    $geom = $feat['geometry'] ?? null;
                    if (! $geom) {
                        continue;
                    }

                    $kecName = trim((string) ($props['WADMKC'] ?? $props['kecamatan'] ?? ''));
                    $districtId = null;
                    if ($kecName !== '' && isset($districtByName[strtolower($kecName)]) && count($districtByName[strtolower($kecName)]) === 1) {
                        $districtId = $districtByName[strtolower($kecName)][0]->id;
                    }

                    $featName = $props[$cfg['name_field']] ?? $props['nama'] ?? $props['name'] ?? null;

                    $batch[] = [
                        'spatial_layer_id' => $layer->id,
                        'district_id' => $districtId,
                        'source_fid' => isset($props['fid']) ? (int) $props['fid'] : ($idx + 1),
                        'name' => $featName !== null ? Str::limit((string) $featName, 195, '') : null,
                        'properties' => json_encode($props),
                        'geom_geojson' => json_encode($geom),
                        'geom_valid' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    if (count($batch) >= 500) {
                        DB::table('spatial_features')->insert($batch);
                        $batch = [];
                    }
                }

                if ($batch !== []) {
                    DB::table('spatial_features')->insert($batch);
                }

                if ($hasPostgis) {
                    DB::statement(
                        'UPDATE spatial_features SET geom = ST_MakeValid(ST_SetSRID(ST_GeomFromGeoJSON(geom_geojson::text), 4326)) WHERE spatial_layer_id = ? AND geom IS NULL',
                        [$layer->id]
                    );
                }
            });
        }
    }

    private function importBaselineStats(string $basePath): void
    {
        $spearmanFile = "{$basePath}/06_ANALISIS/hasil_korelasi_spearman.csv";
        $mannFile = "{$basePath}/06_ANALISIS/hasil_uji_dalam_vs_luar.csv";

        $spearman = $this->readCsvAssoc($spearmanFile);
        $mann = $this->readCsvAssoc($mannFile);

        BaselineResearchStat::updateOrCreate(
            ['key' => 'spearman_2021_2025'],
            [
                'title' => 'Uji Korelasi Spearman Faktor Spasial vs Rata-rata NO₂',
                'coverage_label' => '2021–2025',
                'payload' => $spearman,
                'methodology_note' => 'Koreksi perbandingan ganda Holm pada α = 0,05 (n = 37 kecamatan). Korelasi tidak membuktikan hubungan kausal.',
            ]
        );

        BaselineResearchStat::updateOrCreate(
            ['key' => 'mann_whitney_2021_2025'],
            [
                'title' => 'Uji Mann-Whitney Dua Arah (Dalam vs Luar Area/Buffer)',
                'coverage_label' => '2021–2025',
                'payload' => $mann,
                'methodology_note' => 'Membedakan kecamatan bersinggungan dengan buffer 5 km pelabuhan (20 kecamatan) dan centroid di dalam buffer (12 kecamatan).',
            ]
        );

        BaselineResearchStat::updateOrCreate(
            ['key' => 'morans_i_2021_2025'],
            [
                'title' => 'Autokorelasi Spasial Global Moran’s I',
                'coverage_label' => '2021–2025',
                'payload' => [
                    'morans_i' => 0.608,
                    'p_permutation' => 0.0001,
                    'n' => 37,
                    'islands' => 0,
                ],
                'methodology_note' => 'Menunjukkan pengelompokan spasial signifikan pada rata-rata kolom NO₂ troposferik 2021–2025.',
            ]
        );

        $this->line('  -> Statistik dasar penelitian (cakupan 2021–2025) tersimpan.');
    }

    private function readCsvAssoc(string $path): array
    {
        if (! file_exists($path)) {
            return [];
        }
        $h = fopen($path, 'r');
        $hdr = fgetcsv($h);
        $rows = [];
        while (($r = fgetcsv($h)) !== false) {
            if (count($r) === count($hdr)) {
                $rows[] = array_combine($hdr, $r);
            }
        }
        fclose($h);
        return $rows;
    }

    private function districtKey(string $name, string $regency): string
    {
        return mb_strtolower(trim($name)) . '|' . mb_strtolower(trim($regency));
    }

    private function computeGeometryCentroid(array $geom): array
    {
        $coords = [];
        $walk = function ($arr) use (&$walk, &$coords) {
            if (! is_array($arr)) {
                return;
            }
            if (isset($arr[0], $arr[1]) && is_numeric($arr[0]) && is_numeric($arr[1])) {
                $coords[] = [(float) $arr[0], (float) $arr[1]];
                return;
            }
            foreach ($arr as $child) {
                $walk($child);
            }
        };
        $walk($geom['coordinates'] ?? []);
        if ($coords === []) {
            return [-5.45, 105.26];
        }
        $sumLng = 0.0;
        $sumLat = 0.0;
        foreach ($coords as [$lng, $lat]) {
            $sumLng += $lng;
            $sumLat += $lat;
        }
        $n = count($coords);
        return [round($sumLat / $n, 6), round($sumLng / $n, 6)];
    }
}
