<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpatialFeature extends Model
{
    protected $fillable = [
        'spatial_layer_id',
        'district_id',
        'source_fid',
        'name',
        'properties',
        'geom_geojson',
        'geom_valid',
        'geom_fix_note',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'geom_geojson' => 'array',
            'geom_valid' => 'boolean',
        ];
    }

    public function layer(): BelongsTo
    {
        return $this->belongsTo(SpatialLayer::class, 'spatial_layer_id');
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }
}
