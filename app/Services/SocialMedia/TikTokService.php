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

class TikTokService extends BaseSocialMediaService
{
    public function platform(): Platform
    {
        return Platform::TikTok;
    }

    public function isConfigured(): bool
    {
        return filled(config('services.tiktok.client_key'))
            && filled(config('services.tiktok.client_secret'))
            && filled(config('services.tiktok.redirect_uri'));
    }

    public function missingConfigKeys(): array
    {
        $missing = [];
        if (blank(config('services.tiktok.client_key'))) {
            $missing[] = 'TIKTOK_CLIENT_KEY';
        }
        if (blank(config('services.tiktok.client_secret'))) {
            $missing[] = 'TIKTOK_CLIENT_SECRET';
        }
        if (blank(config('services.tiktok.redirect_uri'))) {
            $missing[] = 'TIKTOK_REDIRECT_URI';
        }

        return $missing;
    }

    public function getAuthorizationUrl(string $state, ?string $codeChallenge = null): string
    {
        $authorizationParams = [
            'client_key' => config('services.tiktok.client_key'),
            'scope' => 'user.info.basic,video.list',
            'response_type' => 'code',
            'redirect_uri' => config('services.tiktok.redirect_uri'),
            'state' => $state,
        ];

        if ($codeChallenge !== null) {
            $authorizationParams['code_challenge'] = $codeChallenge;
            $authorizationParams['code_challenge_method'] = 'S256';
        }

        return 'https://www.tiktok.com/v2/auth/authorize/?'.http_build_query($authorizationParams);
    }

    public function authenticate(string $code, array $params = []): SocialApiResult
    {
        if (! $this->isConfigured()) {
            return SocialApiResult::failure(SyncLogStatus::NotConfigured, 'Konfigurasi TikTok API belum lengkap.');
        }

        $codeVerifier = $params['code_verifier'] ?? null;
        if (! is_string($codeVerifier) || $codeVerifier === '') {
            return SocialApiResult::failure(
                SyncLogStatus::AuthFailed,
                'PKCE code verifier tidak tersedia. Ulangi proses koneksi TikTok.'
            );
        }

        try {
            $tokenResponse = Http::asForm()->timeout(15)->post('https://open.tiktokapis.com/v2/oauth/token/', [
                'client_key' => config('services.tiktok.client_key'),
                'client_secret' => config('services.tiktok.client_secret'),
                'code' => $code,
                'code_verifier' => $codeVerifier,
                'grant_type' => 'authorization_code',
                'redirect_uri' => config('services.tiktok.redirect_uri'),
            ]);

            if ($tokenResponse->failed()) {
                return $this->classifyHttpFailure($tokenResponse, 'oauth_token');
            }

            $tokenData = $tokenResponse->json();
            $accessToken = $tokenData['access_token'] ?? null;
            if (! $accessToken) {
                return SocialApiResult::failure(SyncLogStatus::AuthFailed, 'Access token tidak diterima dari TikTok OAuth.');
            }

            $userResponse = Http::withToken($accessToken)->timeout(15)->get('https://open.tiktokapis.com/v2/user/info/', [
                'fields' => 'open_id,display_name,avatar_url,username',
            ]);

            if ($userResponse->failed()) {
                return $this->classifyHttpFailure($userResponse, 'user_info');
            }

            $user = data_get($userResponse->json(), 'data.user', []);

            return SocialApiResult::ok([
                'external_account_id' => $user['open_id'] ?? ($tokenData['open_id'] ?? 'tiktok_account'),
                'account_name' => $user['display_name'] ?? 'TikTok Official',
                'username' => ! empty($user['username']) ? '@'.$user['username'] : null,
                'avatar_url' => $user['avatar_url'] ?? null,
                'access_token' => $accessToken,
                'refresh_token' => $tokenData['refresh_token'] ?? null,
                'token_type' => $tokenData['token_type'] ?? 'Bearer',
                'expires_at' => isset($tokenData['expires_in']) ? now()->addSeconds((int) $tokenData['expires_in']) : now()->addDay(),
                'scopes' => explode(',', (string) ($tokenData['scope'] ?? 'user.info.basic,video.list')),
            ]);
        } catch (ConnectionException $e) {
            return SocialApiResult::failure(SyncLogStatus::Unavailable, 'Koneksi ke TikTok API gagal: '.$e->getMessage());
        }
    }

