<?php

declare(strict_types=1);

namespace Modules\Identity\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_an_account_and_returns_a_working_token(): void
    {
        $response = $this->postJson('/api/v1/auth/register', $this->payload(['email' => 'Jane@Example.com']))
            ->assertCreated()
            ->assertJsonPath('data.user.name', 'Jane Doe')
            ->assertJsonPath('data.user.username', 'Jane_Doe')
            ->assertJsonPath('data.user.email', 'jane@example.com')
            ->assertJsonPath('data.user.bio', 'Hello there')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonStructure(['data' => ['user' => ['id', 'created_at'], 'token', 'expires_at']])
            ->assertJsonMissingPath('data.user.password');

        $this->getJson('/api/v1/me', ['Authorization' => 'Bearer '.$response->json('data.token')])
            ->assertOk()
            ->assertJsonPath('data.id', $response->json('data.user.id'));

        $this->assertDatabaseHas('users', ['email' => 'jane@example.com', 'username' => 'Jane_Doe']);
        $this->assertNotSame('secret-pass-1', UserModel::query()->sole()->password);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidPayloads(): array
    {
        return [
            'missing name' => [['name' => null], 'name'],
            'name too long' => [['name' => str_repeat('a', 51)], 'name'],
            'username with a space' => [['username' => 'jane doe'], 'username'],
            'username too short' => [['username' => 'jd'], 'username'],
            'invalid email' => [['email' => 'not-an-email'], 'email'],
            'password too short' => [['password' => 'short'], 'password'],
            'bio too long' => [['bio' => str_repeat('b', 161)], 'bio'],
        ];
    }

    /**
     * @param  array<string, mixed>  $override
     */
    #[DataProvider('invalidPayloads')]
    public function test_rejects_invalid_input_with_field_errors(array $override, string $field): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload($override))
            ->assertUnprocessable()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('type', '/problems/validation-failed')
            ->assertJsonValidationErrors([$field]);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_rejects_an_email_that_is_already_registered(): void
    {
        UserModel::factory()
            ->create(['email' => 'jane@example.com']);

        $this->postJson('/api/v1/auth/register', $this->payload(['email' => 'JANE@example.com']))
            ->assertUnprocessable()
            ->assertJsonPath('type', '/problems/email-already-taken')
            ->assertJsonPath('errors.email.0', 'This email address is already registered.');
    }

    public function test_rejects_a_username_that_is_taken_in_another_case(): void
    {
        UserModel::factory()
            ->create(['username' => 'jane_doe']);

        $this->postJson('/api/v1/auth/register', $this->payload(['username' => 'Jane_Doe']))
            ->assertUnprocessable()
            ->assertJsonPath('type', '/problems/username-already-taken')
            ->assertJsonValidationErrors(['username']);
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Jane Doe',
            'username' => 'Jane_Doe',
            'email' => 'jane@example.com',
            'password' => 'secret-pass-1',
            'bio' => 'Hello there',
            'device_name' => 'iphone',
        ], $override);
    }
}
