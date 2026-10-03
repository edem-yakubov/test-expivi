<?php

declare(strict_types=1);

namespace Modules\Media\Infrastructure\Http;

use Illuminate\Http\UploadedFile;
use Modules\Media\Application\Contract\ImageUpload;
use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Casts\Uncastable;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;

/**
 * Turns the request's uploaded file into an ImageUpload for every command property of that type (a global cast,
 * registered in config/data.php). The command's validation rules have already run against the uploaded file.
 */
final readonly class ImageUploadCast implements Cast
{
    /**
     * @param  array<string, mixed>  $properties
     * @param  CreationContext<*>  $context
     */
    public function cast(
        DataProperty $property,
        mixed $value,
        array $properties,
        CreationContext $context
    ): ImageUpload|Uncastable {
        return $value instanceof UploadedFile ? self::fromUploadedFile($value) : Uncastable::create();
    }

    public static function fromUploadedFile(UploadedFile $file): ImageUpload
    {
        return new ImageUpload($file->getRealPath(), $file->guessExtension() ?? 'img');
    }
}
