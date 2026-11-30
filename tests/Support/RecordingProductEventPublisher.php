<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Catalog\Application\Event\ProductEventPublisherInterface;
use App\Catalog\Application\Event\ProductEvents;
use App\Catalog\Domain\Model\Product;
use App\Shared\Domain\ValueObject\Actor;

final class RecordingProductEventPublisher implements ProductEventPublisherInterface
{
    /**
     * @var list<ProductEvents>
     */
    public array $batches = [];

    public function publish(Product $product, Actor $actor): void
    {
        $events = $product->pullDomainEvents();

        if ([] === $events) {
            return;
        }

        $this->batches[] = new ProductEvents($product, $events, $actor, new \DateTimeImmutable());
    }
}
