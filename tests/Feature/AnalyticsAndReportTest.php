<?php

namespace Tests\Feature;

use App\Enums\Platform;
use App\Models\Campaign;
use App\Models\Content;
use App\Models\ContentMetric;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsAndReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_analytics_and_excel_pdf_reports_work_with_database_metrics(): void
    {
        $user = User::factory()->marketing()->create();
        $campaign = Campaign::factory()->create(['name' => 'Q4 Launch', 'created_by' => $user->id]);
        $content = Content::factory()->create([
            'user_id' => $user->id,
            'campaign_id' => $campaign->id,
            'social_account_id' => null,
            'platform' => Platform::YouTube,
            'title' => 'Hero Video',
        ]);

        ContentMetric::factory()->create([
            'content_id' => $content->id,
            'views' => 5000,
            'likes' => 400,
            'comments' => 50,
            'shares' => 50,
            'recorded_at' => now(),
        ]);

        $this->actingAs($user);

        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('5,000')
            ->assertSee('Hero Video');

        $this->get(route('analytics.index', ['platform' => Platform::YouTube->value]))
            ->assertStatus(200)
            ->assertSee('10.00%');

        $this->get(route('reports.index'))
            ->assertStatus(200)
            ->assertSee('Q4 Launch');

        $excelResponse = $this->get(route('reports.excel'));
        $excelResponse->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $excelResponse->headers->get('content-type')
        );

        $pdfResponse = $this->get(route('reports.pdf'));
        $pdfResponse->assertStatus(200);
        $this->assertStringContainsString(
            'application/pdf',
            (string) $pdfResponse->headers->get('content-type')
        );
    }
}
