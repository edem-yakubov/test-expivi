<?php

declare(strict_types=1);

namespace Modules\Media\Application\Contract;

/**
 * An image file a client uploaded, already validated by the command that carries it. Keeps the framework's upload
 * class out of the application layer: the HTTP adapter turns the request's file into this.
 */
final readonly class ImageUpload
{
    /**
     * @param  string  $path  where the uploaded file is on the local disk
     * @param  string  $extension  guessed from the file's content, never from the uploader's file name
     */
    public function __construct(
        public string $path,
        public string $extension,
    ) {}
}
