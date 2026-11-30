<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Model;

enum ProductHistoryAction: string
{
    case Created = 'created';
    case Updated = 'updated';
    case Published = 'published';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Создан',
            self::Updated => 'Изменён',
            self::Published => 'Опубликован',
            self::Archived => 'В архив',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Created => 'new',
            self::Updated => 'pending',
            self::Published => 'delivered',
            self::Archived => 'cancelled',
        };
    }
}
