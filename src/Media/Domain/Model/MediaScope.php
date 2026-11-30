<?php

declare(strict_types=1);

namespace App\Media\Domain\Model;

enum MediaScope: string
{
    case Product = 'product';
    case Category = 'category';
    case Banner = 'banner';
    case Avatar = 'avatar';
    case Shop = 'shop';

    public function directory(): string
    {
        return match ($this) {
            self::Product => 'products',
            self::Category => 'categories',
            self::Banner => 'banners',
            self::Avatar => 'avatars',
            self::Shop => 'shops',
        };
    }

    /**
     * @return list<MediaPreset>
     */
    public function presets(): array
    {
        return match ($this) {
            self::Product => [
                new MediaPreset('master', 2000),
                new MediaPreset('card', 600),
                new MediaPreset('thumb', 240),
            ],
            self::Category => [
                new MediaPreset('master', 1024),
                new MediaPreset('icon', 256),
            ],
            self::Banner => [
                new MediaPreset('desktop', 1920),
                new MediaPreset('mobile', 768),
            ],
            self::Avatar => [
                new MediaPreset('avatar', 400, 400, MediaPreset::MODE_COVER),
                new MediaPreset('small', 96, 96, MediaPreset::MODE_COVER),
            ],
            self::Shop => [
                new MediaPreset('logo', 600),
                new MediaPreset('small', 128),
            ],
        };
    }

    public function defaultVariant(): string
    {
        return match ($this) {
            self::Product => 'card',
            self::Category => 'icon',
            self::Banner => 'desktop',
            self::Avatar => 'avatar',
            self::Shop => 'small',
        };
    }
}
