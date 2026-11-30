<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Event;

use App\Shared\Domain\Event\AbstractDomainEvent;

final class ProductRenamed extends AbstractDomainEvent implements ProductFieldChanged
{
    public function __construct(
        public readonly string $oldName,
        public readonly string $newName,
    ) {
        parent::__construct();
    }

    public function field(): string
    {
        return 'name';
    }

    public function from(): string
    {
        return $this->oldName;
    }

    public function to(): string
    {
        return $this->newName;
    }
}
