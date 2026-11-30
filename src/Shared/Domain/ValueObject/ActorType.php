<?php

declare(strict_types=1);

namespace App\Shared\Domain\ValueObject;

enum ActorType: string
{
    case Seller = 'seller';
    case Admin = 'admin';
    case System = 'system';

    public function label(): string
    {
        return match ($this) {
            self::Seller => 'Продавец',
            self::Admin => 'Администратор',
            self::System => 'Система',
        };
    }
}
