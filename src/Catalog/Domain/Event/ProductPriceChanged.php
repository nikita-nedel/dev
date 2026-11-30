<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Event;

use App\Shared\Domain\Event\AbstractDomainEvent;
use App\Shared\Domain\ValueObject\Money;

final class ProductPriceChanged extends AbstractDomainEvent implements ProductFieldChanged
{
    public function __construct(
        public readonly Money $oldPrice,
        public readonly Money $newPrice,
    ) {
        parent::__construct();
    }

    public function field(): string
    {
        return 'price';
    }

    public function from(): string
    {
        return $this->oldPrice->format();
    }

    public function to(): string
    {
        return $this->newPrice->format();
    }
}
