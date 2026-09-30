<?php

declare(strict_types=1);

namespace Modules\Identity\Tests\Unit\Domain\Model;

use Modules\Identity\Domain\Exception\InvalidEmail;
use Modules\Identity\Domain\Model\Email;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EmailTest extends TestCase
{
    public function test_is_normalised_to_lower_case_without_surrounding_spaces(): void
    {
        $this->assertSame('jane@example.com', Email::fromString('  Jane@Example.COM ')->value);
    }

    #[DataProvider('invalidEmails')]
    public function test_rejects_invalid_addresses(string $value): void
    {
        $this->expectException(InvalidEmail::class);

        Email::fromString($value);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidEmails(): array
    {
        return [
            'empty' => [''],
            'no at sign' => ['jane.example.com'],
            'no domain' => ['jane@'],
            'too long' => [str_repeat('a', 243).'@example.com'],
        ];
    }

    public function test_invalid_email_is_reported_against_the_email_field(): void
    {
        $this->assertSame('email', InvalidEmail::create()->field());
    }
}