    public function refreshToken(SocialAccount $account): SocialApiResult
    {
        if (! $this->isConfigured()) {
            return SocialApiResult::failure(SyncLogStatus::NotConfigured, 'Konfigurasi TikTok API belum lengkap.');
        }

        $refreshToken = $account->socialConnection?->refresh_token;
        if (! $refreshToken) {
            $account->update(['status' => SocialAccountStatus::Expired, 'last_error' => 'Refresh token TikTok tidak tersedia.']);

            return SocialApiResult::failure(SyncLogStatus::AuthFailed, 'Refresh token TikTok tidak tersedia.');
        }

        try {
            $response = Http::asForm()->timeout(15)->post('https://open.tiktokapis.com/v2/oauth/token/', [
                'client_key' => config('services.tiktok.client_key'),
                'client_secret' => config('services.tiktok.client_secret'),
                'grant_type' => 'refresh_token',
                'refresh_token' => $refreshToken,
            ]);

            if ($response->failed()) {
                $account->update(['status' => SocialAccountStatus::Expired, 'last_error' => 'Gagal memperbarui token TikTok.']);

                return $this->classifyHttpFailure($response, 'refresh_token');
            }

            $data = $response->json();
            $account->socialConnection?->update([
                'access_token' => $data['access_token'],
                'refresh_token' => $data['refresh_token'] ?? $refreshToken,
                'expires_at' => isset($data['expires_in']) ? now()->addSeconds((int) $data['expires_in']) : now()->addDay(),
            ]);
            $account->update(['status' => SocialAccountStatus::Connected, 'last_error' => null]);

            return SocialApiResult::ok();
        } catch (ConnectionException $e) {
            return SocialApiResult::failure(SyncLogStatus::Unavailable, 'Gagal menghubungi TikTok API: '.$e->getMessage());
        }
    }

    public function validateContent(Content $content): SocialApiResult
    {
        return $this->getContentDetails($content);
    }

    public function getContentDetails(Content $content): SocialApiResult
    {
        return $this->queryVideo($content);
    }

    public function getMetrics(Content $content): SocialApiResult
    {
        return $this->queryVideo($content);
    }

    private function queryVideo(Content $content): SocialApiResult
    {
        if (! $this->isConfigured()) {
            return SocialApiResult::failure(SyncLogStatus::NotConfigured, 'Konfigurasi TikTok API belum tersedia.');
        }

        $token = $this->resolveUsableToken($content);
        if (! $token) {
            return SocialApiResult::failure(SyncLogStatus::AuthFailed, 'Akun TikTok belum terhubung atau token telah kedaluwarsa.');
        }

        if (blank($content->external_id)) {
            return SocialApiResult::failure(SyncLogStatus::Failed, 'Video ID TikTok tidak ditemukan pada URL.');
        }

        try {
            $response = Http::withToken($token)
                ->timeout(15)
                ->post('https://open.tiktokapis.com/v2/video/query/?fields=id,title,video_description,create_time,like_count,comment_count,share_count,view_count', [
                    'filters' => [
                        'video_ids' => [$content->external_id],
                    ],
                ]);

            if ($response->failed()) {
                return $this->classifyHttpFailure($response, 'video.query');
            }

            $video = data_get($response->json(), 'data.videos.0');
            if (! $video) {
                return SocialApiResult::failure(
                    SyncLogStatus::PermissionDenied,
                    'Video TikTok tidak ditemukan pada akun terhubung atau izin Display API tidak mencukupi.'
                );
            }

            return SocialApiResult::ok([
                'title' => $video['title'] ?: $content->title,
                'description' => $video['video_description'] ?? $content->description,
                'published_at' => isset($video['create_time']) ? Carbon::createFromTimestamp((int) $video['create_time']) : $content->published_at,
                'views' => isset($video['view_count']) ? (int) $video['view_count'] : null,
                'likes' => isset($video['like_count']) ? (int) $video['like_count'] : null,
                'comments' => isset($video['comment_count']) ? (int) $video['comment_count'] : null,
                'shares' => isset($video['share_count']) ? (int) $video['share_count'] : null,
                'raw_metrics' => $this->sanitizePayload($video),
            ]);
        } catch (ConnectionException $e) {
            return SocialApiResult::failure(SyncLogStatus::Unavailable, 'Koneksi ke TikTok Display API gagal: '.$e->getMessage());
        }
    }
}
