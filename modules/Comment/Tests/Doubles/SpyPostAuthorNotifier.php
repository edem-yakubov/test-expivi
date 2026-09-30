<?php

declare(strict_types=1);

namespace Modules\Comment\Tests\Doubles;

use Modules\Comment\Application\Port\NewCommentNotice;
use Modules\Comment\Application\Port\PostAuthorNotifier;

final class SpyPostAuthorNotifier implements PostAuthorNotifier
{
    /** @var list<NewCommentNotice> */
    public array $sent = [];

    public function newComment(NewCommentNotice $notice): void
    {
        $this->sent[] = $notice;
    }
}
