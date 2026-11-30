<?php

declare(strict_types=1);

namespace App\Media\Application\Port;

use App\Media\Application\Dto\ProcessedImage;
use App\Media\Domain\Model\MediaPreset;

interface ImageProcessorInterface
{
    public function process(string $sourcePath, MediaPreset $preset): ProcessedImage;
}
