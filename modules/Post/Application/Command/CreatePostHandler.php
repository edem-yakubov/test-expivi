<?php

declare(strict_types=1);

namespace Modules\Post\Application\Command;

use LogicException;
use Modules\Post\Domain\Exception\InvalidPostText;
use Modules\Post\Domain\Exception\InvalidVideoUrl;
use Modules\Post\Domain\Model\AllowedVideoHosts;
use Modules\Post\Domain\Model\Post;
use Modules\Post\Domain\Model\PostContent;
use Modules\Post\Domain\Model\PostText;
use Modules\Post\Domain\Model\PostType;
use Modules\Post\Domain\Model\TextContent;
use Modules\Post\Domain\Model\VideoContent;
use Modules\Post\Domain\Model\VideoUrl;
use Modules\Post\Domain\Repository\PostRepository;
use Modules\Shared\Application\Port\Clock;
use Modules\Shared\Application\Port\EventBus;
use Modules\Shared\Application\Port\TransactionManager;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

final readonly class CreatePostHandler
{
    public function __construct(
        private PostRepository $posts,
        private TransactionManager $transactions,
        private EventBus $events,
        private Clock $clock,
        private AllowedVideoHosts $allowedVideoHosts,
    ) {}

    /**
     * @throws InvalidPostText|InvalidVideoUrl
     */
    public function handle(CreatePost $command, UserId $author): PostId
    {
        $content = $this->contentOf($command);

        return $this->transactions->run(function () use ($content, $author): PostId {
            $post = Post::publish(PostId::generate(), $author, $content, $this->clock->now());

            $this->posts->save($post);
            $this->events->publish(...$post->releaseEvents());

            return $post->id;
        });
    }

    private function contentOf(CreatePost $command): PostContent
    {
        $text = $command->text === null ? null : PostText::fromString($command->text);

        return match (PostType::from($command->type)) {
            PostType::Text => new TextContent($text ?? throw InvalidPostText::missing()),
            PostType::Video => new VideoContent(
                VideoUrl::fromString($command->videoUrl ?? throw InvalidVideoUrl::missing(), $this->allowedVideoHosts),
                $text,
            ),
            PostType::Picture => throw new LogicException('Picture posts are created from an image upload.'),
        };
    }
}
