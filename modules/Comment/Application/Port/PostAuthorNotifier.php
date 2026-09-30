<?php

declare(strict_types=1);

namespace Modules\Comment\Application\Port;

interface PostAuthorNotifier
{
    public function newComment(NewCommentNotice $notice): void;
}
