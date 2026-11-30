<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Event;

use App\Shared\Domain\Event\DomainEventInterface;

interface ProductFieldChanged extends DomainEventInterface
{
    public function field(): string;

    public function from(): ?string;

    public function to(): ?string;
}
