<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Model;

/**
 * Identity of a post. Lives in the shared kernel because likes, comments and media refer to posts.
 */
final readonly class PostId extends Identifier {}
