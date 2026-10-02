<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Http;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Identity\Application\Command\LogIn;
use Modules\Identity\Application\Command\LogInHandler;
use Modules\Identity\Application\Command\LogOutHandler;
use Modules\Identity\Application\Command\RegisterUser;
use Modules\Identity\Application\Command\RegisterUserHandler;
use Modules\Identity\Application\Data\AccessTokenView;
use Modules\Identity\Infrastructure\Auth\PersonalAccessToken;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

final readonly class AuthController
{
    /**
     * POST /auth/register: 201 with the new account and a token.
     */
    public function register(RegisterUser $command, RegisterUserHandler $handler): AccessTokenView
    {
        return $handler->handle($command);
    }

    /**
     * POST /auth/login: 200 with the account and a new token (nothing is created, so not 201).
     */
    public function login(LogIn $command, LogInHandler $handler, Request $request): HttpResponse
    {
        return $handler->handle($command)
            ->toResponse($request)
            ->setStatusCode(HttpResponse::HTTP_OK);
    }

    /**
     * POST /auth/logout: 204, revokes the token used for this request.
     */
    public function logout(Request $request, LogOutHandler $handler): Response
    {
        $user = $request->user();
        $token = $user instanceof UserModel ? $user->currentAccessToken() : null;

        if (! $token instanceof PersonalAccessToken) {
            throw new AuthenticationException;
        }

        $handler->handle((string) $token->getKey());

        return response()
            ->noContent();
    }
}
