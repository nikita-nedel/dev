<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Event;

use App\Shared\Domain\Event\AbstractDomainEvent;

final class ProductSkuChanged extends AbstractDomainEvent implements ProductFieldChanged
{
    public function __construct(
        public readonly string $oldSku,
        public readonly string $newSku,
    ) {
        parent::__construct();
    }

    public function field(): string
    {
        return 'sku';
    }

    public function from(): string
    {
        return $this->oldSku;
    }

    public function to(): string
    {
        return $this->newSku;
    }
}
