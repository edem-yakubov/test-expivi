<?php

declare(strict_types=1);

namespace Modules\Shared\Tests\Unit\Domain\Exception;

use Modules\Shared\Domain\Exception\InvalidIdentifier;
use Modules\Shared\Domain\Exception\InvariantViolation;
use Modules\Shared\Domain\Model\UserId;
use Modules\Shared\Tests\Fixtures\NotWidgetOwner;
use Modules\Shared\Tests\Fixtures\WidgetNotFound;
use PHPUnit\Framework\TestCase;

final class DomainExceptionTest extends TestCase
{
    public function test_error_code_is_the_kebab_cased_class_name(): void
    {
        $this->assertSame('widget-not-found', (new WidgetNotFound)->errorCode());
        $this->assertSame('not-widget-owner', (new NotWidgetOwner)->errorCode());
    }

    public function test_invalid_identifier_is_an_invariant_violation_naming_the_identifier(): void
    {
        $exception = InvalidIdentifier::of(UserId::class);

        $this->assertInstanceOf(InvariantViolation::class, $exception);
        $this->assertSame('invalid-identifier', $exception->errorCode());
        $this->assertSame('The given value is not a valid user id.', $exception->getMessage());
    }
}
