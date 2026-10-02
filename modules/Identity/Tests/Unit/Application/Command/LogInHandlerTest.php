<?php

declare(strict_types=1);

namespace Modules\Identity\Tests\Unit\Application\Command;

use DateTimeImmutable;
use Modules\Identity\Application\Command\LogIn;
use Modules\Identity\Application\Command\LogInHandler;
use Modules\Identity\Application\Query\UserViews;
use Modules\Identity\Domain\Exception\InvalidCredentials;
use Modules\Identity\Domain\Model\DisplayName;
use Modules\Identity\Domain\Model\Email;
use Modules\Identity\Domain\Model\User;
use Modules\Identity\Domain\Model\Username;
use Modules\Identity\Tests\Doubles\FakeAccessTokens;
use Modules\Identity\Tests\Doubles\FakePasswordHasher;
use Modules\Identity\Tests\Doubles\InMemoryUserRepository;
use Modules\Identity\Tests\Doubles\ZeroUserStatistics;
use Modules\Media\Tests\Doubles\FakeImageLibrary;
use Modules\Shared\Domain\Model\UserId;
use PHPUnit\Framework\TestCase;

final class LogInHandlerTest extends TestCase
{
    private FakePasswordHasher $passwords;

    private LogInHandler $handler;

    private User $jane;

    protected function setUp(): void
    {
        $users = new InMemoryUserRepository;
        $this->passwords = new FakePasswordHasher;
        $views = new UserViews(new FakeImageLibrary, new ZeroUserStatistics);
        $this->handler = new LogInHandler($users, $this->passwords, new FakeAccessTokens, $views);

        $this->jane = User::reconstitute(
            UserId::generate(),
            DisplayName::fromString('Jane Doe'),
            Username::fromString('jane_doe'),
            Email::fromString('jane@example.com'),
            $this->passwords->hash('secret-pass-1'),
            null,
            new DateTimeImmutable,
        );
        $users->save($this->jane);
        $this->passwords->hashCalls = 0;
    }

    public function test_issues_a_token_for_matching_credentials_regardless_of_email_case(): void
    {
        $view = $this->handler->handle(new LogIn('JANE@example.com', 'secret-pass-1', 'laptop'));

        $this->assertSame($this->jane->id->value, $view->user->id);
        $this->assertSame("token-for-{$this->jane->id->value}-on-laptop", $view->token);
    }

    public function test_rejects_a_wrong_password(): void
    {
        $this->expectException(InvalidCredentials::class);

        $this->handler->handle(new LogIn('jane@example.com', 'wrong-password'));
    }

    public function test_rejects_an_unknown_email_the_same_way_and_still_spends_hashing_time(): void
    {
        try {
            $this->handler->handle(new LogIn('nobody@example.com', 'secret-pass-1'));
            $this->fail('Expected InvalidCredentials.');
        } catch (InvalidCredentials $exception) {
            $this->assertSame('These credentials do not match our records.', $exception->getMessage());
        }

        $this->assertSame(1, $this->passwords->hashCalls);
    }
}
