<?php

declare(strict_types=1);

namespace Modules\Post\Domain\Model;

use DateTimeImmutable;
use Modules\Post\Domain\Event\PostDeleted;
use Modules\Post\Domain\Event\PostPublished;
use Modules\Post\Domain\Exception\NotPostAuthor;
use Modules\Shared\Domain\Model\AggregateRoot;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

final class Post extends AggregateRoot
{
    private function __construct(
        public readonly PostId $id,
        public readonly UserId $authorId,
        public readonly PostContent $content,
        public readonly DateTimeImmutable $publishedAt,
    ) {}

    public static function publish(PostId $id, UserId $author, PostContent $content, DateTimeImmutable $now): self
    {
        $post = new self($id, $author, $content, $now);
        $post->recordThat(new PostPublished($id, $author, $content->type(), $now));

        return $post;
    }

    /**
     * Rebuilds a post from storage. Records no events.
     */
    public static function reconstitute(
        PostId $id,
        UserId $author,
        PostContent $content,
        DateTimeImmutable $publishedAt
    ): self {
        return new self($id, $author, $content, $publishedAt);
    }

    public function type(): PostType
    {
        return $this->content->type();
    }

    public function isAuthoredBy(UserId $user): bool
    {
        return $this->authorId->equals($user);
    }

    /**
     * Only the author may delete a post. Records the deletion; the repository then removes the post together with
     * everything that belongs to it.
     *
     * @throws NotPostAuthor
     */
    public function delete(UserId $actor, DateTimeImmutable $now): void
    {
        if (! $this->isAuthoredBy($actor)) {
            throw NotPostAuthor::create();
        }

        $this->recordThat(new PostDeleted($this->id, $this->authorId, $this->type(), $now));
    }
}
