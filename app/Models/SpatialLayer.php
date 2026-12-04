<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpatialLayer extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'category',
        'geometry_type',
        'source_name',
        'is_self_digitized',
        'feature_count',
        'crs',
        'metadata',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_self_digitized' => 'boolean',
            'metadata' => 'array',
        ];
    }

    public function features(): HasMany
    {
        return $this->hasMany(SpatialFeature::class);
    }
}
