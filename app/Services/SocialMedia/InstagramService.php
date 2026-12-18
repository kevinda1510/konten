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

class InstagramService extends BaseSocialMediaService
{
    public function platform(): Platform
    {
        return Platform::Instagram;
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
            'scope' => 'instagram_basic,instagram_manage_insights,pages_show_list,pages_read_engagement',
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

            $shortToken = $tokenResponse->json('access_token');
            if (! $shortToken) {
                return SocialApiResult::failure(SyncLogStatus::AuthFailed, 'Access token tidak diterima dari Meta OAuth.');
            }

            // Exchange for long-lived user token (60 days).
            $longTokenResponse = Http::timeout(15)->get($this->graphUrl('oauth/access_token'), [
                'grant_type' => 'fb_exchange_token',
                'client_id' => config('services.meta.app_id'),
                'client_secret' => config('services.meta.app_secret'),
                'fb_exchange_token' => $shortToken,
            ]);

            $tokenData = $longTokenResponse->successful() ? $longTokenResponse->json() : $tokenResponse->json();
            $accessToken = $tokenData['access_token'] ?? $shortToken;

            $pagesResponse = Http::withToken($accessToken)->timeout(15)->get($this->graphUrl('me/accounts'), [
                'fields' => 'id,name,instagram_business_account{id,username,name,profile_picture_url}',
            ]);

            if ($pagesResponse->failed()) {
                return $this->classifyHttpFailure($pagesResponse, 'me_accounts');
            }

            $igAccount = null;
            foreach ($pagesResponse->json('data', []) as $page) {
                if (! empty($page['instagram_business_account']['id'])) {
                    $igAccount = $page['instagram_business_account'];
                    break;
                }
            }

            if (! $igAccount) {
                return SocialApiResult::failure(
                    SyncLogStatus::PermissionDenied,
                    'Tidak ditemukan akun Instagram Business/Creator yang terhubung dengan Facebook Page Anda.'
                );
            }

            return SocialApiResult::ok([
                'external_account_id' => $igAccount['id'],
                'account_name' => $igAccount['name'] ?? ($igAccount['username'] ?? 'Instagram Professional'),
                'username' => isset($igAccount['username']) ? '@'.$igAccount['username'] : null,
                'avatar_url' => $igAccount['profile_picture_url'] ?? null,
                'access_token' => $accessToken,
                'refresh_token' => null,
                'token_type' => 'Bearer',
                'expires_at' => isset($tokenData['expires_in']) ? now()->addSeconds((int) $tokenData['expires_in']) : now()->addDays(60),
                'scopes' => ['instagram_basic', 'instagram_manage_insights', 'pages_show_list', 'pages_read_engagement'],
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

        $currentToken = $account->socialConnection?->access_token;
        if (! $currentToken) {
            return SocialApiResult::failure(SyncLogStatus::AuthFailed, 'Token Instagram tidak ditemukan.');
        }

        try {
            $response = Http::timeout(15)->get($this->graphUrl('oauth/access_token'), [
                'grant_type' => 'fb_exchange_token',
                'client_id' => config('services.meta.app_id'),
                'client_secret' => config('services.meta.app_secret'),
                'fb_exchange_token' => $currentToken,
            ]);

            if ($response->failed()) {
                $account->update(['status' => SocialAccountStatus::Expired, 'last_error' => 'Gagal memperbarui token Instagram.']);

                return $this->classifyHttpFailure($response, 'refresh_token');
            }

            $data = $response->json();
            $account->socialConnection?->update([
                'access_token' => $data['access_token'],
                'expires_at' => isset($data['expires_in']) ? now()->addSeconds((int) $data['expires_in']) : now()->addDays(60),
            ]);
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
        return $this->fetchMedia($content, false);
    }

    public function getMetrics(Content $content): SocialApiResult
    {
        return $this->fetchMedia($content, true);
    }

    private function fetchMedia(Content $content, bool $withInsights): SocialApiResult
    {
        if (! $this->isConfigured()) {
            return SocialApiResult::failure(SyncLogStatus::NotConfigured, 'Konfigurasi Meta App untuk Instagram belum tersedia.');
        }

        $token = $this->resolveUsableToken($content);
        if (! $token) {
            return SocialApiResult::failure(
                SyncLogStatus::AuthFailed,
                'Akun Instagram Professional belum terhubung atau token sudah kedaluwarsa.'
            );
        }

        $mediaId = $this->resolveMediaId($content, $token);
        if (! $mediaId) {
            return SocialApiResult::failure(
                SyncLogStatus::PermissionDenied,
                'Konten Instagram tidak ditemukan pada akun profesional yang terhubung (Instagram Graph API hanya mendukung konten milik akun profesional terhubung).'
            );
        }

        try {
            $mediaResponse = Http::withToken($token)->timeout(15)->get($this->graphUrl($mediaId), [
                'fields' => 'id,caption,media_type,permalink,timestamp,like_count,comments_count',
            ]);

            if ($mediaResponse->failed()) {
                return $this->classifyHttpFailure($mediaResponse, 'ig_media');
            }

            $media = $mediaResponse->json();
            $views = null;
            $shares = null;
            $saves = null;
            $reach = null;
            $insightsRaw = [];

            if ($withInsights) {
                $insightsResponse = Http::withToken($token)->timeout(15)->get($this->graphUrl("{$mediaId}/insights"), [
                    'metric' => 'views,reach,saved,shares',
                ]);

                if ($insightsResponse->successful()) {
                    $insightsRaw = $insightsResponse->json('data', []);
                    foreach ($insightsRaw as $metric) {
                        $value = data_get($metric, 'values.0.value');
                        match ($metric['name'] ?? '') {
                            'views', 'plays' => $views = is_numeric($value) ? (int) $value : $views,
                            'shares' => $shares = is_numeric($value) ? (int) $value : $shares,
                            'saved' => $saves = is_numeric($value) ? (int) $value : $saves,
                            'reach' => $reach = is_numeric($value) ? (int) $value : $reach,
                            default => null,
                        };
                    }
                }
            }

            return SocialApiResult::ok([
                'title' => $content->title,
                'description' => $media['caption'] ?? $content->description,
                'published_at' => isset($media['timestamp']) ? Carbon::parse($media['timestamp']) : $content->published_at,
                'views' => $views,
                'likes' => isset($media['like_count']) ? (int) $media['like_count'] : null,
                'comments' => isset($media['comments_count']) ? (int) $media['comments_count'] : null,
                'shares' => $shares,
                'saves' => $saves,
                'reach' => $reach,
                'raw_metrics' => $this->sanitizePayload([
                    'media' => $media,
                    'insights' => $insightsRaw,
                ]),
            ]);
        } catch (ConnectionException $e) {
            return SocialApiResult::failure(SyncLogStatus::Unavailable, 'Koneksi ke Instagram Graph API gagal: '.$e->getMessage());
        }
    }

    private function resolveMediaId(Content $content, string $token): ?string
    {
        if ($content->external_id && ctype_digit($content->external_id)) {
            return $content->external_id;
        }

        $igAccountId = $content->socialAccount?->external_account_id;
        if (! $igAccountId) {
            return null;
        }

        try {
            $listResponse = Http::withToken($token)->timeout(15)->get($this->graphUrl("{$igAccountId}/media"), [
                'fields' => 'id,permalink',
                'limit' => 50,
            ]);

            if ($listResponse->failed()) {
                return null;
            }

            foreach ($listResponse->json('data', []) as $item) {
                $permalink = (string) ($item['permalink'] ?? '');
                if ($content->external_id && str_contains($permalink, $content->external_id)) {
                    return (string) $item['id'];
                }
            }
        } catch (ConnectionException) {
            return null;
        }

        return null;
    }
}
