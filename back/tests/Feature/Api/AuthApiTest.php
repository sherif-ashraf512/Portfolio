<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::factory()->create(['email' => 'owner@example.com', 'password' => 'correct-horse']);
    }

    #[Test]
    public function login_returns_a_bearer_token(): void
    {
        $this->owner();

        $this->postJson('/api/v1/auth/login', ['email' => 'owner@example.com', 'password' => 'correct-horse'])
            ->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonStructure(['data' => ['token', 'user' => ['name', 'email']]])
            ->assertJsonMissingPath('data.user.password');
    }

    #[Test]
    public function wrong_credentials_are_rejected_without_saying_which_part_is_wrong(): void
    {
        $this->owner();

        $this->postJson('/api/v1/auth/login', ['email' => 'owner@example.com', 'password' => 'wrong'])
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Invalid credentials.']);

        $this->postJson('/api/v1/auth/login', ['email' => 'ghost@example.com', 'password' => 'wrong'])
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Invalid credentials.']);
    }

    #[Test]
    public function login_is_rate_limited(): void
    {
        $this->owner();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'owner@example.com', 'password' => 'x'])
                ->assertUnauthorized();
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'owner@example.com', 'password' => 'x'])
            ->assertStatus(429);
    }

    #[Test]
    public function me_needs_a_token(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(['name' => 'Sherif']));

        $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.name', 'Sherif');
    }

    #[Test]
    public function logout_revokes_the_token(): void
    {
        $this->owner();

        $token = $this->postJson('/api/v1/auth/login', ['email' => 'owner@example.com', 'password' => 'correct-horse'])
            ->json('data.token');

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

        $this->app['auth']->forgetGuards(); // otherwise the guard remembers the user inside one test
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    #[Test]
    public function signing_in_again_signs_out_the_old_token(): void
    {
        $this->owner();
        $login = fn () => $this->postJson('/api/v1/auth/login', ['email' => 'owner@example.com', 'password' => 'correct-horse'])->json('data.token');

        $old = $login();
        $new = $login();

        $this->app['auth']->forgetGuards();
        $this->withToken($old)->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($new)->getJson('/api/v1/auth/me')->assertOk();
    }

    #[Test]
    public function there_is_no_public_registration(): void
    {
        $this->postJson('/api/v1/auth/register', ['email' => 'a@b.com', 'password' => 'password123'])->assertNotFound();
    }
}
