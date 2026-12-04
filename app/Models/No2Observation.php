<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class No2Observation extends Model
{
    protected $fillable = [
        'dataset_version_id',
        'district_id',
        'value_mol_m2',
        'is_negative',
        'unavailable_reason',
    ];

    protected function casts(): array
    {
        return [
            'value_mol_m2' => 'float',
            'is_negative' => 'boolean',
        ];
    }

    public function datasetVersion(): BelongsTo
    {
        return $this->belongsTo(DatasetVersion::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function getValueUmolM2Attribute(): ?float
    {
        return $this->value_mol_m2 === null ? null : $this->value_mol_m2 * 1e6;
    }
}
