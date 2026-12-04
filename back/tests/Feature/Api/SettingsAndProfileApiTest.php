<?php

namespace Tests\Feature\Api;

use App\Models\Contact;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SettingsAndProfileApiTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function public_settings_have_safe_defaults(): void
    {
        $this->getJson('/api/v1/settings')
            ->assertOk()
            ->assertExactJson(['data' => ['email' => null, 'whatsapp' => null, 'socials' => [], 'cv' => null]]);
    }

    #[Test]
    public function the_owner_edits_contact_details_and_social_links(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/v1/admin/settings', [
            'email' => 'hello@example.com',
            'whatsapp' => '+20 10 1234 5678',
            'socials' => [
                ['platform' => 'github', 'url' => 'https://github.com/sherif', 'junk' => 'dropped'],
                ['platform' => 'linkedin', 'url' => 'https://linkedin.com/in/sherif'],
            ],
        ])->assertOk();

        // visitors see the saved values straight away
        $this->getJson('/api/v1/settings')
            ->assertJsonPath('data.email', 'hello@example.com')
            ->assertJsonPath('data.socials.0', ['platform' => 'github', 'url' => 'https://github.com/sherif'])
            ->assertJsonCount(2, 'data.socials');
    }

    #[Test]
    public function social_links_are_validated(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/v1/admin/settings', ['socials' => [['platform' => 'myspace', 'url' => 'https://x.com']]])
            ->assertUnprocessable()->assertJsonValidationErrors(['socials.0.platform']);

        $this->putJson('/api/v1/admin/settings', ['socials' => [['platform' => 'github', 'url' => 'javascript:alert(1)']]])
            ->assertUnprocessable()->assertJsonValidationErrors(['socials.0.url']);

        $this->putJson('/api/v1/admin/settings', ['socials' => [
            ['platform' => 'github', 'url' => 'https://a.com'], ['platform' => 'github', 'url' => 'https://b.com'],
        ]])->assertUnprocessable()->assertJsonValidationErrors(['socials.0.platform']); // one link per platform
    }

    #[Test]
    public function settings_writes_need_a_token(): void
    {
        $this->putJson('/api/v1/admin/settings', ['email' => 'a@b.com'])->assertUnauthorized();
    }

    #[Test]
    public function the_name_changes_without_the_password(): void
    {
        $user = User::factory()->create(['name' => 'Old']);
        Sanctum::actingAs($user);

        $this->putJson('/api/v1/admin/profile', ['name' => 'Sherif'])
            ->assertOk()->assertJsonPath('data.name', 'Sherif');
    }

    #[Test]
    public function changing_the_email_needs_the_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-password-1']);
        Sanctum::actingAs($user);

        $this->putJson('/api/v1/admin/profile', ['email' => 'new@example.com'])
            ->assertUnprocessable()->assertJsonValidationErrors(['current_password']);

        $this->putJson('/api/v1/admin/profile', ['email' => 'new@example.com', 'current_password' => 'wrong'])
            ->assertUnprocessable()->assertJsonValidationErrors(['current_password']);

        $this->putJson('/api/v1/admin/profile', ['email' => 'new@example.com', 'current_password' => 'old-password-1'])
            ->assertOk()->assertJsonPath('data.email', 'new@example.com');
    }

    #[Test]
    public function the_email_must_stay_unique(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        Sanctum::actingAs(User::factory()->create(['password' => 'old-password-1']));

        $this->putJson('/api/v1/admin/profile', ['email' => 'taken@example.com', 'current_password' => 'old-password-1'])
            ->assertUnprocessable()->assertJsonValidationErrors(['email']);
    }

    #[Test]
    public function a_new_password_must_be_strong_confirmed_and_works_for_the_next_login(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.com', 'password' => 'old-password-1']);
        Sanctum::actingAs($user);

        $this->putJson('/api/v1/admin/profile', ['password' => 'short1', 'password_confirmation' => 'short1', 'current_password' => 'old-password-1'])
            ->assertUnprocessable()->assertJsonValidationErrors(['password']);

        $this->putJson('/api/v1/admin/profile', ['password' => 'brand-new-pass-9', 'password_confirmation' => 'different', 'current_password' => 'old-password-1'])
            ->assertUnprocessable()->assertJsonValidationErrors(['password']);

        $this->putJson('/api/v1/admin/profile', ['password' => 'brand-new-pass-9', 'password_confirmation' => 'brand-new-pass-9', 'current_password' => 'old-password-1'])
            ->assertOk();

        $this->postJson('/api/v1/auth/login', ['email' => 'owner@example.com', 'password' => 'brand-new-pass-9'])->assertOk();
    }

    #[Test]
    public function stats_summarise_the_dashboard(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Project::factory()->count(2)->create();
        Project::factory()->draft()->create();
        Contact::factory()->count(2)->create();
        Contact::factory()->create(['status' => 'read']);

        $this->getJson('/api/v1/admin/stats?recent=1')
            ->assertOk()
            ->assertJsonPath('data.projects', 3)
            ->assertJsonPath('data.published', 2)
            ->assertJsonPath('data.messages', 3)
            ->assertJsonPath('data.messages_new', 2)
            ->assertJsonCount(3, 'data.recent_messages');
    }
}
