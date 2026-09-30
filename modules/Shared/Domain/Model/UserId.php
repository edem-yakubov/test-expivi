<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Model;

/**
 * Identity of a user. Lives in the shared kernel because every module refers to users (authors, likers).
 */
final readonly class UserId extends Identifier {}
