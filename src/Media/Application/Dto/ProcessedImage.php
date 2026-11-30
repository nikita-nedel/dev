<?php

declare(strict_types=1);

namespace App\Media\Application\Dto;

final readonly class ProcessedImage
{
    public function __construct(
        public string $path,
        public int $width,
        public int $height,
        public int $size,
        public string $mimeType = 'image/webp',
    ) {
    }
}
