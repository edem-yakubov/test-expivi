<?php

declare(strict_types=1);

namespace Modules\Post\Application\Command;

use Modules\Media\Application\Contract\ImageLibrary;
use Modules\Media\Application\Contract\ImageOwner;
use Modules\Media\Application\Contract\ImagePurpose;
use Modules\Post\Domain\Exception\InvalidPicture;
use Modules\Post\Domain\Exception\InvalidPostText;
use Modules\Post\Domain\Exception\InvalidVideoUrl;
use Modules\Post\Domain\Model\AllowedVideoHosts;
use Modules\Post\Domain\Model\PictureContent;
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
use Throwable;

final readonly class CreatePostHandler
{
    public function __construct(
        private PostRepository $posts,
        private TransactionManager $transactions,
        private EventBus $events,
        private Clock $clock,
        private AllowedVideoHosts $allowedVideoHosts,
        private ImageLibrary $images,
    ) {}

    /**
     * A picture is uploaded before the post's transaction opens, and the post id is generated just before the
     * insert: publishing stays a millisecond transaction, so ids (UUID v7, time-ordered) follow commit order closely,
     * which the polling endpoint relies on. If publishing then fails, the uploaded image is removed again.
     *
     * @throws InvalidPostText|InvalidVideoUrl|InvalidPicture
     */
    public function handle(CreatePost $command, UserId $author): PostId
    {
        $text = $command->text === null ? null : PostText::fromString($command->text);
        $content = $this->contentOf($command, $author, $text);

        try {
            return $this->transactions->run(function () use ($author, $content): PostId {
                $post = Post::publish(PostId::generate(), $author, $content, $this->clock->now());

                $this->posts->save($post);
                $this->events->publish(...$post->releaseEvents());

                return $post->id;
            });
        } catch (Throwable $exception) {
            if ($content instanceof PictureContent) {
                $this->images->remove($content->image);
            }

            throw $exception;
        }
    }

    private function contentOf(CreatePost $command, UserId $author, ?PostText $text): PostContent
    {
        return match (PostType::from($command->type)) {
            PostType::Text => new TextContent($text ?? throw InvalidPostText::missing()),
            PostType::Video => new VideoContent(
                VideoUrl::fromString($command->videoUrl ?? throw InvalidVideoUrl::missing(), $this->allowedVideoHosts),
                $text,
            ),
            PostType::Picture => new PictureContent(
                $this->images->store(
                    $command->image ?? throw InvalidPicture::missing(),
                    ImageOwner::user($author),
                    ImagePurpose::PostPicture,
                )->id,
                $text,
            ),
        };
    }
}
