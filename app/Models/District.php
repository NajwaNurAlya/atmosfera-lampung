<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class District extends Model
{
    protected $fillable = [
        'code',
        'source_fid',
        'name',
        'regency',
        'area_km2',
        'road_km',
        'main_road_km',
        'road_density_km_km2',
        'spbu_count',
        'industry_ha',
        'industry_pct_area',
        'industry_present',
        'dist_industry_centroid_km',
        'dist_industry_edge_km',
        'dist_port_centroid_km',
        'dist_port_edge_km',
        'in_port_buffer_edge',
        'in_port_buffer_centroid',
        'pct_area_in_buffer',
        'centroid_lat',
        'centroid_lng',
        'geom_geojson',
        'geom_valid',
        'geom_fix_note',
    ];

    protected function casts(): array
    {
        return [
            'industry_present' => 'boolean',
            'in_port_buffer_edge' => 'boolean',
            'in_port_buffer_centroid' => 'boolean',
            'geom_geojson' => 'array',
            'geom_valid' => 'boolean',
        ];
    }

    public function observations(): HasMany
    {
        return $this->hasMany(No2Observation::class);
    }

    public function spatialFeatures(): HasMany
    {
        return $this->hasMany(SpatialFeature::class);
    }
}
