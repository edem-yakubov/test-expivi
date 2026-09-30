<?php

declare(strict_types=1);

namespace Modules\Identity\Application\Command;

use Modules\Identity\Domain\Exception\UserNotFound;
use Modules\Identity\Domain\Repository\UserRepository;
use Modules\Media\Application\Contract\ImageLibrary;
use Modules\Media\Application\Contract\ImageOwner;
use Modules\Media\Application\Contract\ImagePurpose;
use Modules\Shared\Application\Port\TransactionManager;
use Modules\Shared\Domain\Model\UserId;

final readonly class ChangeAvatarHandler
{
    public function __construct(
        private UserRepository $users,
        private ImageLibrary $images,
        private TransactionManager $transactions,
    ) {}

    /**
     * Stores the new avatar and switches to it; the replaced one is removed after the commit.
     *
     * @throws UserNotFound
     */
    public function handle(ChangeAvatar $command, UserId $actor): void
    {
        $this->transactions->run(function () use ($command, $actor): void {
            $user = $this->users->byId($actor) ?? throw UserNotFound::create();

            $image = $this->images->store($command->image, ImageOwner::user($actor), ImagePurpose::Avatar);
            $replaced = $user->changeAvatar($image->id);

            $this->users->save($user);

            if ($replaced !== null) {
                $this->images->remove($replaced);
            }
        });
    }
}
