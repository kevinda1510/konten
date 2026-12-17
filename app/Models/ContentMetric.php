<?php

namespace App\Models;

use Database\Factories\ContentMetricFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentMetric extends Model
{
    /** @use HasFactory<ContentMetricFactory> */
    use HasFactory;

    protected $fillable = [
        'content_id',
        'views',
        'likes',
        'comments',
        'shares',
        'saves',
        'reach',
        'impressions',
        'raw_metrics',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'views' => 'integer',
            'likes' => 'integer',
            'comments' => 'integer',
            'shares' => 'integer',
            'saves' => 'integer',
            'reach' => 'integer',
            'impressions' => 'integer',
            'raw_metrics' => 'array',
            'recorded_at' => 'datetime',
        ];
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    /**
     * ER = ((Likes + Comments + Shares) / Views) * 100%
     * Returns null when denominator (views) is unavailable or zero, or when engagement metrics are all null.
     */
    public function engagementRate(): ?float
    {
        return self::calculateEngagementRate($this->views, $this->likes, $this->comments, $this->shares);
    }

    public static function calculateEngagementRate(?int $views, ?int $likes, ?int $comments, ?int $shares): ?float
    {
        if ($views === null || $views <= 0) {
            return null;
        }

        if ($likes === null && $comments === null && $shares === null) {
            return null;
        }

        $interactions = ($likes ?? 0) + ($comments ?? 0) + ($shares ?? 0);

        return round(($interactions / $views) * 100, 2);
    }
}
