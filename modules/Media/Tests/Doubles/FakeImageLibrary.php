<?php

declare(strict_types=1);

namespace Modules\Media\Tests\Doubles;

use Modules\Media\Application\Contract\ImageLibrary;
use Modules\Media\Application\Contract\ImageOwner;
use Modules\Media\Application\Contract\ImagePurpose;
use Modules\Media\Application\Contract\ImageUpload;
use Modules\Media\Application\Contract\StoredImage;
use Modules\Shared\Domain\Model\ImageId;

/**
 * Records what other modules ask of the Media module, for unit tests without storage.
 */
final class FakeImageLibrary implements ImageLibrary
{
    /** @var list<array{owner: ImageOwner, purpose: ImagePurpose}> */
    public array $stored = [];

    /** @var list<ImageOwner> */
    public array $removedOwners = [];

    /** @var list<ImageId> */
    public array $removedImages = [];

    public function store(ImageUpload $file, ImageOwner $owner, ImagePurpose $purpose): StoredImage
    {
        $this->stored[] = ['owner' => $owner, 'purpose' => $purpose];

        return new StoredImage(ImageId::generate(), 1200, 800);
    }

    public function views(array $ids): array
    {
        return [];
    }

    public function removeAllOf(ImageOwner $owner): void
    {
        $this->removedOwners[] = $owner;
    }

    public function remove(ImageId $id): void
    {
        $this->removedImages[] = $id;
    }
}
