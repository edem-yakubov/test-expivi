<?php

declare(strict_types=1);

namespace Modules\Identity\Application\Command;

use Modules\Identity\Application\Data\AccessTokenView;
use Modules\Identity\Application\Data\CurrentUserView;
use Modules\Identity\Application\Port\AccessTokens;
use Modules\Identity\Application\Port\PasswordHasher;
use Modules\Identity\Domain\Exception\EmailAlreadyTaken;
use Modules\Identity\Domain\Exception\UsernameAlreadyTaken;
use Modules\Identity\Domain\Model\Bio;
use Modules\Identity\Domain\Model\DisplayName;
use Modules\Identity\Domain\Model\Email;
use Modules\Identity\Domain\Model\User;
use Modules\Identity\Domain\Model\Username;
use Modules\Identity\Domain\Repository\UserRepository;
use Modules\Shared\Application\Port\Clock;
use Modules\Shared\Application\Port\EventBus;
use Modules\Shared\Application\Port\TransactionManager;
use Modules\Shared\Domain\Model\UserId;

final readonly class RegisterUserHandler
{
    public const DEFAULT_DEVICE_NAME = 'api';

    public function __construct(
        private UserRepository $users,
        private PasswordHasher $passwords,
        private AccessTokens $tokens,
        private TransactionManager $transactions,
        private EventBus $events,
        private Clock $clock,
    ) {}

    /**
     * Creates the account and signs the new user in on the given device.
     *
     * @throws EmailAlreadyTaken|UsernameAlreadyTaken
     */
    public function handle(RegisterUser $command): AccessTokenView
    {
        $name = DisplayName::fromString($command->name);
        $username = Username::fromString($command->username);
        $email = Email::fromString($command->email);
        $bio = $command->bio === null ? null : Bio::fromString($command->bio);

        // Hashing is deliberately slow, so it happens before the transaction opens
        $password = $this->passwords->hash($command->password);

        return $this->transactions->run(function () use (
            $name,
            $username,
            $email,
            $bio,
            $password,
            $command
        ): AccessTokenView {
            if ($this->users->emailIsTaken($email)) {
                throw EmailAlreadyTaken::create();
            }

            if ($this->users->usernameIsTaken($username)) {
                throw UsernameAlreadyTaken::create();
            }

            $user = User::register(UserId::generate(), $name, $username, $email, $password, $bio, $this->clock->now());

            $this->users->save($user);
            $this->events->publish(...$user->releaseEvents());

            // A new account has no avatar yet
            return AccessTokenView::for(
                CurrentUserView::fromUser($user, null),
                $this->tokens->issue($user->id, $command->deviceName ?? self::DEFAULT_DEVICE_NAME),
            );
        });
    }
}
