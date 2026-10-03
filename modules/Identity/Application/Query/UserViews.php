<?php

declare(strict_types=1);

namespace Modules\Identity\Application\Query;

use Modules\Identity\Application\Port\UserStatistics;
use Modules\Identity\Application\View\CurrentUserView;
use Modules\Identity\Application\View\UserProfileView;
use Modules\Identity\Domain\Model\User;
use Modules\Media\Application\Contract\ImageLibrary;
use Modules\Media\Application\Contract\ImageView;

/**
 * Builds user views, resolving the avatar through the Media contract.
 */
final readonly class UserViews
{
    public function __construct(
        private ImageLibrary $images,
        private UserStatistics $statistics,
    ) {}

    public function current(User $user): CurrentUserView
    {
        return CurrentUserView::fromUser($user, $this->avatarOf($user));
    }

    public function profile(User $user): UserProfileView
    {
        return UserProfileView::fromUser($user, $this->avatarOf($user), $this->statistics->countsFor($user->id));
    }

    private function avatarOf(User $user): ?ImageView
    {
        $avatar = $user->avatar();

        return $avatar === null ? null : ($this->images->views([$avatar])[$avatar->value] ?? null);
    }
}
