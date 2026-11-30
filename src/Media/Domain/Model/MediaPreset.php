<?php

declare(strict_types=1);

namespace App\Media\Domain\Model;

final readonly class MediaPreset
{
    public const string MODE_CONTAIN = 'contain';
    public const string MODE_COVER = 'cover';

    public function __construct(
        public string $name,
        public int $width,
        public ?int $height = null,
        public string $mode = self::MODE_CONTAIN,
        public int $quality = 85,
    ) {
        if ('' === trim($name)) {
            throw new \InvalidArgumentException('Имя варианта не может быть пустым.');
        }

        if ($width < 16 || $width > 10_000) {
            throw new \InvalidArgumentException('Ширина варианта должна быть от 16 до 10000 px.');
        }

        if (null !== $height && ($height < 16 || $height > 10_000)) {
            throw new \InvalidArgumentException('Высота варианта должна быть от 16 до 10000 px.');
        }

        if (!in_array($mode, [self::MODE_CONTAIN, self::MODE_COVER], true)) {
            throw new \InvalidArgumentException(sprintf('Неизвестный режим "%s".', $mode));
        }

        if ($quality < 1 || $quality > 100) {
            throw new \InvalidArgumentException('Качество должно быть от 1 до 100.');
        }
    }

    public function isCover(): bool
    {
        return self::MODE_COVER === $this->mode;
    }
}
