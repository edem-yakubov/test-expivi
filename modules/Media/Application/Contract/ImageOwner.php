<?php

declare(strict_types=1);

namespace Modules\Media\Application\Contract;

use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

/**
 * Who an image belongs to, so all images of a deleted owner can be found and removed.
 */
final readonly class ImageOwner
{
    private function __construct(
        public string $type,
        public string $id,
    ) {}

    public static function post(PostId $postId): self
    {
        return new self('post', $postId->value);
    }

    public static function user(UserId $userId): self
    {
        return new self('user', $userId->value);
    }
}
