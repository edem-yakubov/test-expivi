<?php

declare(strict_types=1);

namespace Modules\Shared\Tests\Fixtures;

use Modules\Shared\Domain\Exception\AuthenticationFailed;

final class WidgetKeyRejected extends AuthenticationFailed {}
