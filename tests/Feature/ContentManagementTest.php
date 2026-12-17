<?php

namespace Tests\Feature;

use App\Enums\Platform;
use App\Enums\SyncStatus;
use App\Jobs\SyncContentMetricsJob;
use App\Models\Campaign;
use App\Models\Content;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ContentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_adding_content_detects_platform_prevents_duplicates_and_queues_sync_when_configured(): void
    {
        Queue::fake();
        config(['services.youtube.api_key' => 'fake-youtube-key']);

        $user = User::factory()->marketing()->create();
        $campaign = Campaign::factory()->create(['created_by' => $user->id]);

        $this->actingAs($user)
            ->post(route('contents.store'), [
                'post_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'title' => 'Promo Video Launch',
                'campaign_id' => $campaign->id,
                'description' => 'Video peluncuran resmi',
            ])
            ->assertRedirect();

        $content = Content::firstOrFail();
        $this->assertSame(Platform::YouTube, $content->platform);
        $this->assertSame('dQw4w9WgXcQ', $content->external_id);
        $this->assertSame(SyncStatus::Pending, $content->sync_status);

        Queue::assertPushed(SyncContentMetricsJob::class, function (SyncContentMetricsJob $job) use ($content): bool {
            return $job->contentId === $content->id;
        });

        // Duplicate prevention check
        $this->actingAs($user)
            ->post(route('contents.store'), [
                'post_url' => 'https://youtu.be/dQw4w9WgXcQ',
                'title' => 'Duplicate URL',
            ])
            ->assertSessionHasErrors('post_url');

        $this->assertSame(1, Content::count());
    }

    public function test_adding_content_when_platform_not_configured_sets_not_configured_status(): void
    {
        config(['services.tiktok.client_key' => null, 'services.tiktok.client_secret' => null, 'services.tiktok.redirect_uri' => null]);

        $user = User::factory()->marketing()->create();

        $this->actingAs($user)
            ->post(route('contents.store'), [
                'post_url' => 'https://www.tiktok.com/@brand/video/7312345678901234567',
                'title' => 'TikTok Promo',
            ])
            ->assertRedirect();

        $content = Content::firstOrFail();
        $this->assertSame(Platform::TikTok, $content->platform);
        $this->assertSame(SyncStatus::NotConfigured, $content->sync_status);
    }

    public function test_user_can_update_and_delete_own_content(): void
    {
        $user = User::factory()->marketing()->create();
        $content = Content::factory()->create(['user_id' => $user->id, 'social_account_id' => null]);

        $this->actingAs($user)
            ->put(route('contents.update', $content), [
                'title' => 'Edited Content Title',
                'description' => 'Updated desc',
            ])
            ->assertRedirect(route('contents.show', $content));

        $this->assertSame('Edited Content Title', $content->fresh()->title);

        $this->actingAs($user)
            ->delete(route('contents.destroy', $content))
            ->assertRedirect(route('contents.index'));

        $this->assertDatabaseMissing('contents', ['id' => $content->id]);
    }
}
