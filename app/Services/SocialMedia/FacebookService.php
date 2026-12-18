<?php

namespace App\Services\SocialMedia;

use App\Enums\Platform;
use App\Enums\SocialAccountStatus;
use App\Enums\SyncLogStatus;
use App\Models\Content;
use App\Models\SocialAccount;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class FacebookService extends BaseSocialMediaService
{
    public function platform(): Platform
    {
        return Platform::Facebook;
    }

    public function isConfigured(): bool
    {
        return filled(config('services.meta.app_id'))
            && filled(config('services.meta.app_secret'))
            && filled(config('services.meta.redirect_uri'));
    }

    public function missingConfigKeys(): array
    {
        $missing = [];
        if (blank(config('services.meta.app_id'))) {
            $missing[] = 'META_APP_ID';
        }
        if (blank(config('services.meta.app_secret'))) {
            $missing[] = 'META_APP_SECRET';
        }
        if (blank(config('services.meta.redirect_uri'))) {
            $missing[] = 'META_REDIRECT_URI';
        }

        return $missing;
    }

    private function graphUrl(string $path): string
    {
        $version = config('services.meta.graph_version', 'v21.0');

        return "https://graph.facebook.com/{$version}/".ltrim($path, '/');
    }

    public function getAuthorizationUrl(string $state, ?string $codeChallenge = null): string
    {
        $version = config('services.meta.graph_version', 'v21.0');
        $query = http_build_query([
            'client_id' => config('services.meta.app_id'),
            'redirect_uri' => config('services.meta.redirect_uri'),
            'state' => $state,
            'scope' => 'pages_show_list,pages_read_engagement,pages_read_user_content,read_insights',
            'response_type' => 'code',
        ]);

        return "https://www.facebook.com/{$version}/dialog/oauth?{$query}";
    }

    public function authenticate(string $code, array $params = []): SocialApiResult
    {
        if (! $this->isConfigured()) {
            return SocialApiResult::failure(SyncLogStatus::NotConfigured, 'Konfigurasi Meta App belum lengkap.');
        }

        try {
            $tokenResponse = Http::timeout(15)->get($this->graphUrl('oauth/access_token'), [
                'client_id' => config('services.meta.app_id'),
                'client_secret' => config('services.meta.app_secret'),
                'redirect_uri' => config('services.meta.redirect_uri'),
                'code' => $code,
            ]);

            if ($tokenResponse->failed()) {
                return $this->classifyHttpFailure($tokenResponse, 'oauth_access_token');
            }

            $userToken = $tokenResponse->json('access_token');
            if (! $userToken) {
                return SocialApiResult::failure(SyncLogStatus::AuthFailed, 'Access token tidak diterima dari Meta OAuth.');
            }

            $pagesResponse = Http::withToken($userToken)->timeout(15)->get($this->graphUrl('me/accounts'), [
                'fields' => 'id,name,access_token,picture{url}',
            ]);

            if ($pagesResponse->failed()) {
                return $this->classifyHttpFailure($pagesResponse, 'me_accounts');
            }

            $page = data_get($pagesResponse->json(), 'data.0');
            if (! $page || empty($page['access_token'])) {
                return SocialApiResult::failure(
                    SyncLogStatus::PermissionDenied,
                    'Tidak ditemukan Facebook Page yang dikelola atau izin pages_read_engagement tidak diberikan.'
                );
            }

            return SocialApiResult::ok([
                'external_account_id' => $page['id'],
                'account_name' => $page['name'] ?? 'Facebook Page',
                'username' => null,
                'avatar_url' => data_get($page, 'picture.data.url'),
                'access_token' => $page['access_token'],
                'refresh_token' => null,
                'token_type' => 'Bearer',
                'expires_at' => null,
                'scopes' => ['pages_show_list', 'pages_read_engagement', 'pages_read_user_content', 'read_insights'],
            ]);
        } catch (ConnectionException $e) {
            return SocialApiResult::failure(SyncLogStatus::Unavailable, 'Koneksi ke Meta Graph API gagal: '.$e->getMessage());
        }
    }

    public function refreshToken(SocialAccount $account): SocialApiResult
    {
        if (! $this->isConfigured()) {
            return SocialApiResult::failure(SyncLogStatus::NotConfigured, 'Konfigurasi Meta App belum lengkap.');
        }

        // Page access tokens obtained from long-lived user tokens generally do not expire unless revoked;
        // verify validity against /me endpoint.
        $token = $account->socialConnection?->access_token;
        if (! $token) {
            return SocialApiResult::failure(SyncLogStatus::AuthFailed, 'Token Facebook Page tidak ditemukan.');
        }

        try {
            $check = Http::withToken($token)->timeout(15)->get($this->graphUrl('me'), ['fields' => 'id,name']);
            if ($check->failed()) {
                $account->update(['status' => SocialAccountStatus::Expired, 'last_error' => 'Token Facebook Page perlu dihubungkan ulang.']);

                return $this->classifyHttpFailure($check, 'verify_page_token');
            }

            $account->update(['status' => SocialAccountStatus::Connected, 'last_error' => null]);

            return SocialApiResult::ok();
        } catch (ConnectionException $e) {
            return SocialApiResult::failure(SyncLogStatus::Unavailable, 'Gagal menghubungi Meta Graph API: '.$e->getMessage());
        }
    }

    public function validateContent(Content $content): SocialApiResult
    {
        return $this->getContentDetails($content);
    }

    public function getContentDetails(Content $content): SocialApiResult
    {
        return $this->fetchPost($content, false);
    }

    public function getMetrics(Content $content): SocialApiResult
    {
        return $this->fetchPost($content, true);
    }

    private function fetchPost(Content $content, bool $withInsights): SocialApiResult
    {
        if (! $this->isConfigured()) {
            return SocialApiResult::failure(SyncLogStatus::NotConfigured, 'Konfigurasi Meta App untuk Facebook belum tersedia.');
        }

        $token = $this->resolveUsableToken($content);
        if (! $token) {
            return SocialApiResult::failure(SyncLogStatus::AuthFailed, 'Facebook Page belum terhubung atau token telah kedaluwarsa.');
        }

        if (blank($content->external_id)) {
            return SocialApiResult::failure(SyncLogStatus::Failed, 'Post ID Facebook tidak terdeteksi pada URL.');
        }

        $postId = $content->external_id;
        if (! str_contains($postId, '_') && $content->socialAccount?->external_account_id) {
            $postId = $content->socialAccount->external_account_id.'_'.$postId;
        }

        try {
            $postResponse = Http::withToken($token)->timeout(15)->get($this->graphUrl($postId), [
                'fields' => 'id,message,created_time,shares,reactions.summary(total_count),comments.summary(total_count)',
            ]);

            if ($postResponse->failed()) {
                return $this->classifyHttpFailure($postResponse, 'fb_post');
            }

            $post = $postResponse->json();
            $views = null;
            $reach = null;
            $impressions = null;
            $insightsRaw = [];

            if ($withInsights) {
                $insightsResponse = Http::withToken($token)->timeout(15)->get($this->graphUrl("{$postId}/insights"), [
                    'metric' => 'post_impressions,post_impressions_unique',
                ]);

                if ($insightsResponse->successful()) {
                    $insightsRaw = $insightsResponse->json('data', []);
                    foreach ($insightsRaw as $metric) {
                        $value = data_get($metric, 'values.0.value');
                        if (($metric['name'] ?? '') === 'post_impressions' && is_numeric($value)) {
                            $impressions = (int) $value;
                            $views = (int) $value;
                        }
                        if (($metric['name'] ?? '') === 'post_impressions_unique' && is_numeric($value)) {
                            $reach = (int) $value;
                        }
                    }
                }
            }

            return SocialApiResult::ok([
                'title' => $content->title,
                'description' => $post['message'] ?? $content->description,
                'published_at' => isset($post['created_time']) ? Carbon::parse($post['created_time']) : $content->published_at,
                'views' => $views,
                'likes' => data_get($post, 'reactions.summary.total_count') !== null ? (int) data_get($post, 'reactions.summary.total_count') : null,
                'comments' => data_get($post, 'comments.summary.total_count') !== null ? (int) data_get($post, 'comments.summary.total_count') : null,
                'shares' => data_get($post, 'shares.count') !== null ? (int) data_get($post, 'shares.count') : null,
                'reach' => $reach,
                'impressions' => $impressions,
                'raw_metrics' => $this->sanitizePayload([
                    'post' => $post,
                    'insights' => $insightsRaw,
                ]),
            ]);
        } catch (ConnectionException $e) {
            return SocialApiResult::failure(SyncLogStatus::Unavailable, 'Koneksi ke Facebook Graph API gagal: '.$e->getMessage());
        }
    }
}
