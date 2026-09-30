<?php

declare(strict_types=1);

namespace Modules\Post\Tests\Unit\Domain\Model;

use Modules\Post\Domain\Exception\InvalidPostText;
use Modules\Post\Domain\Model\PostText;
use PHPUnit\Framework\TestCase;

final class PostTextTest extends TestCase
{
    public function test_is_trimmed(): void
    {
        $this->assertSame('Hello, world!', PostText::fromString("  Hello, world!\n")->value);
    }

    public function test_counts_characters_not_bytes(): void
    {
        $this->assertSame(280, mb_strlen(PostText::fromString(str_repeat('ü', 280))->value));
    }

    public function test_rejects_text_longer_than_280_characters(): void
    {
        $this->expectException(InvalidPostText::class);
        $this->expectExceptionMessage('The text may not be longer than 280 characters.');

        PostText::fromString(str_repeat('a', 281));
    }

    public function test_rejects_blank_text(): void
    {
        $this->expectException(InvalidPostText::class);

        PostText::fromString("  \n ");
    }
}
