<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Event;

use App\Shared\Domain\Event\AbstractDomainEvent;

final class ProductDescriptionChanged extends AbstractDomainEvent implements ProductFieldChanged
{
    public function __construct(
        public readonly ?string $oldDescription,
        public readonly ?string $newDescription,
    ) {
        parent::__construct();
    }

    public function field(): string
    {
        return 'description';
    }

    public function from(): ?string
    {
        return $this->oldDescription;
    }

    public function to(): ?string
    {
        return $this->newDescription;
    }
}
