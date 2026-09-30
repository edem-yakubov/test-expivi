<?php

declare(strict_types=1);

namespace Modules\Identity\Application\Command;

use Modules\Identity\Domain\Model\Email;
use Spatie\LaravelData\Attributes\Validation\Email as EmailRule;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

final class LogIn extends Data
{
    public function __construct(
        #[EmailRule(EmailRule::FilterEmailValidation), Max(Email::MAX_LENGTH)]
        public string $email,
        public string $password,
        #[Max(100)]
        public ?string $deviceName = null,
    ) {}
}
