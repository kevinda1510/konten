<?php

namespace App\Models;

use App\Enums\Platform;
use Illuminate\Database\Eloquent\Model;

class PlatformMetricMapping extends Model
{
    protected $fillable = [
        'platform',
        'metric_name',
        'display_name',
        'aggregation_type',
        'is_available',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'platform' => Platform::class,
            'is_available' => 'boolean',
        ];
    }
}
