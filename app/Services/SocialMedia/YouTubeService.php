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

class YouTubeService extends BaseSocialMediaService
{
    public function platform(): Platform
    {
        return Platform::YouTube;
    }

    public function requiresConnectedAccount(): bool
    {
        return blank(config('services.youtube.api_key'));
    }

    public function isConfigured(): bool
    {
        return $this->hasOAuthConfig() || filled(config('services.youtube.api_key'));
    }

    public function hasOAuthConfig(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect_uri'));
    }

    public function missingConfigKeys(): array
    {
        $missing = [];
        if (blank(config('services.google.client_id'))) {
            $missing[] = 'GOOGLE_CLIENT_ID';
        }
        if (blank(config('services.google.client_secret'))) {
            $missing[] = 'GOOGLE_CLIENT_SECRET';
        }
        if (blank(config('services.google.redirect_uri'))) {
            $missing[] = 'GOOGLE_REDIRECT_URI';
        }
        if (blank(config('services.youtube.api_key'))) {
            $missing[] = 'YOUTUBE_API_KEY';
        }

        return $missing;
    }

    public function getAuthorizationUrl(string $state, ?string $codeChallenge = null): string
    {
        $query = http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => config('services.google.redirect_uri'),
            'response_type' => 'code',
            'scope' => 'https://www.googleapis.com/auth/youtube.readonly',
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
        ]);

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.$query;
    }

    public function authenticate(string $code, array $params = []): SocialApiResult
    {
        if (! $this->hasOAuthConfig()) {
            return SocialApiResult::failure(SyncLogStatus::NotConfigured, 'Konfigurasi Google OAuth belum lengkap.');
        }

        try {
            $tokenResponse = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'code' => $code,
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => config('services.google.redirect_uri'),
                'grant_type' => 'authorization_code',
            ]);

            if ($tokenResponse->failed()) {
                return $this->classifyHttpFailure($tokenResponse, 'oauth_token');
            }

            $tokenData = $tokenResponse->json();
            $accessToken = $tokenData['access_token'] ?? null;

            if (! $accessToken) {
                return SocialApiResult::failure(SyncLogStatus::AuthFailed, 'Access token tidak diterima dari Google OAuth.');
            }

            $channelResponse = Http::withToken($accessToken)->timeout(15)->get('https://www.googleapis.com/youtube/v3/channels', [
                'part' => 'snippet',
                'mine' => 'true',
            ]);

            if ($channelResponse->failed()) {
                return $this->classifyHttpFailure($channelResponse, 'channel_profile');
            }

            $channel = data_get($channelResponse->json(), 'items.0');
            if (! $channel) {
                return SocialApiResult::failure(SyncLogStatus::PermissionDenied, 'Tidak ditemukan channel YouTube pada akun Google ini.');
            }

            return SocialApiResult::ok([
                'external_account_id' => $channel['id'],
                'account_name' => data_get($channel, 'snippet.title', 'YouTube Channel'),
                'username' => data_get($channel, 'snippet.customUrl'),
                'avatar_url' => data_get($channel, 'snippet.thumbnails.default.url'),
                'access_token' => $accessToken,
                'refresh_token' => $tokenData['refresh_token'] ?? null,
                'token_type' => $tokenData['token_type'] ?? 'Bearer',
                'expires_at' => isset($tokenData['expires_in']) ? now()->addSeconds((int) $tokenData['expires_in']) : null,
                'scopes' => explode(' ', (string) ($tokenData['scope'] ?? 'https://www.googleapis.com/auth/youtube.readonly')),
            ]);
        } catch (ConnectionException $e) {
            return SocialApiResult::failure(SyncLogStatus::Unavailable, 'Koneksi ke Google/YouTube API gagal: '.$e->getMessage());
        }
    }

    public function refreshToken(SocialAccount $account): SocialApiResult
    {
        if (! $this->hasOAuthConfig()) {
            return SocialApiResult::failure(SyncLogStatus::NotConfigured, 'Konfigurasi Google OAuth belum lengkap.');
        }

        $refreshToken = $account->socialConnection?->refresh_token;
        if (! $refreshToken) {
            $account->update(['status' => SocialAccountStatus::Expired, 'last_error' => 'Refresh token tidak tersedia.']);

            return SocialApiResult::failure(SyncLogStatus::AuthFailed, 'Refresh token YouTube tidak tersedia.');
        }

        try {
            $response = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'refresh_token' => $refreshToken,
                'grant_type' => 'refresh_token',
            ]);

            if ($response->failed()) {
                $account->update(['status' => SocialAccountStatus::Expired, 'last_error' => 'Gagal memperbarui token YouTube.']);

                return $this->classifyHttpFailure($response, 'refresh_token');
            }

            $data = $response->json();
            $account->socialConnection?->update([
                'access_token' => $data['access_token'],
                'expires_at' => isset($data['expires_in']) ? now()->addSeconds((int) $data['expires_in']) : now()->addHour(),
            ]);
            $account->update(['status' => SocialAccountStatus::Connected, 'last_error' => null]);

            return SocialApiResult::ok();
        } catch (ConnectionException $e) {
            return SocialApiResult::failure(SyncLogStatus::Unavailable, 'Gagal menghubungi Google OAuth: '.$e->getMessage());
        }
    }

    public function validateContent(Content $content): SocialApiResult
    {
        if (blank($content->external_id)) {
            return SocialApiResult::failure(SyncLogStatus::Failed, 'Video ID YouTube tidak terdeteksi pada URL.');
        }

        return $this->getContentDetails($content);
    }

    public function getContentDetails(Content $content): SocialApiResult
    {
        return $this->fetchVideo($content);
    }

    public function getMetrics(Content $content): SocialApiResult
    {
        return $this->fetchVideo($content);
    }

    private function fetchVideo(Content $content): SocialApiResult
    {
        if (! $this->isConfigured()) {
            return SocialApiResult::failure(
                SyncLogStatus::NotConfigured,
                'Kredensial YouTube API (YOUTUBE_API_KEY atau Google OAuth) belum dikonfigurasi.'
            );
        }

        if (blank($content->external_id)) {
            return SocialApiResult::failure(SyncLogStatus::Failed, 'Video ID YouTube kosong atau tidak valid.');
        }

        $token = $this->resolveUsableToken($content);
        $apiKey = config('services.youtube.api_key');

        if (! $token && blank($apiKey)) {
            return SocialApiResult::failure(
                SyncLogStatus::AuthFailed,
                'Tidak ada akun YouTube terhubung atau YOUTUBE_API_KEY yang valid.'
            );
        }

        try {
            $request = Http::timeout(15);
            $query = [
                'part' => 'snippet,statistics',
                'id' => $content->external_id,
            ];

            if ($token) {
                $request = $request->withToken($token);
            } else {
                $query['key'] = $apiKey;
            }

            $response = $request->get('https://www.googleapis.com/youtube/v3/videos', $query);

            if ($response->failed()) {
                return $this->classifyHttpFailure($response, 'videos.list');
            }

            $video = data_get($response->json(), 'items.0');
            if (! $video) {
                return SocialApiResult::failure(
                    SyncLogStatus::PermissionDenied,
                    'Video YouTube tidak ditemukan atau bersifat privat.'
                );
            }

            $stats = $video['statistics'] ?? [];
            $snippet = $video['snippet'] ?? [];

            return SocialApiResult::ok([
                'title' => $snippet['title'] ?? $content->title,
                'description' => $snippet['description'] ?? $content->description,
                'published_at' => isset($snippet['publishedAt']) ? Carbon::parse($snippet['publishedAt']) : $content->published_at,
                'views' => isset($stats['viewCount']) ? (int) $stats['viewCount'] : null,
                'likes' => isset($stats['likeCount']) ? (int) $stats['likeCount'] : null,
                'comments' => isset($stats['commentCount']) ? (int) $stats['commentCount'] : null,
                // YouTube Data API v3 does not expose public share counts.
                'shares' => null,
                'raw_metrics' => $this->sanitizePayload($video),
            ]);
        } catch (ConnectionException $e) {
            return SocialApiResult::failure(SyncLogStatus::Unavailable, 'Koneksi ke YouTube Data API gagal: '.$e->getMessage());
        }
    }
}
