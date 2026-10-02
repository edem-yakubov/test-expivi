<?php

declare(strict_types=1);

namespace Modules\Comment\Domain\Exception;

use Modules\Comment\Domain\Model\CommentText;
use Modules\Shared\Domain\Exception\InvariantViolation;

final class InvalidCommentText extends InvariantViolation
{
    public static function blank(): self
    {
        return self::forField('text', 'The comment may not be blank.');
    }

    public static function tooLong(): self
    {
        return self::forField(
            'text',
            sprintf('The comment may not be longer than %d characters.', CommentText::MAX_LENGTH)
        );
    }
}
