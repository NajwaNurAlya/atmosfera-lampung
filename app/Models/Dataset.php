<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Dataset extends Model
{
    use SoftDeletes;

    public const TYPE_OBSERVASI = 'OBSERVASI';
    public const TYPE_SIMULASI = 'SIMULASI';

    protected $fillable = [
        'year',
        'month',
        'period_key',
        'data_type',
        'active_version_id',
        'created_by',
        'updated_by',
    ];

    public function versions(): HasMany
    {
        return $this->hasMany(DatasetVersion::class)->orderByDesc('version_number');
    }

    public function activeVersion(): BelongsTo
    {
        return $this->belongsTo(DatasetVersion::class, 'active_version_id');
    }

    public function latestDraftVersion(): ?DatasetVersion
    {
        return $this->versions()
            ->whereIn('status', [DatasetVersion::STATUS_DRAFT, DatasetVersion::STATUS_VALIDATED])
            ->first();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopePublished($query)
    {
        return $query->whereNotNull('active_version_id')
            ->whereHas('activeVersion', fn ($q) => $q->where('status', DatasetVersion::STATUS_PUBLISHED));
    }

    public function getPeriodLabelAttribute(): string
    {
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        return ($months[$this->month] ?? $this->month) . ' ' . $this->year;
    }
}
