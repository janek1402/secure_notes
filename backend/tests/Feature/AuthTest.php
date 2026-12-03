<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Password must be hashed and never returned.
     */
    public function test_user_can_register(): void
    {
        $data = [
            'name' => 'John Doe',
            'email' => 'john.doe@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ];

        $response = $this->postJson('/api/register', $data);

        $response->assertStatus(201);
        $response->assertJsonPath('data.email', $data['email']);
        $response->assertJsonMissingPath('data.password');
        $this->assertDatabaseHas('users', [
            'email' => $data['email'],
        ]);

        $user = User::where('email', $data['email'])->firstOrFail();

        $this->assertNotSame($data['password'], $user->password);
        $this->assertTrue(Hash::check($data['password'], $user->password));
    }

    public function test_register_fails_with_duplicate_email(): void
    {
        $user = User::factory()->create();

        $data = [
            'name' => 'Jane Doe',
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ];

        $response = $this->postJson('/api/register', $data);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['email']);
    }

    public function test_user_can_login_and_receives_token(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password'),
        ]);

        $data = [
            'email' => $user->email,
            'password' => 'password',
        ];

        $response = $this->postJson('/api/login', $data);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'token',
            'user' => ['id', 'name', 'email'],
        ]);

        $response->assertJsonMissingPath('user.password');
    }

    public function test_login_fails_with_same_message_for_wrong_password_and_unknown_email(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password'),
        ]);

        $wrongPassword = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $wrongPassword->assertStatus(401);
        $wrongPassword->assertJsonPath('message', 'Invalid credentials.');

        $unknownEmail = $this->postJson('/api/login', [
            'email' => 'nonexistent@example.com',
            'password' => 'password',
        ]);

        $unknownEmail->assertStatus(401);

        $this->assertSame($wrongPassword->json(), $unknownEmail->json());
    }

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $response = $this->postJson('/api/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ]);

            $response->assertUnauthorized();
        }

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertTooManyRequests();
    }

    public function test_logout_revokes_current_token(): void
    {
        $user = User::factory()->create();

        $token = $user->createToken('test-token')->plainTextToken;
        $user->createToken('other-device');

        $this->withToken($token)->postJson('/api/logout')->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 1);

        // The guard caches the user between requests in one test;
        // reset it so the next request really checks the token.
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_login_rejects_non_string_email(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => ['not-a-string'],
            'password' => 'password',
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['email']);
    }
}
