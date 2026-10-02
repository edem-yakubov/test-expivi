<?php

declare(strict_types=1);

namespace Modules\Identity\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Modules\Shared\Domain\Model\UserId;
use Tests\TestCase;

final class UserProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_me_returns_the_own_account_including_the_email(): void
    {
        $jane = UserModel::factory()
            ->create(['email' => 'jane@example.com']);
        Sanctum::actingAs($jane);

        $this->getJson('/api/v1/me')
            ->assertOk()
            ->assertExactJson(['data' => [
                'id' => $jane->id,
                'name' => $jane->name,
                'username' => $jane->username,
                'email' => 'jane@example.com',
                'bio' => $jane->bio,
                'avatar' => null,
                'created_at' => $jane->created_at->toAtomString(),
            ]]);
    }

    public function test_a_public_profile_shows_no_private_fields(): void
    {
        $john = UserModel::factory()
            ->create();
        Sanctum::actingAs(UserModel::factory()->create());

        $this->getJson("/api/v1/users/{$john->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $john->id)
            ->assertJsonPath('data.username', $john->username)
            ->assertJsonPath('data.counts', ['posts' => 0, 'liked_posts' => 0, 'comments' => 0])
            ->assertJsonMissingPath('data.email');
    }

    public function test_an_unknown_user_is_a_404_problem(): void
    {
        Sanctum::actingAs(UserModel::factory()->create());

        $this->getJson('/api/v1/users/'.UserId::generate()->value)
            ->assertNotFound()
            ->assertJsonPath('type', '/problems/user-not-found');

        $this->getJson('/api/v1/users/not-a-uuid')
            ->assertNotFound()
            ->assertJsonPath('type', 'about:blank');
    }

    public function test_profiles_and_the_own_account_require_authentication_even_without_a_json_accept_header(): void
    {
        $john = UserModel::factory()
            ->create();

        $this->getJson("/api/v1/users/{$john->id}")
            ->assertUnauthorized();
        $this->get('/api/v1/me')
            ->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/problem+json');
    }
}
