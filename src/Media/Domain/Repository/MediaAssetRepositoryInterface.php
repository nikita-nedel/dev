<?php

declare(strict_types=1);

namespace App\Media\Domain\Repository;

use App\Media\Domain\Model\MediaAsset;

interface MediaAssetRepositoryInterface
{
    public function add(MediaAsset $asset): void;

    public function remove(MediaAsset $asset): void;

    public function findById(string $id): ?MediaAsset;

    public function flush(): void;
}
