<?php

namespace App\Console\Commands;

use App\Enums\Platform;
use App\Enums\SocialAccountStatus;
use App\Enums\SyncLogStatus;
use App\Enums\SyncStatus;
use App\Jobs\SyncContentMetricsJob;
use App\Models\Content;
use App\Models\SocialAccount;
use App\Models\SyncLog;
use App\Services\Analytics\MetricAnalyticsService;
use App\Services\SocialMedia\ContentSyncService;
use App\Services\SocialMedia\SocialMediaFactory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncSocialMetrics extends Command
{
    protected $signature = 'social:sync-metrics
                            {--content= : Sync a specific content ID}
                            {--limit=100 : Maximum contents to queue per run}
                            {--force : Include recently synced contents}
                            {--check-tokens : Check and refresh expiring OAuth tokens}
                            {--daily-recap : Record daily aggregated performance recap}';

    protected $description = 'Synchronize social media content metrics, check OAuth tokens, and generate daily recaps.';

    public function handle(
        SocialMediaFactory $factory,
        MetricAnalyticsService $analytics,
        ContentSyncService $syncService
    ): int {
        if ($this->option('check-tokens')) {
            return $this->checkTokens($factory);
        }

        if ($this->option('daily-recap')) {
            return $this->dailyRecap($analytics);
        }

        return $this->queueContentSync($factory, $syncService);
    }

    private function queueContentSync(SocialMediaFactory $factory, ContentSyncService $syncService): int
    {
        $configuredPlatforms = collect(Platform::cases())
            ->filter(fn (Platform $platform): bool => $factory->make($platform)->isConfigured())
            ->map(fn (Platform $platform): string => $platform->value)
            ->all();

        $query = Content::query()
            ->whereIn('platform', $configuredPlatforms)
            ->orderBy('last_synced_at');

        if ($contentId = $this->option('content')) {
            $query->where('id', (int) $contentId);
        } elseif (! $this->option('force')) {
            $query->where('sync_status', '!=', SyncStatus::Unsupported->value)
                ->where(function ($q): void {
                    $q->whereNull('last_synced_at')
                        ->orWhere('last_synced_at', '<=', now()->subHour());
                });
        }

        $contents = $query->limit((int) $this->option('limit'))->get();

        $delayOffsetByPlatform = [];
        $dispatched = 0;

        foreach ($contents as $content) {
            $service = $factory->make($content->platform);
            $accountError = $syncService->prepareSocialAccount($content, $service);

            if ($accountError !== null) {
                $content->update([
                    'sync_status' => SyncStatus::NotConfigured,
                    'sync_error' => $accountError,
                ]);

                continue;
            }

            $platformKey = $content->platform->value;
            $delaySeconds = $delayOffsetByPlatform[$platformKey] ?? 0;

            SyncContentMetricsJob::dispatch($content->id, 'scheduled')
                ->delay(now()->addSeconds($delaySeconds));

            // Stagger dispatches per platform by 2 seconds to respect API rate limits.
            $delayOffsetByPlatform[$platformKey] = $delaySeconds + 2;
            $dispatched++;
        }

        $this->info("Dispatched {$dispatched} content sync job(s).");

        return self::SUCCESS;
    }

    private function checkTokens(SocialMediaFactory $factory): int
    {
        $accounts = SocialAccount::query()
            ->with('socialConnection')
            ->where('status', '!=', SocialAccountStatus::Disconnected->value)
            ->get();

        $checked = 0;
        $refreshed = 0;
        $expired = 0;

        foreach ($accounts as $account) {
            $checked++;

            if (! $account->socialConnection) {
                continue;
            }

            if ($account->isTokenExpired() || $account->isTokenExpiringSoon()) {
                $service = $factory->make($account->platform);

                if ($service->isConfigured() && $account->socialConnection->refresh_token) {
                    $result = $service->refreshToken($account);
                    if ($result->success) {
                        $refreshed++;
                        SyncLog::create([
                            'social_account_id' => $account->id,
                            'trigger_type' => 'token_check',
                            'status' => SyncLogStatus::Success,
                            'synced_at' => now(),
                        ]);

                        continue;
                    }
                }

                if ($account->isTokenExpired()) {
                    $expired++;
                    $account->update([
                        'status' => SocialAccountStatus::Expired,
                        'last_error' => 'Token akses kedaluwarsa. Perlu hubungkan ulang akun.',
                    ]);

                    SyncLog::create([
                        'social_account_id' => $account->id,
                        'trigger_type' => 'token_check',
                        'status' => SyncLogStatus::AuthFailed,
                        'error_code' => 'TOKEN_EXPIRED',
                        'error_message' => 'Token akses akun kedaluwarsa.',
                        'synced_at' => now(),
                    ]);
                }
            }
        }

        $this->info("Checked {$checked} account(s): {$refreshed} refreshed, {$expired} expired.");

        return self::SUCCESS;
    }

    private function dailyRecap(MetricAnalyticsService $analytics): int
    {
        $summary = $analytics->getSummaryMetrics();

        Log::info('Daily Content Performance Tracker recap', $summary);
        $this->info('Daily recap recorded: '.json_encode($summary));

        return self::SUCCESS;
    }
}
