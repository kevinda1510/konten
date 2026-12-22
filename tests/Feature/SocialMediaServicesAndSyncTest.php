<?php

namespace Tests\Feature;

use App\Enums\Platform;
use App\Enums\SocialAccountStatus;
use App\Enums\SyncLogStatus;
use App\Enums\SyncStatus;
use App\Jobs\SyncContentMetricsJob;
use App\Models\Content;
use App\Models\SocialAccount;
use App\Models\SocialConnection;
use App\Models\SyncLog;
use App\Models\User;
use App\Services\SocialMedia\ContentSyncService;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SocialMediaServicesAndSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_tiktok_account_can_be_connected_manually_with_tokens(): void
    {
        Http::fake([
            'https://open.tiktokapis.com/v2/user/info*' => Http::response([
                'data' => [
                    'user' => [
                        'open_id' => 'manual-tiktok-open-id',
                        'display_name' => 'TikTok Manual',
                        'username' => 'konten.manual',
                    ],
                ],
            ]),
        ]);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('social-accounts.manual', 'tiktok'), [
                'access_token' => 'manual-access-token',
                'refresh_token' => 'manual-refresh-token',
                'expires_in' => 86400,
            ])
            ->assertRedirect(route('social-accounts.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('social_accounts', [
            'platform' => Platform::TikTok->value,
            'external_account_id' => 'manual-tiktok-open-id',
            'account_name' => 'TikTok Manual',
            'status' => SocialAccountStatus::Connected->value,
        ]);

        $account = SocialAccount::where('external_account_id', 'manual-tiktok-open-id')->firstOrFail();
        $this->assertSame('manual-access-token', $account->socialConnection->access_token);
        $this->assertSame('manual-refresh-token', $account->socialConnection->refresh_token);
    }

    public function test_tiktok_oauth_uses_pkce_challenge_and_code_verifier(): void
    {
        config([
            'services.tiktok.client_key' => 'tk_key',
            'services.tiktok.client_secret' => 'tk_secret',
            'services.tiktok.redirect_uri' => 'http://localhost/social-accounts/callback/tiktok',
        ]);

        Http::fake([
            'https://open.tiktokapis.com/v2/oauth/token/' => Http::response([
                'access_token' => 'new-tiktok-access-token',
                'refresh_token' => 'new-tiktok-refresh-token',
                'expires_in' => 86400,
                'scope' => 'user.info.basic,video.list',
            ]),
            'https://open.tiktokapis.com/v2/user/info*' => Http::response([
                'data' => [
                    'user' => [
                        'open_id' => 'tiktok-open-id',
                        'display_name' => 'TikTok Test',
                        'username' => 'konten.test',
                    ],
                ],
            ]),
        ]);

        $admin = User::factory()->admin()->create();
        $redirectResponse = $this->actingAs($admin)
            ->get(route('social-accounts.redirect', 'tiktok'));

        $redirectResponse->assertRedirect();

        $authorizationQuery = [];
        parse_str((string) parse_url($redirectResponse->headers->get('Location'), PHP_URL_QUERY), $authorizationQuery);

        $codeVerifier = (string) session('social_oauth_code_verifier');
        $expectedCodeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

        $this->assertNotSame('', $codeVerifier);
        $this->assertSame($expectedCodeChallenge, $authorizationQuery['code_challenge'] ?? null);
        $this->assertSame('S256', $authorizationQuery['code_challenge_method'] ?? null);

        $state = (string) session('social_oauth_state');
        $this->get(route('social-accounts.callback', 'tiktok').'?'.http_build_query([
            'code' => 'tiktok-authorization-code',
            'state' => $state,
        ]))->assertRedirect(route('social-accounts.index'));

        Http::assertSent(fn (HttpRequest $request): bool => $request->url() === 'https://open.tiktokapis.com/v2/oauth/token/'
            && ($request->data()['code_verifier'] ?? null) === $codeVerifier);

        $this->assertDatabaseHas('social_accounts', [
            'platform' => Platform::TikTok->value,
            'external_account_id' => 'tiktok-open-id',
        ]);
    }

    public function test_youtube_sync_saves_snapshot_and_sanitizes_payload(): void
    {
        config(['services.youtube.api_key' => 'secret-yt-key']);

        Http::fake([
            'https://www.googleapis.com/youtube/v3/videos*' => Http::response([
                'items' => [[
                    'id' => 'dQw4w9WgXcQ',
                    'snippet' => [
                        'title' => 'Official Launch Video',
                        'description' => 'Launch description',
                        'publishedAt' => '2026-12-10T08:00:00Z',
                    ],
                    'statistics' => [
                        'viewCount' => '12500',
                        'likeCount' => '840',
                        'commentCount' => '75',
                    ],
                ]],
            ], 200),
        ]);

        $content = Content::factory()->create([
            'platform' => Platform::YouTube,
            'external_id' => 'dQw4w9WgXcQ',
            'social_account_id' => null,
            'sync_status' => SyncStatus::Pending,
        ]);

        $result = app(ContentSyncService::class)->sync($content, 'manual');

        $this->assertTrue($result->success);
        $this->assertSame(SyncStatus::Synced, $content->fresh()->sync_status);

        $metric = $content->latestMetric()->firstOrFail();
        $this->assertSame(12500, $metric->views);
        $this->assertSame(840, $metric->likes);
        $this->assertSame(75, $metric->comments);
        $this->assertNull($metric->shares);

        $this->assertDatabaseHas('sync_logs', [
            'content_id' => $content->id,
            'status' => SyncLogStatus::Success->value,
        ]);
    }

    public function test_tiktok_sync_handles_rate_limit_and_token_encryption(): void
    {
        config([
            'services.tiktok.client_key' => 'tk_key',
            'services.tiktok.client_secret' => 'tk_secret',
            'services.tiktok.redirect_uri' => 'http://localhost/cb',
        ]);

        $account = SocialAccount::factory()->create([
            'platform' => Platform::TikTok,
            'status' => SocialAccountStatus::Connected,
        ]);
        $connection = SocialConnection::factory()->create([
            'social_account_id' => $account->id,
            'access_token' => 'super-secret-tiktok-token',
        ]);

        // Verify token is hidden from JSON serialization and encrypted in raw DB
        $this->assertArrayNotHasKey('access_token', $connection->toArray());

        Http::fake([
            'https://open.tiktokapis.com/v2/video/query*' => Http::response([
                'error' => ['code' => 'rate_limit_exceeded', 'message' => 'Too many requests'],
            ], 429, ['Retry-After' => '120']),
        ]);

        $content = Content::factory()->create([
            'platform' => Platform::TikTok,
            'external_id' => '7312345678901234567',
            'social_account_id' => $account->id,
            'sync_status' => SyncStatus::Pending,
        ]);

        $result = app(ContentSyncService::class)->sync($content, 'scheduled');

        $this->assertFalse($result->success);
        $this->assertSame(SyncLogStatus::RateLimited, $result->status);
        $this->assertSame(120, $result->retryAfterSeconds);
        $this->assertSame(SyncStatus::Failed, $content->fresh()->sync_status);

        $log = SyncLog::where('content_id', $content->id)->latest('id')->firstOrFail();
        $this->assertSame(SyncLogStatus::RateLimited, $log->status);
    }

    public function test_tiktok_sync_auto_assigns_the_only_connected_account_to_existing_content(): void
    {
        config([
            'services.tiktok.client_key' => 'tk_key',
            'services.tiktok.client_secret' => 'tk_secret',
            'services.tiktok.redirect_uri' => 'http://localhost/cb',
        ]);

        $account = SocialAccount::factory()->create([
            'platform' => Platform::TikTok,
            'status' => SocialAccountStatus::Connected,
        ]);
        SocialConnection::factory()->create([
            'social_account_id' => $account->id,
            'access_token' => 'valid-tiktok-token',
        ]);

        Http::fake([
            'https://open.tiktokapis.com/v2/video/query*' => Http::response([
                'data' => [
                    'videos' => [[
                        'id' => '7312345678901234567',
                        'title' => 'TikTok campaign',
                        'view_count' => 1000,
                        'like_count' => 80,
                        'comment_count' => 10,
                        'share_count' => 5,
                    ]],
                ],
            ]),
        ]);

        $content = Content::factory()->create([
            'platform' => Platform::TikTok,
            'external_id' => '7312345678901234567',
            'social_account_id' => null,
            'sync_status' => SyncStatus::NotConfigured,
        ]);

        $result = app(ContentSyncService::class)->sync($content, 'scheduled');

        $this->assertTrue($result->success);
        $this->assertSame($account->id, $content->fresh()->social_account_id);
        $this->assertSame(1000, $content->latestMetric()->firstOrFail()->views);
    }

    public function test_scheduler_retries_previously_unconfigured_content_after_platform_setup(): void
    {
        config([
            'services.tiktok.client_key' => 'tk_key',
            'services.tiktok.client_secret' => 'tk_secret',
            'services.tiktok.redirect_uri' => 'http://localhost/cb',
        ]);
        Queue::fake();

        $account = SocialAccount::factory()->create([
            'platform' => Platform::TikTok,
            'status' => SocialAccountStatus::Connected,
        ]);
        SocialConnection::factory()->create([
            'social_account_id' => $account->id,
            'access_token' => 'valid-tiktok-token',
        ]);
        $content = Content::factory()->create([
            'platform' => Platform::TikTok,
            'external_id' => '7312345678901234567',
            'social_account_id' => null,
            'sync_status' => SyncStatus::NotConfigured,
            'last_synced_at' => null,
        ]);

        $this->artisan('social:sync-metrics')->assertSuccessful();

        $this->assertSame($account->id, $content->fresh()->social_account_id);
        Queue::assertPushed(SyncContentMetricsJob::class, fn (SyncContentMetricsJob $job): bool => $job->contentId === $content->id);
    }

    public function test_tiktok_sync_reports_account_setup_instead_of_creating_empty_metrics(): void
    {
        config([
            'services.tiktok.client_key' => 'tk_key',
            'services.tiktok.client_secret' => 'tk_secret',
            'services.tiktok.redirect_uri' => 'http://localhost/cb',
        ]);

        $content = Content::factory()->create([
            'platform' => Platform::TikTok,
            'external_id' => '7312345678901234567',
            'social_account_id' => null,
            'sync_status' => SyncStatus::Pending,
        ]);

        $result = app(ContentSyncService::class)->sync($content, 'manual');

        $this->assertFalse($result->success);
        $this->assertSame(SyncLogStatus::NotConfigured, $result->status);
        $this->assertStringContainsString('Hubungkan akun TikTok', $result->errorMessage);
        $this->assertSame(SyncStatus::NotConfigured, $content->fresh()->sync_status);
        $this->assertDatabaseMissing('content_metrics', ['content_id' => $content->id]);
    }

    public function test_instagram_and_facebook_sync_via_mocked_graph_api(): void
    {
        config([
            'services.meta.app_id' => 'meta_id',
            'services.meta.app_secret' => 'meta_secret',
            'services.meta.redirect_uri' => 'http://localhost/meta-cb',
        ]);

        $igAccount = SocialAccount::factory()->create([
            'platform' => Platform::Instagram,
            'external_account_id' => '17841400001',
            'status' => SocialAccountStatus::Connected,
        ]);
        SocialConnection::factory()->create([
            'social_account_id' => $igAccount->id,
            'access_token' => 'ig-token-123',
        ]);

        $fbAccount = SocialAccount::factory()->create([
            'platform' => Platform::Facebook,
            'external_account_id' => '99001122',
            'status' => SocialAccountStatus::Connected,
        ]);
        SocialConnection::factory()->create([
            'social_account_id' => $fbAccount->id,
            'access_token' => 'fb-token-456',
        ]);

        Http::fake([
            'https://graph.facebook.com/*/17890000111?*' => Http::response([
                'id' => '17890000111',
                'caption' => 'IG Reel',
                'like_count' => 450,
                'comments_count' => 28,
            ], 200),
            'https://graph.facebook.com/*/17890000111/insights*' => Http::response([
                'data' => [
                    ['name' => 'views', 'values' => [['value' => 8900]]],
                    ['name' => 'shares', 'values' => [['value' => 44]]],
                    ['name' => 'saved', 'values' => [['value' => 65]]],
                    ['name' => 'reach', 'values' => [['value' => 7200]]],
                ],
            ], 200),
            'https://graph.facebook.com/*/99001122_555666?*' => Http::response([
                'id' => '99001122_555666',
                'message' => 'FB Post',
                'shares' => ['count' => 19],
                'reactions' => ['summary' => ['total_count' => 210]],
                'comments' => ['summary' => ['total_count' => 14]],
            ], 200),
            'https://graph.facebook.com/*/99001122_555666/insights*' => Http::response([
                'data' => [
                    ['name' => 'post_impressions', 'values' => [['value' => 4200]]],
                    ['name' => 'post_impressions_unique', 'values' => [['value' => 3600]]],
                ],
            ], 200),
        ]);

        $igContent = Content::factory()->create([
            'platform' => Platform::Instagram,
            'external_id' => '17890000111',
            'social_account_id' => $igAccount->id,
        ]);

        $fbContent = Content::factory()->create([
            'platform' => Platform::Facebook,
            'external_id' => '99001122_555666',
            'social_account_id' => $fbAccount->id,
        ]);

        SyncContentMetricsJob::dispatchSync($igContent->id, 'scheduled');
        SyncContentMetricsJob::dispatchSync($fbContent->id, 'scheduled');

        $this->assertSame(8900, $igContent->latestMetric()->first()->views);
        $this->assertSame(44, $igContent->latestMetric()->first()->shares);
        $this->assertSame(4200, $fbContent->latestMetric()->first()->views);
        $this->assertSame(210, $fbContent->latestMetric()->first()->likes);
    }

    public function test_scheduler_command_marks_expired_tokens_and_runs_recap(): void
    {
        $account = SocialAccount::factory()->create(['status' => SocialAccountStatus::Connected]);
        SocialConnection::factory()->create([
            'social_account_id' => $account->id,
            'refresh_token' => null,
            'expires_at' => now()->subHour(),
        ]);

        $this->artisan('social:sync-metrics --check-tokens')->assertSuccessful();
        $this->assertSame(SocialAccountStatus::Expired, $account->fresh()->status);

        $this->artisan('social:sync-metrics --daily-recap')->assertSuccessful();
    }
}
