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
use Modules\Comment\Infrastructure\Persistence\DatabaseCommentCounts;
use Modules\Comment\Infrastructure\Persistence\DatabaseCommentReadModel;
use Modules\Comment\Infrastructure\Persistence\EloquentCommentRepository;
use Modules\Post\Application\Contract\CommentCounts;
use Modules\Shared\Infrastructure\Provider\ModuleServiceProvider;

final class CommentServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        CommentRepository::class => EloquentCommentRepository::class,
        CommentReadModel::class => DatabaseCommentReadModel::class,
        PostAuthorNotifier::class => MailPostAuthorNotifier::class,
        CommentCounts::class => DatabaseCommentCounts::class,
    ];

    public function boot(): void
    {
        parent::boot();

        Event::listen(CommentPlaced::class, SendNewCommentNotification::class);
    }
}
