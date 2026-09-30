<?php

declare(strict_types=1);

namespace Modules\Identity\Application\Command;

use Modules\Identity\Application\Data\AccessTokenView;
use Modules\Identity\Application\Port\AccessTokens;
use Modules\Identity\Application\Port\PasswordHasher;
use Modules\Identity\Application\Query\UserViews;
use Modules\Identity\Domain\Exception\InvalidCredentials;
use Modules\Identity\Domain\Model\Email;
use Modules\Identity\Domain\Repository\UserRepository;

final readonly class LogInHandler
{
    public function __construct(
        private UserRepository $users,
        private PasswordHasher $passwords,
        private AccessTokens $tokens,
        private UserViews $views,
    ) {}

    /**
     * Issues a token for the given device when the credentials match.
     *
     * @throws InvalidCredentials for an unknown email and a wrong password alike, so the answer doesn't reveal
     *                            which accounts exist
     */
    public function handle(LogIn $command): AccessTokenView
    {
        $user = $this->users->byEmail(Email::fromString($command->email));

        if ($user === null) {
            // Spend the same hashing time as a real check, so response times don't reveal unknown emails either
            $this->passwords->hash($command->password);

            throw InvalidCredentials::create();
        }

        if (! $this->passwords->verify($command->password, $user->password)) {
            throw InvalidCredentials::create();
        }

        return AccessTokenView::for(
            $this->views->current($user),
            $this->tokens->issue($user->id, $command->deviceName ?? RegisterUserHandler::DEFAULT_DEVICE_NAME),
        );
    }
}
