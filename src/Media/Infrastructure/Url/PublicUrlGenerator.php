<?php

declare(strict_types=1);

namespace App\Media\Infrastructure\Url;

use App\Media\Application\Port\MediaUrlGeneratorInterface;
use App\Media\Domain\Model\MediaAsset;

final readonly class PublicUrlGenerator implements MediaUrlGeneratorInterface
{
    public function __construct(
        private string $publicBaseUrl,
    ) {
    }

    public function publicUrl(MediaAsset $asset, ?string $variant = null): string
    {
        if ('' === trim($this->publicBaseUrl)) {
            throw new \LogicException('Не задан MEDIA_PUBLIC_URL.');
        }

        $variant ??= $asset->getScope()->defaultVariant();

        return rtrim($this->publicBaseUrl, '/') . '/' . ltrim($asset->getVariant($variant)->key, '/');
    }
}
