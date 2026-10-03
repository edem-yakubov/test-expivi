<?php

declare(strict_types=1);

namespace Modules\Identity\Tests\Unit\Application\Command;

use DateTimeImmutable;
use Modules\Identity\Application\Command\ChangeAvatar;
use Modules\Identity\Application\Command\ChangeAvatarHandler;
use Modules\Identity\Application\Command\RemoveAvatarHandler;
use Modules\Identity\Domain\Model\DisplayName;
use Modules\Identity\Domain\Model\Email;
use Modules\Identity\Domain\Model\HashedPassword;
use Modules\Identity\Domain\Model\User;
use Modules\Identity\Domain\Model\Username;
use Modules\Identity\Tests\Doubles\InMemoryUserRepository;
use Modules\Media\Application\Contract\ImageOwner;
use Modules\Media\Application\Contract\ImagePurpose;
use Modules\Media\Application\Contract\ImageUpload;
use Modules\Media\Tests\Doubles\FakeImageLibrary;
use Modules\Shared\Domain\Model\ImageId;
use Modules\Shared\Domain\Model\UserId;
use Modules\Shared\Tests\Doubles\ImmediateTransactionManager;
use PHPUnit\Framework\TestCase;

final class AvatarHandlersTest extends TestCase
{
    private InMemoryUserRepository $users;

    private FakeImageLibrary $images;

    private User $jane;

    protected function setUp(): void
    {
        $this->users = new InMemoryUserRepository;
        $this->images = new FakeImageLibrary;
        $this->jane = User::reconstitute(
            UserId::generate(),
            DisplayName::fromString('Jane'),
            Username::fromString('jane'),
            Email::fromString('jane@example.com'),
            new HashedPassword('hash'),
            null,
            new DateTimeImmutable,
        );
        $this->users->save($this->jane);
    }

    public function test_a_first_avatar_is_stored_as_an_avatar_owned_by_the_user(): void
    {
        $this->changeAvatar();

        $this->assertCount(1, $this->images->stored);
        $this->assertEquals(ImageOwner::user($this->jane->id), $this->images->stored[0]['owner']);
        $this->assertSame(ImagePurpose::Avatar, $this->images->stored[0]['purpose']);
        $this->assertNotNull($this->users->byId($this->jane->id)?->avatar());
        $this->assertSame([], $this->images->removedImages);
    }

    public function test_a_replaced_avatar_is_removed(): void
    {
        $this->changeAvatar();
        $first = $this->users->byId($this->jane->id)
            ?->avatar();

        $this->changeAvatar();

        $this->assertNotNull($first);
        $this->assertEquals([$first], $this->images->removedImages);
        $this->assertFalse($first->equals($this->users->byId($this->jane->id)?->avatar() ?? ImageId::generate()));
    }

    public function test_removing_the_avatar_removes_its_image_and_is_a_no_op_without_one(): void
    {
        $handler = new RemoveAvatarHandler($this->users, $this->images, new ImmediateTransactionManager);

        $handler->handle($this->jane->id);
        $this->assertSame([], $this->images->removedImages);

        $this->changeAvatar();
        $avatar = $this->users->byId($this->jane->id)
            ?->avatar();
        $handler->handle($this->jane->id);

        $this->assertNull($this->users->byId($this->jane->id)?->avatar());
        $this->assertEquals([$avatar], $this->images->removedImages);
    }

    private function changeAvatar(): void
    {
        (new ChangeAvatarHandler($this->users, $this->images, new ImmediateTransactionManager))
            ->handle(new ChangeAvatar(new ImageUpload('/tmp/me.jpg', 'jpg')), $this->jane->id);
    }
}
