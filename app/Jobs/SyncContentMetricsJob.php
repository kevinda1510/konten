<?php

namespace App\Jobs;

use App\Enums\SyncLogStatus;
use App\Enums\SyncStatus;
use App\Models\Content;
use App\Models\SyncLog;
use App\Services\SocialMedia\ContentSyncService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SyncContentMetricsJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $uniqueFor = 300;

    public function __construct(
        public readonly int $contentId,
        public readonly string $triggerType = 'scheduled',
    ) {}

    public function uniqueId(): string
    {
        return 'sync-content-'.$this->contentId;
    }

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(ContentSyncService $syncService): void
    {
        $content = Content::find($this->contentId);

        if (! $content) {
            return;
        }

        $result = $syncService->sync($content, $this->triggerType);

        if (! $result->success
            && in_array($result->status, [SyncLogStatus::RateLimited, SyncLogStatus::Unavailable], true)
            && $this->attempts() < $this->tries
        ) {
            $delay = max(30, $result->retryAfterSeconds ?? 60);
            $this->release($delay);
        }
    }

    public function failed(?Throwable $exception): void
    {
        $content = Content::find($this->contentId);
        if (! $content) {
            return;
        }

        $message = $exception?->getMessage() ?: 'Queue job gagal dijalankan setelah batas percobaan.';

        $content->update([
            'sync_status' => SyncStatus::Failed,
            'sync_error' => $message,
        ]);

        SyncLog::create([
            'content_id' => $content->id,
            'social_account_id' => $content->social_account_id,
            'trigger_type' => $this->triggerType,
            'status' => SyncLogStatus::Failed,
            'error_code' => 'QUEUE_FAILED',
            'error_message' => $message,
            'synced_at' => now(),
        ]);
    }
}
