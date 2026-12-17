<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Campaign;
use App\Models\Content;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_login_update_profile_change_password_and_logout(): void
    {
        $user = User::factory()->marketing()->create([
            'password' => Hash::make('SecretPass123'),
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'SecretPass123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->put(route('profile.update'), [
            'name' => 'Updated Marketer',
            'email' => $user->email,
        ])->assertRedirect();

        $this->assertSame('Updated Marketer', $user->fresh()->name);

        $this->put(route('profile.password'), [
            'current_password' => 'SecretPass123',
            'password' => 'NewSecretPass456',
            'password_confirmation' => 'NewSecretPass456',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('NewSecretPass456', $user->fresh()->password));

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->inactive()->create([
            'password' => Hash::make('SecretPass123'),
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'SecretPass123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_marketing_role_is_blocked_from_admin_routes_and_other_users_content(): void
    {
        $admin = User::factory()->admin()->create();
        $marketer = User::factory()->marketing()->create();
        $adminContent = Content::factory()->create(['user_id' => $admin->id, 'social_account_id' => null]);
        $campaign = Campaign::factory()->create(['created_by' => $admin->id]);

        $this->actingAs($marketer);

        $this->get(route('users.index'))->assertStatus(403);
        $this->get(route('social-accounts.index'))->assertStatus(403);
        $this->get(route('campaigns.create'))->assertStatus(403);
        $this->post(route('campaigns.store'), ['name' => 'Unauthorized', 'status' => 'active'])->assertStatus(403);
        $this->delete(route('campaigns.destroy', $campaign))->assertStatus(403);

        // Marketing cannot edit or delete content created by another user
        $this->get(route('contents.edit', $adminContent))->assertStatus(403);
        $this->delete(route('contents.destroy', $adminContent))->assertStatus(403);

        // Marketing CAN view dashboard, campaigns, analytics, reports
        $this->get(route('dashboard'))->assertStatus(200);
        $this->get(route('campaigns.index'))->assertStatus(200);
        $this->get(route('campaigns.show', $campaign))->assertStatus(200);
        $this->get(route('analytics.index'))->assertStatus(200);
        $this->get(route('reports.index'))->assertStatus(200);
    }

    public function test_admin_can_manage_users(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'New Team Member',
                'email' => 'member@company.test',
                'role' => UserRole::Marketing->value,
                'password' => 'StrongPass123',
                'password_confirmation' => 'StrongPass123',
                'is_active' => '1',
            ])
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'member@company.test',
            'role' => UserRole::Marketing->value,
        ]);
    }
}
