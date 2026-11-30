<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Event;

use App\Shared\Domain\Event\AbstractDomainEvent;
use App\Shared\Domain\ValueObject\Money;

final class ProductCreated extends AbstractDomainEvent
{
    public function __construct(
        public readonly string $name,
        public readonly string $sku,
        public readonly Money $price,
        public readonly ?string $description,
        public readonly string $categoryName,
    ) {
        parent::__construct();
    }
}
