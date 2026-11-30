<?php

declare(strict_types=1);

namespace App\Media\Infrastructure\Image;

use App\Media\Application\Dto\ProcessedImage;
use App\Media\Application\Port\ImageProcessorInterface;
use App\Media\Domain\Model\MediaPreset;
use Intervention\Image\ImageManager;

final readonly class InterventionImageProcessor implements ImageProcessorInterface
{
    public function __construct(
        private ImageManager $images,
    ) {
    }

    public function process(string $sourcePath, MediaPreset $preset): ProcessedImage
    {
        $tmpPath = null;

        try {
            $image = $this->images->read($sourcePath)->orient();

            if ($preset->isCover()) {
                $image->cover($preset->width, $preset->height ?? $preset->width);
            } else {
                $image->scaleDown(width: $preset->width);
            }

            $encoded = $image->toWebp($preset->quality, true);

            $tmpPath = tempnam(sys_get_temp_dir(), 'media_');

            if (false === $tmpPath) {
                throw new \RuntimeException('Не удалось создать временный файл.');
            }

            $encoded->save($tmpPath);
            clearstatcache(true, $tmpPath);

            $size = filesize($tmpPath);

            return new ProcessedImage(
                $tmpPath,
                $image->width(),
                $image->height(),
                false === $size ? 0 : $size,
            );
        } catch (\Throwable $exception) {
            if (null !== $tmpPath && is_file($tmpPath)) {
                unlink($tmpPath);
            }

            throw new \RuntimeException('Не удалось обработать изображение.', 0, $exception);
        }
    }
}
