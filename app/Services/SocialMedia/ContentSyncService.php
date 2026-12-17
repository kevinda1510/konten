<?php

namespace App\Services\SocialMedia;

use App\Enums\SocialAccountStatus;
use App\Enums\SyncLogStatus;
use App\Enums\SyncStatus;
use App\Models\Content;
use App\Models\ContentMetric;
use App\Models\SocialAccount;
use App\Models\SyncLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ContentSyncService
{
    public function __construct(private readonly SocialMediaFactory $factory) {}

    public function sync(Content $content, string $triggerType = 'manual'): SocialApiResult
    {
        $lock = Cache::lock("sync-content-{$content->id}", 30);

        if (! $lock->get()) {
            return SocialApiResult::failure(
                SyncLogStatus::Failed,
                'Sinkronisasi konten ini sedang berjalan pada proses lain.'
            );
        }

        try {
            $content->loadMissing('socialAccount.socialConnection');
            $service = $this->factory->make($content->platform);

            if (! $service->isConfigured()) {
                $result = SocialApiResult::failure(
                    SyncLogStatus::NotConfigured,
                    "Integrasi {$content->platform->label()} belum dikonfigurasi pada environment.",
                    'NOT_CONFIGURED'
                );

                $this->recordFailure($content, $result, $triggerType, SyncStatus::NotConfigured);

                return $result;
            }

            if ($accountError = $this->prepareSocialAccount($content, $service)) {
                $result = SocialApiResult::failure(
                    SyncLogStatus::NotConfigured,
                    $accountError,
                    'ACCOUNT_NOT_CONNECTED'
                );

                $this->recordFailure($content, $result, $triggerType, SyncStatus::NotConfigured);

                return $result;
            }

            $result = $service->getMetrics($content);

            if (! $result->success) {
                $syncStatus = match ($result->status) {
                    SyncLogStatus::NotConfigured => SyncStatus::NotConfigured,
                    SyncLogStatus::PermissionDenied => SyncStatus::Unsupported,
                    default => SyncStatus::Failed,
                };

                $this->recordFailure($content, $result, $triggerType, $syncStatus);

                return $result;
            }

            $this->recordSuccess($content, $result, $triggerType);

            return $result;
        } catch (Throwable $e) {
            Log::error('Unexpected exception during content sync', [
                'content_id' => $content->id,
                'platform' => $content->platform->value,
                'message' => $e->getMessage(),
            ]);

            $result = SocialApiResult::failure(
                SyncLogStatus::Failed,
                'Terjadi kesalahan internal saat sinkronisasi metrik.',
                'EXCEPTION'
            );

            $this->recordFailure($content, $result, $triggerType, SyncStatus::Failed);

            return $result;
        } finally {
            $lock->release();
        }
    }

    public function prepareSocialAccount(Content $content, SocialMediaInterface $service): ?string
    {
        if (! $service->requiresConnectedAccount()) {
            return null;
        }

        $content->loadMissing('socialAccount.socialConnection');

        if ($content->social_account_id !== null) {
            $account = $content->socialAccount;

            if ($account
                && $account->status !== SocialAccountStatus::Disconnected
                && filled($account->socialConnection?->access_token)
            ) {
                return null;
            }

            return "Akun {$content->platform->label()} yang dipilih tidak memiliki koneksi aktif. Hubungkan ulang atau pilih akun lain.";
        }

        $accounts = SocialAccount::query()
            ->with('socialConnection')
            ->where('platform', $content->platform->value)
            ->where('status', SocialAccountStatus::Connected->value)
            ->whereHas('socialConnection')
            ->get();

        if ($accounts->count() === 1) {
            $account = $accounts->first();
            $content->socialAccount()->associate($account);
            $content->save();
            $content->setRelation('socialAccount', $account);

            return null;
        }

        if ($accounts->isEmpty()) {
            return "Hubungkan akun {$content->platform->label()} di menu Akun Media Sosial agar statistik dapat diambil.";
        }

        return "Ada beberapa akun {$content->platform->label()} terhubung. Pilih akun yang sesuai melalui halaman edit konten.";
    }

    private function recordSuccess(Content $content, SocialApiResult $result, string $triggerType): void
    {
        $data = $result->data;
        $now = now();

        DB::transaction(function () use ($content, $data, $triggerType, $now): void {
            // Guard against accidental duplicate snapshot within the same 10-second window.
            $recentDuplicate = $content->metrics()
                ->where('recorded_at', '>=', $now->copy()->subSeconds(10))
                ->exists();

            if (! $recentDuplicate) {
                ContentMetric::create([
                    'content_id' => $content->id,
                    'views' => $data['views'] ?? null,
                    'likes' => $data['likes'] ?? null,
                    'comments' => $data['comments'] ?? null,
                    'shares' => $data['shares'] ?? null,
                    'saves' => $data['saves'] ?? null,
                    'reach' => $data['reach'] ?? null,
                    'impressions' => $data['impressions'] ?? null,
                    'raw_metrics' => $data['raw_metrics'] ?? null,
                    'recorded_at' => $now,
                ]);
            }

            $updateData = [
                'sync_status' => SyncStatus::Synced,
                'sync_error' => null,
                'last_synced_at' => $now,
            ];

            if (empty($content->published_at) && ! empty($data['published_at'])) {
                $updateData['published_at'] = $data['published_at'];
            }

            if (empty($content->description) && ! empty($data['description'])) {
                $updateData['description'] = $data['description'];
            }

            $content->update($updateData);

            SyncLog::create([
                'content_id' => $content->id,
                'social_account_id' => $content->social_account_id,
                'trigger_type' => $triggerType,
                'status' => SyncLogStatus::Success,
                'synced_at' => $now,
            ]);
        });
    }

    private function recordFailure(Content $content, SocialApiResult $result, string $triggerType, SyncStatus $syncStatus): void
    {
        $now = now();

        DB::transaction(function () use ($content, $result, $triggerType, $syncStatus, $now): void {
            $content->update([
                'sync_status' => $syncStatus,
                'sync_error' => $result->errorMessage,
                'last_synced_at' => $now,
            ]);

            SyncLog::create([
                'content_id' => $content->id,
                'social_account_id' => $content->social_account_id,
                'trigger_type' => $triggerType,
                'status' => $result->status,
                'error_code' => $result->errorCode,
                'error_message' => $result->errorMessage,
                'synced_at' => $now,
            ]);
        });
    }
}
