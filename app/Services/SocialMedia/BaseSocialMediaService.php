<?php

namespace App\Services\SocialMedia;

use App\Enums\SocialAccountStatus;
use App\Enums\SyncLogStatus;
use App\Models\Content;
use App\Models\SocialAccount;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Log;

abstract class BaseSocialMediaService implements SocialMediaInterface
{
    public function requiresConnectedAccount(): bool
    {
        return true;
    }

    protected function classifyHttpFailure(Response $response, string $context): SocialApiResult
    {
        $statusCode = $response->status();
        $body = $response->json() ?? [];

        $apiMessage = data_get($body, 'error.message')
            ?? data_get($body, 'error_description')
            ?? data_get($body, 'message')
            ?? "HTTP {$statusCode}";

        $apiCode = (string) (data_get($body, 'error.code')
            ?? data_get($body, 'error')
            ?? $statusCode);

        Log::warning("Social API failure [{$this->platform()->value}] {$context}", [
            'status_code' => $statusCode,
            'error_code' => $apiCode,
            'message' => $apiMessage,
        ]);

        if ($statusCode === 429) {
            $retryAfter = (int) ($response->header('Retry-After') ?? 60);

            return SocialApiResult::failure(
                SyncLogStatus::RateLimited,
                "Batas permintaan API {$this->platform()->label()} tercapai. Coba lagi dalam {$retryAfter} detik.",
                $apiCode,
                $retryAfter
            );
        }

        if ($statusCode === 401) {
            return SocialApiResult::failure(
                SyncLogStatus::AuthFailed,
                "Autentikasi atau token {$this->platform()->label()} tidak valid atau telah kedaluwarsa.",
                $apiCode
            );
        }

        if ($statusCode === 403) {
            return SocialApiResult::failure(
                SyncLogStatus::PermissionDenied,
                "Izin API {$this->platform()->label()} tidak mencukupi untuk mengakses konten ini ({$apiMessage}).",
                $apiCode
            );
        }

        if ($statusCode >= 500) {
            return SocialApiResult::failure(
                SyncLogStatus::Unavailable,
                "Layanan API {$this->platform()->label()} sedang tidak tersedia ({$statusCode}).",
                $apiCode
            );
        }

        return SocialApiResult::failure(
            SyncLogStatus::Failed,
            "Gagal mengambil data {$this->platform()->label()}: {$apiMessage}",
            $apiCode
        );
    }

    /**
     * Strip sensitive credential keys before persisting raw payloads.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function sanitizePayload(array $payload): array
    {
        $sensitiveKeys = [
            'access_token',
            'refresh_token',
            'client_secret',
            'app_secret',
            'api_key',
            'key',
            'secret',
            'authorization',
            'token',
        ];

        $sanitized = [];
        foreach ($payload as $k => $value) {
            if (is_string($k) && in_array(strtolower($k), $sensitiveKeys, true)) {
                continue;
            }

            if (is_array($value)) {
                $sanitized[$k] = $this->sanitizePayload($value);
            } else {
                $sanitized[$k] = $value;
            }
        }

        return $sanitized;
    }

    protected function resolveUsableToken(Content $content): ?string
    {
        $account = $content->socialAccount;

        if (! $account || $account->status === SocialAccountStatus::Disconnected) {
            return null;
        }

        $connection = $account->socialConnection;
        if (! $connection || ! $connection->access_token) {
            return null;
        }

        if ($account->isTokenExpired() && $connection->refresh_token) {
            $refreshed = $this->refreshToken($account);
            if ($refreshed->success) {
                $account->refresh();

                return $account->socialConnection?->access_token;
            }

            return null;
        }

        return $account->isTokenExpired() ? null : $connection->access_token;
    }

    public function disconnect(SocialAccount $account): bool
    {
        $account->socialConnection()?->delete();
        $account->update([
            'status' => SocialAccountStatus::Disconnected,
            'last_error' => null,
        ]);

        return true;
    }
}
