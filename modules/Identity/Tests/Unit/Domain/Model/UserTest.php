<?php

declare(strict_types=1);

namespace Modules\Identity\Tests\Unit\Domain\Model;

use DateTimeImmutable;
use Modules\Identity\Domain\Event\UserRegistered;
use Modules\Identity\Domain\Exception\InvalidBio;
use Modules\Identity\Domain\Exception\InvalidDisplayName;
use Modules\Identity\Domain\Model\Bio;
use Modules\Identity\Domain\Model\DisplayName;
use Modules\Identity\Domain\Model\Email;
use Modules\Identity\Domain\Model\HashedPassword;
use Modules\Identity\Domain\Model\User;
use Modules\Identity\Domain\Model\Username;
use Modules\Shared\Domain\Model\ImageId;
use Modules\Shared\Domain\Model\UserId;
use PHPUnit\Framework\TestCase;

final class UserTest extends TestCase
{
    public function test_registering_records_a_user_registered_event(): void
    {
        $id = UserId::generate();
        $now = new DateTimeImmutable('2026-09-30 12:00:00');

        $user = User::register($id, ...$this->details(), now: $now);

        $events = $user->releaseEvents();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(UserRegistered::class, $events[0]);
        $this->assertTrue($events[0]->userId->equals($id));
        $this->assertEquals($now, $events[0]->occurredAt());
        $this->assertEquals($now, $user->registeredAt);
    }

    public function test_reconstituting_from_storage_records_nothing(): void
    {
        $user = User::reconstitute(UserId::generate(), ...$this->details(), registeredAt: new DateTimeImmutable);

        $this->assertSame([], $user->releaseEvents());
    }

    public function test_changing_the_avatar_hands_back_the_replaced_one(): void
    {
        $user = User::reconstitute(UserId::generate(), ...$this->details(), registeredAt: new DateTimeImmutable);
        $first = ImageId::generate();
        $second = ImageId::generate();

        $this->assertNull($user->changeAvatar($first));
        $this->assertSame($first, $user->changeAvatar($second));
        $this->assertSame($second, $user->removeAvatar());
        $this->assertNull($user->avatar());
        $this->assertNull($user->removeAvatar());
    }

    public function test_display_name_must_not_be_blank_or_longer_than_fifty_characters(): void
    {
        $this->assertSame('Jane', DisplayName::fromString('  Jane ')->value);
        $this->assertSame(str_repeat('é', 50), DisplayName::fromString(str_repeat('é', 50))->value);

        $this->expectException(InvalidDisplayName::class);
        DisplayName::fromString('   ');
    }

    public function test_bio_is_limited_to_one_hundred_sixty_characters(): void
    {
        $this->assertSame(str_repeat('b', 160), Bio::fromString(str_repeat('b', 160))->value);

        $this->expectException(InvalidBio::class);
        Bio::fromString(str_repeat('b', 161));
    }

    /**
     * @return array{name: DisplayName, username: Username, email: Email, password: HashedPassword, bio: Bio}
     */
    private function details(): array
    {
        return [
            'name' => DisplayName::fromString('Jane Doe'),
            'username' => Username::fromString('jane_doe'),
            'email' => Email::fromString('jane@example.com'),
            'password' => new HashedPassword('hash'),
            'bio' => Bio::fromString('Hello'),
        ];
    }
}
