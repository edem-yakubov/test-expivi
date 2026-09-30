<?php

declare(strict_types=1);

namespace Modules\Identity\Application\Query;

use Modules\Identity\Application\Data\CurrentUserView;
use Modules\Identity\Domain\Exception\UserNotFound;
use Modules\Identity\Domain\Repository\UserRepository;
use Modules\Shared\Domain\Model\UserId;

final readonly class GetCurrentUserHandler
{
    public function __construct(
        private UserRepository $users,
        private UserViews $views,
    ) {}

    /**
     * @throws UserNotFound
     */
    public function handle(UserId $actor): CurrentUserView
    {
        return $this->views->current($this->users->byId($actor) ?? throw UserNotFound::create());
    }
}
