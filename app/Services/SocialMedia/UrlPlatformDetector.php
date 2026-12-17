<?php

namespace App\Services\SocialMedia;

use App\Enums\Platform;
use InvalidArgumentException;

class UrlPlatformDetector
{
    /**
     * @return array{platform: Platform, external_id: ?string, normalized_url: string, warning: ?string}
     */
    public function detect(string $url): array
    {
        $url = trim($url);

        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            throw new InvalidArgumentException('URL konten tidak valid.');
        }

        $parsed = parse_url($url);
        $scheme = strtolower($parsed['scheme'] ?? '');
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('URL harus menggunakan protokol http atau https.');
        }

        $host = strtolower($parsed['host'] ?? '');
        $host = preg_replace('/^www\./', '', $host) ?? $host;
        $path = $parsed['path'] ?? '';
        parse_str($parsed['query'] ?? '', $query);

        if ($this->isYouTubeHost($host)) {
            $externalId = $this->extractYouTubeId($host, $path, $query);

            return [
                'platform' => Platform::YouTube,
                'external_id' => $externalId,
                'normalized_url' => $url,
                'warning' => $externalId ? null : 'ID video YouTube tidak dapat diekstrak dari format URL ini.',
            ];
        }

        if ($this->isInstagramHost($host)) {
            $externalId = $this->extractInstagramId($path);

            return [
                'platform' => Platform::Instagram,
                'external_id' => $externalId,
                'normalized_url' => $url,
                'warning' => $externalId ? null : 'Shortcode postingan Instagram tidak ditemukan pada URL (gunakan tautan /p/, /reel/, atau /tv/).',
            ];
        }

        if ($this->isTikTokHost($host)) {
            $externalId = $this->extractTikTokId($path);
            $isShortLink = in_array($host, ['vm.tiktok.com', 'vt.tiktok.com'], true);

            return [
                'platform' => Platform::TikTok,
                'external_id' => $externalId,
                'normalized_url' => $url,
                'warning' => $externalId
                    ? null
                    : ($isShortLink
                        ? 'Tautan pendek TikTok tidak memuat Video ID secara langsung; gunakan tautan lengkap tiktok.com/@user/video/ID agar metrik dapat disinkronkan.'
                        : 'Video ID TikTok tidak ditemukan pada URL.'),
            ];
        }

        if ($this->isFacebookHost($host)) {
            $externalId = $this->extractFacebookId($host, $path, $query);

            return [
                'platform' => Platform::Facebook,
                'external_id' => $externalId,
                'normalized_url' => $url,
                'warning' => $externalId ? null : 'Post ID Facebook tidak dapat diekstrak secara otomatis dari URL ini.',
            ];
        }

        throw new InvalidArgumentException('Platform media sosial tidak didukung. Gunakan tautan Instagram, TikTok, YouTube, atau Facebook.');
    }

    private function isYouTubeHost(string $host): bool
    {
        return in_array($host, ['youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtu.be'], true);
    }

    private function isInstagramHost(string $host): bool
    {
        return in_array($host, ['instagram.com', 'm.instagram.com', 'instagr.am'], true);
    }

    private function isTikTokHost(string $host): bool
    {
        return in_array($host, ['tiktok.com', 'm.tiktok.com', 'vm.tiktok.com', 'vt.tiktok.com'], true);
    }

    private function isFacebookHost(string $host): bool
    {
        return in_array($host, ['facebook.com', 'm.facebook.com', 'web.facebook.com', 'fb.watch'], true);
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function extractYouTubeId(string $host, string $path, array $query): ?string
    {
        if ($host === 'youtu.be') {
            $segment = trim($path, '/');
            $segment = explode('/', $segment)[0] ?? '';

            return preg_match('/^[A-Za-z0-9_-]{6,20}$/', $segment) ? $segment : null;
        }

        if (! empty($query['v']) && is_string($query['v']) && preg_match('/^[A-Za-z0-9_-]{6,20}$/', $query['v'])) {
            return $query['v'];
        }

        if (preg_match('#^/(?:shorts|embed|live|v)/([A-Za-z0-9_-]{6,20})#', $path, $matches)) {
            return $matches[1];
        }

        return null;
    }

    private function extractInstagramId(string $path): ?string
    {
        if (preg_match('#^/(?:p|reel|reels|tv)/([A-Za-z0-9_-]{5,50})#', $path, $matches)) {
            return $matches[1];
        }

        return null;
    }

    private function extractTikTokId(string $path): ?string
    {
        if (preg_match('#/video/(\d{10,30})#', $path, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function extractFacebookId(string $host, string $path, array $query): ?string
    {
        if ($host === 'fb.watch') {
            return null;
        }

        if (! empty($query['story_fbid']) && is_string($query['story_fbid'])) {
            $pageId = isset($query['id']) && is_string($query['id']) ? $query['id'] : null;

            return $pageId ? "{$pageId}_{$query['story_fbid']}" : $query['story_fbid'];
        }

        if (! empty($query['v']) && is_string($query['v']) && preg_match('/^\d{5,30}$/', $query['v'])) {
            return $query['v'];
        }

        if (preg_match('#/(?:posts|videos|reel)/([A-Za-z0-9_.-]{5,80})#', $path, $matches)) {
            return $matches[1];
        }

        return null;
    }
}
