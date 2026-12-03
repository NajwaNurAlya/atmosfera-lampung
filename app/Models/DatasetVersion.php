<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DatasetVersion extends Model
{
    public const STATUS_DRAFT = 'DRAFT';
    public const STATUS_VALIDATED = 'VALIDATED';
    public const STATUS_PUBLISHED = 'PUBLISHED';
    public const STATUS_UNPUBLISHED = 'UNPUBLISHED';
    public const STATUS_ARCHIVED = 'ARCHIVED';

    public const VALIDATION_PENDING = 'PENDING';
    public const VALIDATION_PASSED = 'PASSED';
    public const VALIDATION_PASSED_WITH_WARNINGS = 'PASSED_WITH_WARNINGS';
    public const VALIDATION_FAILED = 'FAILED';

    protected $fillable = [
        'dataset_id',
        'version_number',
        'status',
        'source_name',
        'input_unit',
        'canonical_unit',
        'notes',
        'validation_status',
        'validation_summary',
        'validated_at',
        'validated_by',
        'content_hash',
        'lock_version',
        'published_at',
        'published_by',
        'unpublished_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'validation_summary' => 'array',
            'validated_at' => 'datetime',
            'published_at' => 'datetime',
            'unpublished_at' => 'datetime',
        ];
    }

    public function dataset(): BelongsTo
    {
        return $this->belongsTo(Dataset::class);
    }

    public function observations(): HasMany
    {
        return $this->hasMany(No2Observation::class);
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function computeContentHash(): string
    {
        $dataset = $this->dataset()->withTrashed()->first();
        $rows = $this->observations()
            ->orderBy('district_id')
            ->get(['district_id', 'value_mol_m2', 'unavailable_reason'])
            ->map(fn ($o) => [
                'd' => $o->district_id,
                'v' => $o->value_mol_m2 === null ? null : sprintf('%.15e', $o->value_mol_m2),
                'r' => $o->unavailable_reason,
            ])
            ->all();

        return hash('sha256', json_encode([
            'year' => $dataset?->year,
            'month' => $dataset?->month,
            'data_type' => $dataset?->data_type,
            'input_unit' => $this->input_unit,
            'source_name' => $this->source_name,
            'rows' => $rows,
        ]));
    }
}
