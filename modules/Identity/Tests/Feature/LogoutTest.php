<?php

declare(strict_types=1);

namespace Modules\Identity\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Tests\TestCase;

final class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_revokes_only_the_token_used_for_the_request(): void
    {
        UserModel::factory()
            ->create(['email' => 'jane@example.com', 'password' => Hash::make('secret-pass-1')]);
        $phone = $this->logIn('phone');
        $laptop = $this->logIn('laptop');

        $this->withToken($phone)
            ->postJson('/api/v1/auth/logout')
            ->assertNoContent();

        $this->me($phone)
            ->assertUnauthorized();
        $this->me($laptop)
            ->assertOk();
    }

    public function test_requires_authentication(): void
    {
        $this->postJson('/api/v1/auth/logout')
            ->assertUnauthorized();
    }

    private function logIn(string $device): string
    {
        return (string) $this->postJson('/api/v1/auth/login', [
            'email' => 'jane@example.com',
            'password' => 'secret-pass-1',
            'device_name' => $device,
        ])
            ->json('data.token');
    }

    /**
     * @return TestResponse<JsonResponse>
     */
    private function me(string $token): TestResponse
    {
        // The auth manager caches the resolved user per application instance; forget it between requests
        $this->app->make('auth')
            ->forgetGuards();

        return $this->withToken($token)
            ->getJson('/api/v1/me');
    }
}
