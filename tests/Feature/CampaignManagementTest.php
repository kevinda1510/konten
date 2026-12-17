<?php

namespace Tests\Feature;

use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampaignManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_view_update_and_delete_campaign(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('campaigns.store'), [
                'name' => 'Ramadan Brand Campaign',
                'description' => 'Promosi Ramadan',
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-31',
                'status' => CampaignStatus::Active->value,
            ])
            ->assertRedirect();

        $campaign = Campaign::firstOrFail();
        $this->assertSame('Ramadan Brand Campaign', $campaign->name);

        $this->actingAs($admin)->get(route('campaigns.show', $campaign))->assertStatus(200);

        $this->actingAs($admin)
            ->put(route('campaigns.update', $campaign), [
                'name' => 'Ramadan Brand Campaign v2',
                'status' => CampaignStatus::Paused->value,
            ])
            ->assertRedirect(route('campaigns.show', $campaign));

        $this->assertSame('Ramadan Brand Campaign v2', $campaign->fresh()->name);
        $this->assertSame(CampaignStatus::Paused, $campaign->fresh()->status);

        $this->actingAs($admin)
            ->delete(route('campaigns.destroy', $campaign))
            ->assertRedirect(route('campaigns.index'));

        $this->assertDatabaseMissing('campaigns', ['id' => $campaign->id]);
    }
}
