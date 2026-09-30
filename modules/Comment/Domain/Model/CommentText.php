<?php

declare(strict_types=1);

namespace Modules\Comment\Domain\Model;

use Modules\Comment\Domain\Exception\InvalidCommentText;
use Stringable;

/**
 * The text of a comment: 1 to 500 characters, trimmed.
 */
final readonly class CommentText implements Stringable
{
    public const MAX_LENGTH = 500;

    private function __construct(public string $value) {}

    public static function fromString(string $value): self
    {
        $trimmed = trim($value);

        if ($trimmed === '') {
            throw InvalidCommentText::blank();
        }

        if (mb_strlen($trimmed) > self::MAX_LENGTH) {
            throw InvalidCommentText::tooLong();
        }

        return new self($trimmed);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
