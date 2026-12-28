<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_via_api_always_creates_penyewa(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'username' => 'apitest',
            'email' => 'apitest@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ])
            ->assertCreated()
            ->assertJsonPath('data.role', 'penyewa')
            ->assertJsonPath('data.email', 'apitest@example.com')
            ->assertJsonMissingPath('data.password');

        $this->assertDatabaseHas('users', [
            'email' => 'apitest@example.com',
            'role' => 'penyewa',
        ]);
    }

    public function test_register_validation_error_uses_code_format(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'username' => '',
            'email' => 'bukan-email',
            'password' => 'short',
            'password_confirmation' => 'beda',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors(['username', 'email', 'password']);
    }

    public function test_login_returns_token_that_works_for_me_and_legacy_user(): void
    {
        $user = User::factory()->penyewa()->create([
            'email' => 'loginapi@example.com',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'loginapi@example.com',
            'password' => 'password', // factory default password
            'device_name' => 'phpunit',
        ])->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', 'loginapi@example.com')
            ->assertJsonPath('data.user.role', 'penyewa');

        $token = $response->json('data.token');
        $this->assertNotEmpty($token);

        $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        // Legacy endpoint keeps its unwrapped response shape.
        $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('id', $user->id)
            ->assertJsonMissingPath('data.id');
    }

    public function test_login_with_wrong_password_is_401_with_code(): void
    {
        User::factory()->create(['email' => 'salah@example.com']);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'salah@example.com',
            'password' => 'password-salah',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('code', 'unauthenticated');
    }

    public function test_me_without_token_is_401_with_code(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'unauthenticated');
    }

    public function test_logout_revokes_current_token(): void
    {
        $user = User::factory()->pemilik()->create();
        $token = $user->createToken('phpunit', ['role:pemilik'])->plainTextToken;

        $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->postJson('/api/v1/auth/logout')
            ->assertNoContent();

        // Forget the guard cached by the test framework so the next request
        // re-resolves the (now revoked) token instead of reusing the user.
        auth()->forgetGuards();

        $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_login_creates_token_with_role_ability(): void
    {
        $user = User::factory()->admin()->create(['email' => 'adminapi@example.com']);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'adminapi@example.com',
            'password' => 'password',
        ])->assertOk();

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'tokenable_type' => User::class,
            'name' => 'api',
        ]);

        $accessToken = $user->tokens()->latest('id')->first();
        $this->assertContains('role:admin', $accessToken->abilities);
    }

    public function test_sanctum_acting_as_still_works_for_guarded_api(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['role:penyewa']);

        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);
    }
}
