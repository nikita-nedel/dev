<?php

declare(strict_types=1);

namespace App\Media\Domain\Model;

final readonly class MediaVariant
{
    public function __construct(
        public string $name,
        public string $key,
        public int $width,
        public int $height,
        public int $size,
        public string $mimeType = 'image/webp',
    ) {
        if ('' === $name || '' === $key) {
            throw new \InvalidArgumentException('Имя и ключ варианта обязательны.');
        }
    }

    /**
     * @return array{name: string, key: string, width: int, height: int, size: int, mimeType: string}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'key' => $this->key,
            'width' => $this->width,
            'height' => $this->height,
            'size' => $this->size,
            'mimeType' => $this->mimeType,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) ($data['name'] ?? ''),
            (string) ($data['key'] ?? ''),
            (int) ($data['width'] ?? 0),
            (int) ($data['height'] ?? 0),
            (int) ($data['size'] ?? 0),
            (string) ($data['mimeType'] ?? 'image/webp'),
        );
    }
}
