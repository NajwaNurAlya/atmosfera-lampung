<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BaselineResearchStat extends Model
{
    protected $fillable = [
        'key',
        'title',
        'coverage_label',
        'payload',
        'methodology_note',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }
}
