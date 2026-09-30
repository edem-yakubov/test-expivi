<?php

declare(strict_types=1);

namespace Modules\Identity\Application\Command;

use Modules\Identity\Domain\Model\Bio;
use Modules\Identity\Domain\Model\DisplayName;
use Modules\Identity\Domain\Model\Email;
use Modules\Identity\Domain\Model\Username;
use Spatie\LaravelData\Attributes\Validation\Email as EmailRule;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Password;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Data;

final class RegisterUser extends Data
{
    public function __construct(
        #[Max(DisplayName::MAX_LENGTH)]
        public string $name,
        #[Regex(Username::PATTERN)]
        public string $username,
        #[EmailRule(EmailRule::FilterEmailValidation), Max(Email::MAX_LENGTH)]
        public string $email,
        #[Password(min: 8)]
        public string $password,
        #[Max(Bio::MAX_LENGTH)]
        public ?string $bio = null,
        #[Max(100)]
        public ?string $deviceName = null,
    ) {}

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'username.regex' => 'The username must be 3 to 30 characters: letters, digits and underscores.',
        ];
    }
}
