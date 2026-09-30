<?php

declare(strict_types=1);

namespace Modules\Media\Infrastructure\Console;

use Illuminate\Console\Command;
use Modules\Media\Application\Command\RetryFailedImagesHandler;

final class RetryFailedImagesCommand extends Command
{
    protected $signature = 'images:retry-failed';

    protected $description = 'Queue thumbnail generation again for every image whose processing failed';

    public function handle(RetryFailedImagesHandler $handler): int
    {
        $count = $handler->handle();

        $this->components->info(sprintf('Queued %d image(s) for processing again.', $count));

        return self::SUCCESS;
    }
}
