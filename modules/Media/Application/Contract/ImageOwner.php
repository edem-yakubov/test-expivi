<?php

declare(strict_types=1);

namespace Modules\Media\Application\Contract;

use Modules\Shared\Domain\Model\UserId;

/**
 * Who an image belongs to: the user who uploaded it (a post picture or an avatar), so all images of an owner can be
 * found, e.g. when an account is deleted.
 */
final readonly class ImageOwner
{
    private function __construct(
        public string $type,
        public string $id,
    ) {}

    public static function user(UserId $userId): self
    {
        return new self('user', $userId->value);
    }
}
