<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Event;

use App\Catalog\Application\Event\ProductEventPublisherInterface;
use App\Catalog\Application\Event\ProductEvents;
use App\Catalog\Domain\Model\Product;
use App\Shared\Domain\Port\ClockInterface;
use App\Shared\Domain\ValueObject\Actor;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final readonly class SymfonyProductEventPublisher implements ProductEventPublisherInterface
{
    public function __construct(
        private EventDispatcherInterface $dispatcher,
        private ClockInterface $clock,
    ) {
    }

    public function publish(Product $product, Actor $actor): void
    {
        $events = $product->pullDomainEvents();

        if ([] === $events) {
            return;
        }

        $this->dispatcher->dispatch(new ProductEvents(
            product: $product,
            events: $events,
            actor: $actor,
            occurredAt: $this->clock->now(),
        ));
    }
}
