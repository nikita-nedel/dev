<?php

declare(strict_types=1);

namespace App\Media\Application\Port;

use App\Media\Domain\Model\MediaAsset;

interface MediaUrlGeneratorInterface
{
    public function publicUrl(MediaAsset $asset, ?string $variant = null): string;
}
