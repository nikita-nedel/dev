<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Event;

use App\Catalog\Domain\Model\ProductStatus;
use App\Shared\Domain\Event\DomainEventInterface;

interface ProductStatusChanged extends DomainEventInterface
{
    public function fromStatus(): ProductStatus;

    public function toStatus(): ProductStatus;
}
