<?php

declare(strict_types=1);

namespace App\Tests\Unit\Catalog\Application\Command;

use App\Catalog\Application\Command\CreateProduct\CreateProduct;
use App\Catalog\Application\Command\CreateProduct\CreateProductHandler;
use App\Catalog\Domain\Event\ProductCreated;
use App\Catalog\Domain\Model\Category;
use App\Catalog\Domain\Model\ProductStatus;
use App\Shared\Domain\ValueObject\Actor;
use App\Shared\Domain\ValueObject\Money;
use App\Tests\Support\PassthroughTransactionManager;
use App\Tests\Support\RecordingProductEventPublisher;
use PHPUnit\Framework\TestCase;

final class CreateProductHandlerTest extends TestCase
{
    private RecordingProductEventPublisher $publisher;

    protected function setUp(): void
    {
        $this->publisher = new RecordingProductEventPublisher();
    }

    public function testCreatesDraftProductAndPublishesEvents(): void
    {
        $products = new InMemoryProductRepository();
        $handler = $this->handler($products);

        $product = $handler(new CreateProduct(
            shopId: 3,
            category: $this->category(),
            name: '  Футболка ',
            sku: ' cl-001 ',
            price: Money::of(1299, 'BYN'),
            actor: Actor::seller(1, 'seller@example.com'),
            description: ' Описание ',
        ));

        self::assertSame('Футболка', $product->getName());
        self::assertSame('CL-001', $product->getSku());
        self::assertSame(ProductStatus::Draft, $product->getStatus());
        self::assertSame([$product], $products->products);

        self::assertCount(1, $this->publisher->batches);
        self::assertCount(1, $this->publisher->batches[0]->events);
        self::assertInstanceOf(ProductCreated::class, $this->publisher->batches[0]->events[0]);
        self::assertSame('seller@example.com', $this->publisher->batches[0]->actor->label());
    }

    public function testRejectsDuplicateSkuInSameShop(): void
    {
        $products = new InMemoryProductRepository();
        $handler = $this->handler($products);

        $handler(new CreateProduct(
            shopId: 3,
            category: $this->category(),
            name: 'Первый',
            sku: 'CL-001',
            price: Money::of(1000, 'BYN'),
            actor: Actor::seller(1, 'seller@example.com'),
        ));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Товар с таким артикулом уже есть в магазине.');

        $handler(new CreateProduct(
            shopId: 3,
            category: $this->category(),
            name: 'Второй',
            sku: 'cl-001',
            price: Money::of(2000, 'BYN'),
            actor: Actor::seller(1, 'seller@example.com'),
        ));
    }

    private function handler(InMemoryProductRepository $products): CreateProductHandler
    {
        return new CreateProductHandler(
            $products,
            $this->publisher,
            new PassthroughTransactionManager(),
        );
    }

    private function category(): Category
    {
        return Category::create(null, 'Одежда', 'odezhda');
    }
}
