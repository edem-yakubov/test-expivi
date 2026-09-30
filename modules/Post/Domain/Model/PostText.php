<?php

declare(strict_types=1);

namespace Modules\Post\Domain\Model;

use Modules\Post\Domain\Exception\InvalidPostText;
use Stringable;

/**
 * The text of a post: the whole post for text posts, a caption for picture and video posts. At most 280 characters.
 */
final readonly class PostText implements Stringable
{
    public const MAX_LENGTH = 280;

    private function __construct(public string $value) {}

    public static function fromString(string $value): self
    {
        $trimmed = trim($value);

        if ($trimmed === '') {
            throw InvalidPostText::blank();
        }

        if (mb_strlen($trimmed) > self::MAX_LENGTH) {
            throw InvalidPostText::tooLong();
        }

        return new self($trimmed);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
