<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Http;

use Modules\Identity\Application\Data\CurrentUserView;
use Modules\Identity\Application\Data\UserProfileView;
use Modules\Identity\Application\Query\GetCurrentUserHandler;
use Modules\Identity\Application\Query\GetUserProfileHandler;
use Modules\Shared\Domain\Model\UserId;
use Modules\Shared\Infrastructure\Http\CurrentActor;

final readonly class UserController
{
    /**
     * GET /me: the signed-in user's own account.
     */
    public function me(CurrentActor $actor, GetCurrentUserHandler $handler): CurrentUserView
    {
        return $handler->handle($actor->id());
    }

    /**
     * GET /users/{user}: public profile header.
     */
    public function show(string $user, GetUserProfileHandler $handler): UserProfileView
    {
        return $handler->handle(UserId::fromString($user));
    }
}
