<?php

namespace App\Models;

use App\Enums\Platform;
use App\Enums\SyncStatus;
use Database\Factories\ContentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Content extends Model
{
    /** @use HasFactory<ContentFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'campaign_id',
        'social_account_id',
        'platform',
        'title',
        'description',
        'post_url',
        'external_id',
        'published_at',
        'sync_status',
        'sync_error',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'platform' => Platform::class,
            'sync_status' => SyncStatus::class,
            'published_at' => 'datetime',
            'last_synced_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function socialAccount(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class);
    }

    public function metrics(): HasMany
    {
        return $this->hasMany(ContentMetric::class)
            ->orderByDesc('recorded_at')
            ->orderByDesc('id');
    }

    public function latestMetric(): HasOne
    {
        return $this->hasOne(ContentMetric::class)->ofMany([
            'recorded_at' => 'max',
            'id' => 'max',
        ]);
    }

    public function syncLogs(): HasMany
    {
        return $this->hasMany(SyncLog::class)
            ->orderByDesc('synced_at')
            ->orderByDesc('id');
    }
}
