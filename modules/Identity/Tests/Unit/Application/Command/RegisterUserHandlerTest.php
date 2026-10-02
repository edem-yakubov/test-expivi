<?php

declare(strict_types=1);

namespace Modules\Identity\Tests\Unit\Application\Command;

use Modules\Identity\Application\Command\RegisterUser;
use Modules\Identity\Application\Command\RegisterUserHandler;
use Modules\Identity\Domain\Event\UserRegistered;
use Modules\Identity\Domain\Exception\EmailAlreadyTaken;
use Modules\Identity\Domain\Exception\UsernameAlreadyTaken;
use Modules\Identity\Tests\Doubles\FakeAccessTokens;
use Modules\Identity\Tests\Doubles\FakePasswordHasher;
use Modules\Identity\Tests\Doubles\InMemoryUserRepository;
use Modules\Shared\Tests\Doubles\FrozenClock;
use Modules\Shared\Tests\Doubles\ImmediateTransactionManager;
use Modules\Shared\Tests\Doubles\SpyEventBus;
use PHPUnit\Framework\TestCase;

final class RegisterUserHandlerTest extends TestCase
{
    private InMemoryUserRepository $users;

    private SpyEventBus $events;

    private RegisterUserHandler $handler;

    protected function setUp(): void
    {
        $this->users = new InMemoryUserRepository;
        $this->events = new SpyEventBus;
        $this->handler = new RegisterUserHandler(
            $this->users,
            new FakePasswordHasher,
            new FakeAccessTokens,
            new ImmediateTransactionManager,
            $this->events,
            new FrozenClock,
        );
    }

    public function test_registers_the_user_with_a_hashed_password_and_signs_them_in(): void
    {
        $view = $this->handler->handle($this->command(email: 'Jane@Example.com', deviceName: 'iphone'));

        $saved = $this->users->all();
        $this->assertCount(1, $saved);
        $this->assertSame('jane@example.com', $saved[0]->email->value);
        $this->assertSame('hashed:secret-pass-1', $saved[0]->password->hash);
        $this->assertSame('2026-09-30 12:00:00', $saved[0]->registeredAt->format('Y-m-d H:i:s'));

        $this->assertSame($saved[0]->id->value, $view->user->id);
        $this->assertSame("token-for-{$saved[0]->id->value}-on-iphone", $view->token);
        $this->assertSame('Bearer', $view->tokenType);
    }

    public function test_publishes_that_the_user_registered(): void
    {
        $this->handler->handle($this->command());

        $this->assertCount(1, $this->events->published);
        $this->assertInstanceOf(UserRegistered::class, $this->events->published[0]);
    }

    public function test_uses_a_default_device_name_when_none_is_given(): void
    {
        $view = $this->handler->handle($this->command(deviceName: null));

        $this->assertStringEndsWith('-on-api', $view->token);
    }

    public function test_rejects_an_email_that_is_already_registered_in_any_case(): void
    {
        $this->handler->handle($this->command(username: 'first', email: 'jane@example.com'));

        $this->expectException(EmailAlreadyTaken::class);

        $this->handler->handle($this->command(username: 'second', email: 'JANE@example.com'));
    }

    public function test_rejects_a_username_that_is_taken_in_any_case(): void
    {
        $this->handler->handle($this->command(username: 'jane_doe', email: 'first@example.com'));

        $this->expectException(UsernameAlreadyTaken::class);

        $this->handler->handle($this->command(username: 'JANE_DOE', email: 'second@example.com'));
    }

    private function command(
        string $username = 'jane_doe',
        string $email = 'jane@example.com',
        ?string $deviceName = 'iphone'
    ): RegisterUser {
        return new RegisterUser('Jane Doe', $username, $email, 'secret-pass-1', null, $deviceName);
    }
}
