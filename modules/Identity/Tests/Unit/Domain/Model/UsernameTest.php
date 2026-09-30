<?php

declare(strict_types=1);

namespace Modules\Identity\Tests\Unit\Domain\Model;

use Modules\Identity\Domain\Exception\InvalidUsername;
use Modules\Identity\Domain\Model\Username;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UsernameTest extends TestCase
{
    public function test_keeps_the_case_it_was_typed_in(): void
    {
        $this->assertSame('Jane_Doe42', Username::fromString('Jane_Doe42')->value);
    }

    public function test_equality_ignores_case(): void
    {
        $this->assertTrue(Username::fromString('Jane_Doe')->equals(Username::fromString('jane_doe')));
        $this->assertFalse(Username::fromString('jane_doe')->equals(Username::fromString('jane_do')));
    }

    #[DataProvider('invalidUsernames')]
    public function test_rejects_invalid_usernames(string $value): void
    {
        $this->expectException(InvalidUsername::class);

        Username::fromString($value);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidUsernames(): array
    {
        return [
            'too short' => ['jo'],
            'too long' => [str_repeat('a', 31)],
            'space' => ['jane doe'],
            'at sign' => ['@jane'],
            'dash' => ['jane-doe'],
            'non-ascii letter' => ['jané'],
        ];
    }
}
