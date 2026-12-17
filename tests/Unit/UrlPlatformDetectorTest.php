<?php

namespace Tests\Unit;

use App\Enums\Platform;
use App\Services\SocialMedia\UrlPlatformDetector;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class UrlPlatformDetectorTest extends TestCase
{
    private UrlPlatformDetector $detector;

    protected function setUp(): void
    {
        parent::setUp();
        $this->detector = new UrlPlatformDetector;
    }

    public function test_it_detects_youtube_formats(): void
    {
        $watch = $this->detector->detect('https://www.youtube.com/watch?v=dQw4w9WgXcQ');
        $this->assertSame(Platform::YouTube, $watch['platform']);
        $this->assertSame('dQw4w9WgXcQ', $watch['external_id']);

        $short = $this->detector->detect('https://youtu.be/abcDEF12345');
        $this->assertSame(Platform::YouTube, $short['platform']);
        $this->assertSame('abcDEF12345', $short['external_id']);

        $shorts = $this->detector->detect('https://youtube.com/shorts/xyz98765432');
        $this->assertSame(Platform::YouTube, $shorts['platform']);
        $this->assertSame('xyz98765432', $shorts['external_id']);
    }

    public function test_it_detects_instagram_formats(): void
    {
        $reel = $this->detector->detect('https://www.instagram.com/reel/C_demoReel01/');
        $this->assertSame(Platform::Instagram, $reel['platform']);
        $this->assertSame('C_demoReel01', $reel['external_id']);

        $post = $this->detector->detect('https://instagram.com/p/C987654321/');
        $this->assertSame(Platform::Instagram, $post['platform']);
        $this->assertSame('C987654321', $post['external_id']);
    }

    public function test_it_detects_tiktok_formats(): void
    {
        $full = $this->detector->detect('https://www.tiktok.com/@brand/video/7312345678901234567');
        $this->assertSame(Platform::TikTok, $full['platform']);
        $this->assertSame('7312345678901234567', $full['external_id']);

        $short = $this->detector->detect('https://vm.tiktok.com/ZM12345/');
        $this->assertSame(Platform::TikTok, $short['platform']);
        $this->assertNull($short['external_id']);
        $this->assertNotNull($short['warning']);
    }

    public function test_it_detects_facebook_formats(): void
    {
        $post = $this->detector->detect('https://www.facebook.com/officialpage/posts/102938475610293');
        $this->assertSame(Platform::Facebook, $post['platform']);
        $this->assertSame('102938475610293', $post['external_id']);

        $permalink = $this->detector->detect('https://www.facebook.com/permalink.php?story_fbid=99887766&id=11223344');
        $this->assertSame(Platform::Facebook, $permalink['platform']);
        $this->assertSame('11223344_99887766', $permalink['external_id']);
    }

    public function test_it_rejects_invalid_url_and_unsupported_platforms(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->detector->detect('not-a-valid-url');
    }

    public function test_it_rejects_unsupported_social_platform(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->detector->detect('https://example.com/posts/12345');
    }
}
