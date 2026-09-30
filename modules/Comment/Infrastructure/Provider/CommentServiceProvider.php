<?php

declare(strict_types=1);

namespace Modules\Comment\Infrastructure\Provider;

use Illuminate\Support\Facades\Event;
use Modules\Comment\Application\Port\PostAuthorNotifier;
use Modules\Comment\Application\Query\CommentReadModel;
use Modules\Comment\Domain\Event\CommentPlaced;
use Modules\Comment\Domain\Repository\CommentRepository;
use Modules\Comment\Infrastructure\Listener\SendNewCommentNotification;
use Modules\Comment\Infrastructure\Notification\MailPostAuthorNotifier;
use Modules\Comment\Infrastructure\Persistence\DatabaseCommentReadModel;
use Modules\Comment\Infrastructure\Persistence\DatabaseCommentRepository;
use Modules\Shared\Infrastructure\Provider\ModuleServiceProvider;

final class CommentServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        CommentRepository::class => DatabaseCommentRepository::class,
        CommentReadModel::class => DatabaseCommentReadModel::class,
        PostAuthorNotifier::class => MailPostAuthorNotifier::class,
    ];

    public function boot(): void
    {
        parent::boot();

        Event::listen(CommentPlaced::class, SendNewCommentNotification::class);
    }
}
