<?php

namespace App\Models;

use App\Enums\Platform;
use App\Enums\SocialAccountStatus;
use Database\Factories\SocialAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SocialAccount extends Model
{
    /** @use HasFactory<SocialAccountFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'platform',
        'account_name',
        'external_account_id',
        'username',
        'avatar_url',
        'status',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'platform' => Platform::class,
            'status' => SocialAccountStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function socialConnection(): HasOne
    {
        return $this->hasOne(SocialConnection::class);
    }

    public function contents(): HasMany
    {
        return $this->hasMany(Content::class);
    }

    public function syncLogs(): HasMany
    {
        return $this->hasMany(SyncLog::class);
    }

    public function isTokenExpired(): bool
    {
        if (! $this->socialConnection || ! $this->socialConnection->expires_at) {
            return false;
        }

        return $this->socialConnection->expires_at->isPast();
    }

    public function isTokenExpiringSoon(int $days = 7): bool
    {
        if (! $this->socialConnection || ! $this->socialConnection->expires_at) {
            return false;
        }

        return ! $this->isTokenExpired() && $this->socialConnection->expires_at->lte(now()->addDays($days));
    }
}
