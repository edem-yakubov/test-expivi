<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Http;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Identity\Application\Command\ChangeAvatar;
use Modules\Identity\Application\Command\ChangeAvatarHandler;
use Modules\Identity\Application\Command\RemoveAvatarHandler;
use Modules\Identity\Application\Data\CurrentUserView;
use Modules\Identity\Application\Data\UserProfileView;
use Modules\Identity\Application\Query\GetCurrentUserHandler;
use Modules\Identity\Application\Query\GetUserProfileHandler;
use Modules\Shared\Domain\Model\UserId;
use Modules\Shared\Infrastructure\Http\CurrentActor;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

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
     * POST /me/avatar (multipart): 200 with the updated account. The avatar's thumbnails follow in the background.
     */
    public function changeAvatar(
        ChangeAvatar $command,
        ChangeAvatarHandler $change,
        GetCurrentUserHandler $get,
        CurrentActor $actor,
        Request $request
    ): HttpResponse {
        $change->handle($command, $actor->id());

        return $get->handle($actor->id())
            ->toResponse($request)
            ->setStatusCode(HttpResponse::HTTP_OK);
    }

    /**
     * DELETE /me/avatar: 204, also when there was no avatar.
     */
    public function removeAvatar(RemoveAvatarHandler $handler, CurrentActor $actor): Response
    {
        $handler->handle($actor->id());

        return response()
            ->noContent();
    }

    /**
     * GET /users/{user}: public profile header.
     */
    public function show(string $user, GetUserProfileHandler $handler): UserProfileView
    {
        return $handler->handle(UserId::fromString($user));
    }
}
