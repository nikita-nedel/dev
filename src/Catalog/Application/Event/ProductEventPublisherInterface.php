<?php

declare(strict_types=1);

namespace App\Catalog\Application\Event;

use App\Catalog\Domain\Model\Product;
use App\Shared\Domain\ValueObject\Actor;

interface ProductEventPublisherInterface
{
    /**
     * Забирает накопленные события агрегата и передаёт их подписчикам.
     */
    public function publish(Product $product, Actor $actor): void;
}
