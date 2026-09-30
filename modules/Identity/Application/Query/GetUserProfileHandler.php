<?php

declare(strict_types=1);

namespace Modules\Identity\Application\Query;

use Modules\Identity\Application\Data\UserProfileView;
use Modules\Identity\Domain\Exception\UserNotFound;
use Modules\Identity\Domain\Repository\UserRepository;
use Modules\Shared\Domain\Model\UserId;

final readonly class GetUserProfileHandler
{
    public function __construct(
        private UserRepository $users,
        private UserViews $views,
    ) {}

    /**
     * @throws UserNotFound
     */
    public function handle(UserId $userId): UserProfileView
    {
        return $this->views->profile($this->users->byId($userId) ?? throw UserNotFound::create());
    }
}
