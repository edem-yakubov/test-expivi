<?php

declare(strict_types=1);

namespace Modules\Identity\Tests\Integration\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Identity\Application\Port\AccessTokens;
use Modules\Identity\Infrastructure\Auth\PersonalAccessToken;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Modules\Shared\Domain\Model\UserId;
use Tests\TestCase;

final class SanctumAccessTokensTest extends TestCase
{
    use RefreshDatabase;

    public function test_issued_tokens_identify_the_user_and_expire_after_the_configured_lifetime(): void
    {
        $this->travelTo('2026-09-30 12:00:00');
        $user = UserModel::factory()
            ->create();

        $issued = $this->app->make(AccessTokens::class)
            ->issue(UserId::fromString($user->id), 'iphone');

        $token = Sanctum::$personalAccessTokenModel::findToken($issued->plainTextToken);
        $this->assertInstanceOf(PersonalAccessToken::class, $token);
        $tokenKey = UserId::fromString((string) $token->getKey());
        $this->assertTrue($tokenKey->equals(UserId::fromString(explode('|', $issued->plainTextToken)[0])));
        $this->assertSame($user->id, $token->tokenable_id);
        $this->assertSame('user', $token->tokenable_type);
        $this->assertSame('iphone', $token->name);
        $this->assertSame('2026-10-30 12:00:00', $issued->expiresAt?->format('Y-m-d H:i:s'));
    }

    public function test_revoked_tokens_no_longer_exist(): void
    {
        $user = UserModel::factory()
            ->create();
        $tokens = $this->app->make(AccessTokens::class);
        $issued = $tokens->issue(UserId::fromString($user->id), 'iphone');
        $tokenId = explode('|', $issued->plainTextToken)[0];

        $tokens->revoke($tokenId);

        $this->assertNull(Sanctum::$personalAccessTokenModel::findToken($issued->plainTextToken));
    }
}
