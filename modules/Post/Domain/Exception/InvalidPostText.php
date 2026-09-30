<?php

declare(strict_types=1);

namespace Modules\Post\Domain\Exception;

use Modules\Post\Domain\Model\PostText;
use Modules\Shared\Domain\Exception\InvariantViolation;

final class InvalidPostText extends InvariantViolation
{
    public static function missing(): self
    {
        return self::forField('text', 'A text post needs text.');
    }

    public static function blank(): self
    {
        return self::forField('text', 'The text may not be blank.');
    }

    public static function tooLong(): self
    {
        return self::forField('text', sprintf('The text may not be longer than %d characters.', PostText::MAX_LENGTH));
    }
}
