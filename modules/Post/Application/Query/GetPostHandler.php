<?php

declare(strict_types=1);

namespace Modules\Post\Application\Query;

use Modules\Post\Application\Port\PostReadModel;
use Modules\Post\Application\View\PostView;
use Modules\Shared\Domain\Exception\PostNotFound;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

final readonly class GetPostHandler
{
    public function __construct(private PostReadModel $posts) {}

    /**
     * @throws PostNotFound
     */
    public function handle(PostId $postId, UserId $viewer): PostView
    {
        return $this->posts->find($postId, $viewer) ?? throw PostNotFound::create();
    }
}
