<?php

declare(strict_types=1);

namespace Modules\Identity\Tests\Integration\Persistence;

use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Identity\Domain\Exception\EmailAlreadyTaken;
use Modules\Identity\Domain\Exception\UsernameAlreadyTaken;
use Modules\Identity\Domain\Model\Bio;
use Modules\Identity\Domain\Model\DisplayName;
use Modules\Identity\Domain\Model\Email;
use Modules\Identity\Domain\Model\HashedPassword;
use Modules\Identity\Domain\Model\User;
use Modules\Identity\Domain\Model\Username;
use Modules\Identity\Domain\Repository\UserRepository;
use Modules\Shared\Application\Port\TransactionManager;
use Modules\Shared\Domain\Model\UserId;
use Tests\TestCase;

final class EloquentUserRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private UserRepository $users;

    protected function setUp(): void
    {
        parent::setUp();

        $this->users = $this->app->make(UserRepository::class);
    }

    public function test_saved_users_come_back_identical(): void
    {
        $user = $this->user('Jane_Doe', 'jane@example.com', bio: 'Hello there');

        $this->users->save($user);
        $loaded = $this->users->byId($user->id);

        $this->assertNotNull($loaded);
        $this->assertTrue($loaded->id->equals($user->id));
        $this->assertSame('Jane Doe', $loaded->name->value);
        $this->assertSame('Jane_Doe', $loaded->username->value);
        $this->assertSame('jane@example.com', $loaded->email->value);
        $this->assertSame('hash', $loaded->password->hash);
        $this->assertSame('Hello there', $loaded->bio?->value);
        $this->assertSame('2026-09-30 12:00:00', $loaded->registeredAt->format('Y-m-d H:i:s'));
    }

    public function test_finds_users_by_email_and_answers_uniqueness_questions(): void
    {
        $this->users->save($this->user('Jane_Doe', 'jane@example.com'));

        $this->assertNotNull($this->users->byEmail(Email::fromString('jane@example.com')));
        $this->assertNull($this->users->byEmail(Email::fromString('john@example.com')));
        $this->assertTrue($this->users->emailIsTaken(Email::fromString('JANE@example.com')));
        $this->assertTrue($this->users->usernameIsTaken(Username::fromString('jane_doe')));
        $this->assertFalse($this->users->usernameIsTaken(Username::fromString('john_doe')));
    }

    public function test_a_duplicate_email_that_slipped_past_the_checks_becomes_a_domain_error(): void
    {
        $this->users->save($this->user('first', 'jane@example.com'));

        $this->expectException(EmailAlreadyTaken::class);

        // Run in a transaction like the handler does: PostgreSQL aborts it on the constraint violation
        $this->app->make(TransactionManager::class)
            ->run(
                fn () => $this->users->save($this->user('second', 'jane@example.com')),
            );
    }

    public function test_a_username_differing_only_in_case_is_rejected_by_the_database(): void
    {
        $this->users->save($this->user('Jane_Doe', 'first@example.com'));

        $this->expectException(UsernameAlreadyTaken::class);

        $this->app->make(TransactionManager::class)
            ->run(
                fn () => $this->users->save($this->user('jane_doe', 'second@example.com')),
            );
    }

    private function user(string $username, string $email, ?string $bio = null): User
    {
        return User::register(
            UserId::generate(),
            DisplayName::fromString('Jane Doe'),
            Username::fromString($username),
            Email::fromString($email),
            new HashedPassword('hash'),
            $bio === null ? null : Bio::fromString($bio),
            new DateTimeImmutable('2026-09-30 12:00:00'),
        );
    }
}
