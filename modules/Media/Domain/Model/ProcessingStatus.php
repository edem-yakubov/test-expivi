<?php

declare(strict_types=1);

namespace Modules\Media\Domain\Model;

/**
 * How far thumbnail generation got. Clients show a placeholder while pending, thumbnails when ready, and the
 * original image when processing failed.
 */
enum ProcessingStatus: string
{
    case Pending = 'pending';
    case Ready = 'ready';
    case Failed = 'failed';
}
