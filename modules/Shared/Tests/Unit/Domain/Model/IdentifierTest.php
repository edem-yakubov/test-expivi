<?php

declare(strict_types=1);

namespace Modules\Shared\Tests\Unit\Domain\Model;

use Modules\Shared\Domain\Exception\InvalidIdentifier;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IdentifierTest extends TestCase
{
    public function test_generated_identifiers_are_uuid_v7(): void
    {
        $id = PostId::generate();

        $this->assertMatchesRegularExpression(
            '/\A[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/',
            $id->value
        );
    }

    public function test_identifiers_generated_later_sort_after_earlier_ones(): void
    {
        $earlier = PostId::generate();
        usleep(2_000);
        $later = PostId::generate();

        $this->assertLessThan(0, strcmp($earlier->value, $later->value));
    }

    public function test_from_string_accepts_any_canonical_uuid_and_lowercases_it(): void
    {
        $id = UserId::fromString('0199A3B2-7C4D-7E8F-9A0B-1C2D3E4F5A6B');

        $this->assertSame('0199a3b2-7c4d-7e8f-9a0b-1c2d3e4f5a6b', $id->value);
        $this->assertSame('0199a3b2-7c4d-7e8f-9a0b-1c2d3e4f5a6b', (string) $id);
    }

    #[DataProvider('invalidValues')]
    public function test_from_string_rejects_values_that_are_not_canonical_uuids(string $value): void
    {
        $this->expectException(InvalidIdentifier::class);
        $this->expectExceptionMessage('The given value is not a valid post id.');

        PostId::fromString($value);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidValues(): array
    {
        return [
            'empty' => [''],
            'not a uuid' => ['42'],
            'urn prefix' => ['urn:uuid:0199a3b2-7c4d-7e8f-9a0b-1c2d3e4f5a6b'],
            'braces' => ['{0199a3b2-7c4d-7e8f-9a0b-1c2d3e4f5a6b}'],
            'trailing newline' => ["0199a3b2-7c4d-7e8f-9a0b-1c2d3e4f5a6b\n"],
            'no hyphens' => ['0199a3b27c4d7e8f9a0b1c2d3e4f5a6b'],
        ];
    }

    public function test_identifiers_are_equal_only_with_the_same_type_and_value(): void
    {
        $value = '0199a3b2-7c4d-7e8f-9a0b-1c2d3e4f5a6b';

        $this->assertTrue(PostId::fromString($value)->equals(PostId::fromString(strtoupper($value))));
        $this->assertFalse(PostId::fromString($value)->equals(PostId::generate()));
        $this->assertFalse(PostId::fromString($value)->equals(UserId::fromString($value)));
    }
}
