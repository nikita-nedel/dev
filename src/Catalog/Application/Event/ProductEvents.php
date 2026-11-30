<?php

declare(strict_types=1);

namespace App\Catalog\Application\Event;

use App\Catalog\Domain\Model\Product;
use App\Shared\Domain\Event\DomainEventInterface;
use App\Shared\Domain\ValueObject\Actor;

final readonly class ProductEvents
{
    /**
     * @param list<DomainEventInterface> $events
     */
    public function __construct(
        public Product $product,
        public array $events,
        public Actor $actor,
        public \DateTimeImmutable $occurredAt,
    ) {
    }
}
