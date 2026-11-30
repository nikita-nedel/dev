<?php

declare(strict_types=1);

namespace App\Media\Application\Service;

use App\Media\Domain\Model\MediaPreset;
use App\Media\Domain\Model\MediaScope;

final readonly class MediaKeyFactory
{
    public function forPreset(MediaScope $scope, string $assetId, MediaPreset $preset): string
    {
        return sprintf('%s/%s/%s.webp', $scope->directory(), $assetId, $preset->name);
    }
}
