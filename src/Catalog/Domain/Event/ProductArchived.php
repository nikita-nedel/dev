<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Event;

use App\Catalog\Domain\Model\ProductStatus;
use App\Shared\Domain\Event\AbstractDomainEvent;

final class ProductArchived extends AbstractDomainEvent implements ProductStatusChanged
{
    public function __construct(
        public readonly ProductStatus $fromStatus,
    ) {
        parent::__construct();
    }

    public function fromStatus(): ProductStatus
    {
        return $this->fromStatus;
    }

    public function toStatus(): ProductStatus
    {
        return ProductStatus::Archived;
    }
}
