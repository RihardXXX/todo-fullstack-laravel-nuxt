<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'john@example.com',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'john@example.com',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'user' => ['id', 'name', 'email', 'role', 'is_admin'],
                'token',
            ])
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.email', 'john@example.com')
            ->assertJsonPath('user.role', 'user')
            ->assertJsonPath('user.is_admin', false);

        $this->assertIsString($response->json('token'));
        $this->assertNotEmpty($response->json('token'));
    }

    public function test_admin_login_exposes_admin_role(): void
    {
        User::factory()->admin()->create([
            'email' => 'boss@example.com',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'boss@example.com',
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonPath('user.role', 'admin')
            ->assertJsonPath('user.is_admin', true);
    }

    public function test_login_fails_with_invalid_password(): void
    {
        User::factory()->create([
            'email' => 'john@example.com',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'john@example.com',
            'password' => 'wrong-password',
        ])
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'errors'])
            ->assertJsonValidationErrors('email');
    }

    public function test_login_fails_with_unknown_email(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => 'nobody@example.com',
            'password' => 'password',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->postJson('/api/auth/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_authenticated_user_can_fetch_their_profile(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonStructure(['data' => ['id', 'name', 'email', 'role', 'is_admin']])
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.is_admin', false);
    }

    public function test_guest_cannot_fetch_profile(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_guest_cannot_logout(): void
    {
        $this->postJson('/api/auth/logout')->assertUnauthorized();
    }

    public function test_user_can_logout_and_token_is_invalidated(): void
    {
        $user = User::factory()->create([
            'email' => 'john@example.com',
        ]);

        $token = $this->postJson('/api/auth/login', [
            'email' => 'john@example.com',
            'password' => 'password',
        ])->assertOk()->json('token');

        $this->assertDatabaseCount('personal_access_tokens', 1);

        // The freshly issued token works.
        $this->withToken($token)->getJson('/api/user')->assertOk();

        // Logging out revokes the current token.
        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Drop the guard's per-request user cache so the next call re-resolves
        // the bearer token against the database, exactly like a fresh HTTP
        // request would in production.
        $this->app['auth']->forgetGuards();

        // The revoked token can no longer authenticate.
        $this->withToken($token)->getJson('/api/user')->assertUnauthorized();
    }
}
