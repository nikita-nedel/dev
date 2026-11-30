<?php

declare(strict_types=1);

namespace App\Tests\Unit\Catalog\Application\History;

use App\Catalog\Application\Event\ProductEvents;
use App\Catalog\Application\History\Mapper\ProductCreatedHistoryMapper;
use App\Catalog\Application\History\Mapper\ProductFieldChangedHistoryMapper;
use App\Catalog\Application\History\Mapper\ProductStatusChangedHistoryMapper;
use App\Catalog\Application\History\ProductHistoryRecorder;
use App\Catalog\Domain\Model\Category;
use App\Catalog\Domain\Model\Product;
use App\Catalog\Domain\Model\ProductHistory;
use App\Catalog\Domain\Model\ProductHistoryAction;
use App\Catalog\Domain\ValueObject\Sku;
use App\Shared\Domain\ValueObject\Actor;
use App\Shared\Domain\ValueObject\Money;
use App\Tests\Support\InMemoryProductHistoryRepository;
use PHPUnit\Framework\TestCase;

final class ProductHistoryRecorderTest extends TestCase
{
    private InMemoryProductHistoryRepository $history;

    private ProductHistoryRecorder $recorder;

    private Actor $actor;

    protected function setUp(): void
    {
        $this->history = new InMemoryProductHistoryRepository();
        $this->recorder = new ProductHistoryRecorder(
            [
                new ProductCreatedHistoryMapper(),
                new ProductFieldChangedHistoryMapper(),
                new ProductStatusChangedHistoryMapper(),
            ],
            $this->history,
        );
        $this->actor = Actor::seller(5, 'seller@example.com');
    }

    public function testRecordsOneEntryPerBusinessOperation(): void
    {
        $product = $this->product();

        $this->record($product, new \DateTimeImmutable('2026-03-01 10:00:00'));

        $product->rename('Футболка oversize');
        $product->changePrice(Money::of(1500, 'BYN'));
        $this->record($product, new \DateTimeImmutable('2026-03-01 10:05:00'));

        $product->publish();
        $this->record($product, new \DateTimeImmutable('2026-03-01 10:10:00'));

        $product->archive();
        $this->record($product, new \DateTimeImmutable('2026-03-01 10:15:00'));

        self::assertCount(4, $this->history->entries);
        self::assertSame(
            [
                ProductHistoryAction::Created,
                ProductHistoryAction::Updated,
                ProductHistoryAction::Published,
                ProductHistoryAction::Archived,
            ],
            array_map(
                static fn (ProductHistory $entry): ProductHistoryAction => $entry->getAction(),
                $this->history->entries,
            ),
        );

        $created = $this->history->entries[0];
        self::assertSame('Футболка', $created->getChanges()['name']['to']);
        self::assertSame('Одежда', $created->getChanges()['category']['to']);
        self::assertSame('10.00 BYN', $created->getChanges()['price']['to']);

        $updated = $this->history->entries[1];
        self::assertSame('Футболка', $updated->getChanges()['name']['from']);
        self::assertSame('Футболка oversize', $updated->getChanges()['name']['to']);
        self::assertSame('10.00 BYN', $updated->getChanges()['price']['from']);
        self::assertSame('15.00 BYN', $updated->getChanges()['price']['to']);

        foreach ($this->history->entries as $entry) {
            self::assertSame(5, $entry->getActorId());
            self::assertSame('seller@example.com', $entry->getActorLabel());
        }

        self::assertSame('01.03.2026 10:00', $this->history->entries[0]->getOccurredAt()->format('d.m.Y H:i'));
        self::assertSame('01.03.2026 10:15', $this->history->entries[3]->getOccurredAt()->format('d.m.Y H:i'));
    }

    public function testIgnoresEmptyEventBatch(): void
    {
        $this->recorder->record(new ProductEvents(
            product: $this->product(),
            events: [],
            actor: $this->actor,
            occurredAt: new \DateTimeImmutable('2026-03-01 10:00:00'),
        ));

        self::assertSame([], $this->history->entries);
    }

    private function record(Product $product, \DateTimeImmutable $occurredAt): void
    {
        $this->recorder->record(new ProductEvents(
            product: $product,
            events: $product->pullDomainEvents(),
            actor: $this->actor,
            occurredAt: $occurredAt,
        ));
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
