<?php

declare(strict_types=1);

namespace Modules\Comment\Application\Port;

final readonly class NewCommentNotice
{
    public function __construct(
        public string $recipientEmail,
        public string $recipientName,
        public string $commenterName,
        public string $commenterUsername,
        public string $commentText,
        public string $postId,
    ) {}
}
