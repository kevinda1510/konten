<?php

namespace App\Services\SocialMedia;

use App\Enums\Platform;
use App\Models\Content;
use App\Models\SocialAccount;

interface SocialMediaInterface
{
    public function platform(): Platform;

    public function requiresConnectedAccount(): bool;

    public function isConfigured(): bool;

    /**
     * @return array<int, string>
     */
    public function missingConfigKeys(): array;

    public function getAuthorizationUrl(string $state, ?string $codeChallenge = null): string;

    /**
     * @param  array<string, mixed>  $params
     */
    public function authenticate(string $code, array $params = []): SocialApiResult;

    public function refreshToken(SocialAccount $account): SocialApiResult;

    public function validateContent(Content $content): SocialApiResult;

    public function getContentDetails(Content $content): SocialApiResult;

    public function getMetrics(Content $content): SocialApiResult;

    public function disconnect(SocialAccount $account): bool;
}
