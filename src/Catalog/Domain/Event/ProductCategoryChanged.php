<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Event;

use App\Shared\Domain\Event\AbstractDomainEvent;

final class ProductCategoryChanged extends AbstractDomainEvent implements ProductFieldChanged
{
    public function __construct(
        public readonly string $oldCategoryName,
        public readonly string $newCategoryName,
    ) {
        parent::__construct();
    }

    public function field(): string
    {
        return 'category';
    }

    public function from(): string
    {
        return $this->oldCategoryName;
    }

    public function to(): string
    {
        return $this->newCategoryName;
    }
}
