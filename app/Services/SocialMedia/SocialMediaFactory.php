<?php

namespace App\Services\SocialMedia;

use App\Enums\Platform;

class SocialMediaFactory
{
    public function make(Platform $platform): SocialMediaInterface
    {
        return match ($platform) {
            Platform::Instagram => app(InstagramService::class),
            Platform::TikTok => app(TikTokService::class),
            Platform::YouTube => app(YouTubeService::class),
            Platform::Facebook => app(FacebookService::class),
        };
    }
}
