<?php

declare(strict_types=1);

namespace Modules\Comment\Infrastructure\Notification;

use Illuminate\Support\Facades\Notification;
use Modules\Comment\Application\Port\NewCommentNotice;
use Modules\Comment\Application\Port\PostAuthorNotifier;

/**
 * Sends the email right away: this already runs inside a queued job, outside any request.
 */
final readonly class MailPostAuthorNotifier implements PostAuthorNotifier
{
    public function newComment(NewCommentNotice $notice): void
    {
        Notification::route('mail', [$notice->recipientEmail => $notice->recipientName])
            ->notifyNow(new NewCommentNotification($notice));
    }
}
