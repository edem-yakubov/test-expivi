<?php

declare(strict_types=1);

namespace Modules\Identity\Application\Command;

use Modules\Identity\Domain\Exception\UserNotFound;
use Modules\Identity\Domain\Repository\UserRepository;
use Modules\Media\Application\Contract\ImageLibrary;
use Modules\Shared\Application\Port\TransactionManager;
use Modules\Shared\Domain\Model\UserId;

final readonly class RemoveAvatarHandler
{
    public function __construct(
        private UserRepository $users,
        private ImageLibrary $images,
        private TransactionManager $transactions,
    ) {}

    /**
     * Removes the avatar, if there is one; its image goes after the commit.
     *
     * @throws UserNotFound
     */
    public function handle(UserId $actor): void
    {
        $this->transactions->run(function () use ($actor): void {
            $user = $this->users->byId($actor) ?? throw UserNotFound::create();

            $removed = $user->removeAvatar();

            if ($removed !== null) {
                $this->users->save($user);
                $this->images->remove($removed);
            }
        });
    }
}
