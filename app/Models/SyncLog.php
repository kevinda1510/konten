<?php

namespace App\Models;

use App\Enums\SyncLogStatus;
use Database\Factories\SyncLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SyncLog extends Model
{
    /** @use HasFactory<SyncLogFactory> */
    use HasFactory;

    protected $fillable = [
        'content_id',
        'social_account_id',
        'trigger_type',
        'status',
        'error_code',
        'error_message',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => SyncLogStatus::class,
            'synced_at' => 'datetime',
        ];
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function socialAccount(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class);
    }
}
