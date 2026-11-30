<?php

declare(strict_types=1);

namespace App\Tests\Unit\Catalog\Infrastructure\Event;

use App\Catalog\Application\Event\ProductEvents;
use App\Catalog\Domain\Model\Category;
use App\Catalog\Domain\Model\Product;
use App\Catalog\Domain\ValueObject\Sku;
use App\Catalog\Infrastructure\Event\SymfonyProductEventPublisher;
use App\Shared\Domain\ValueObject\Actor;
use App\Shared\Domain\ValueObject\Money;
use App\Tests\Support\FixedClock;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;

final class SymfonyProductEventPublisherTest extends TestCase
{
    public function testPublishesEventsToAllSubscribers(): void
    {
        $dispatcher = new EventDispatcher();
        $receivedBy = [];

        $dispatcher->addListener(ProductEvents::class, static function (ProductEvents $events) use (&$receivedBy): void {
            $receivedBy[] = 'first:' . $events->events[0]->eventName();
        });
        $dispatcher->addListener(ProductEvents::class, static function () use (&$receivedBy): void {
            $receivedBy[] = 'second';
        });

        $publisher = new SymfonyProductEventPublisher(
            $dispatcher,
            new FixedClock(new \DateTimeImmutable('2026-03-01 10:00:00')),
        );

        $product = $this->product();
        $publisher->publish($product, Actor::seller(1, 'seller@example.com'));

        self::assertSame(['first:ProductCreated', 'second'], $receivedBy);
    }

    public function testDoesNotDispatchWhenAggregateHasNoEvents(): void
    {
        $dispatcher = new EventDispatcher();
        $calls = 0;

        $dispatcher->addListener(ProductEvents::class, static function () use (&$calls): void {
            ++$calls;
        });

        $publisher = new SymfonyProductEventPublisher(
            $dispatcher,
            new FixedClock(new \DateTimeImmutable('2026-03-01 10:00:00')),
        );

        $product = $this->product();
        $product->pullDomainEvents();

        $publisher->publish($product, Actor::seller(1, 'seller@example.com'));

        self::assertSame(0, $calls);
    }

    private function product(): Product
    {
        return Product::create(
            shopId: 3,
            category: Category::create(null, 'Одежда', 'odezhda'),
            name: 'Футболка',
            sku: Sku::fromString('CL-001'),
            price: Money::of(1000, 'BYN'),
        );
    }
}
