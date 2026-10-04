<?php

declare(strict_types=1);

namespace Modules\Identity\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Tests\TestCase;

final class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        UserModel::factory()
            ->create(['email' => 'jane@example.com', 'password' => Hash::make('secret-pass-1')]);
    }

    public function test_returns_the_account_and_a_new_token_with_status_200(): void
    {
        $this->postJson(
            '/api/v1/auth/login',
            ['email' => 'Jane@Example.com', 'password' => 'secret-pass-1', 'device_name' => 'laptop']
        )
            ->assertOk()
            ->assertJsonPath('data.user.email', 'jane@example.com')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonStructure(['data' => ['token', 'expires_at']]);

        $this->assertDatabaseHas('personal_access_tokens', ['name' => 'laptop']);
    }

    public function test_a_wrong_password_and_an_unknown_email_get_the_same_answer(): void
    {
        $wrongPassword = $this->postJson(
            '/api/v1/auth/login',
            ['email' => 'jane@example.com', 'password' => 'wrong-password']
        )
            ->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertExactJson([
                'type' => '/problems/invalid-credentials',
                'title' => 'Invalid credentials',
                'status' => 401,
                'detail' => 'These credentials do not match our records.',
            ]);

        $unknownEmail = $this->postJson(
            '/api/v1/auth/login',
            ['email' => 'nobody@example.com', 'password' => 'wrong-password']
        )
            ->assertUnauthorized();

        $this->assertSame($wrongPassword->json(), $unknownEmail->json());
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_repeated_failures_are_throttled(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/v1/auth/login', ['email' => 'jane@example.com', 'password' => 'wrong-password'])
                ->assertUnauthorized();
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'jane@example.com', 'password' => 'secret-pass-1'])
            ->assertTooManyRequests()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertHeader('Retry-After');
    }
}
