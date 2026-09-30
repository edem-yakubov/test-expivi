<?php

declare(strict_types=1);

namespace Modules\Comment\Infrastructure\Notification;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Comment\Application\Port\NewCommentNotice;

final class NewCommentNotification extends Notification
{
    public function __construct(public readonly NewCommentNotice $notice) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("{$this->notice->commenterName} commented on your post")
            ->greeting("Hi {$this->notice->recipientName},")
            ->line("{$this->notice->commenterName} (@{$this->notice->commenterUsername}) commented on your post:")
            ->line('“'.$this->notice->commentText.'”');
    }
}
