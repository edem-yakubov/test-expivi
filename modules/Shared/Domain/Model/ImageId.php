<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Model;

/**
 * Identity of an uploaded image. Lives in the shared kernel because posts (pictures) and users (avatars) refer to
 * images owned by the Media module.
 */
final readonly class ImageId extends Identifier {}
