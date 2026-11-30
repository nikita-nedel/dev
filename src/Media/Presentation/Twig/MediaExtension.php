<?php

declare(strict_types=1);

namespace App\Media\Presentation\Twig;

use App\Media\Application\Port\MediaUrlGeneratorInterface;
use App\Media\Domain\Model\MediaAsset;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class MediaExtension extends AbstractExtension
{
    public function __construct(
        private readonly MediaUrlGeneratorInterface $urls,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('media_url', $this->mediaUrl(...)),
        ];
    }

    public function mediaUrl(MediaAsset $asset, ?string $variant = null): string
    {
        return $this->urls->publicUrl($asset, $variant);
    }
}
