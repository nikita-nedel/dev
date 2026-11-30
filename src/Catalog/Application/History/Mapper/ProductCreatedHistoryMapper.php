<?php

declare(strict_types=1);

namespace App\Catalog\Application\History\Mapper;

use App\Catalog\Application\History\ProductHistoryMapperInterface;
use App\Catalog\Domain\Event\ProductCreated;
use App\Catalog\Domain\Model\ProductHistoryAction;
use App\Catalog\Domain\Model\ProductStatus;
use App\Shared\Domain\Event\DomainEventInterface;

final readonly class ProductCreatedHistoryMapper implements ProductHistoryMapperInterface
{
    public function supports(DomainEventInterface $event): bool
    {
        return $event instanceof ProductCreated;
    }

    public function map(DomainEventInterface $event): array
    {
        if (!$event instanceof ProductCreated) {
            throw new \LogicException(sprintf('Ожидалось событие %s.', ProductCreated::class));
        }

        $changes = [
            'name' => ['to' => $event->name],
            'sku' => ['to' => $event->sku],
            'category' => ['to' => $event->categoryName],
            'price' => ['to' => $event->price->format()],
            'status' => ['to' => ProductStatus::Draft->value],
        ];

        if (null !== $event->description) {
            $changes['description'] = ['to' => $event->description];
        }

        return [[
            'action' => ProductHistoryAction::Created,
            'changes' => $changes,
        ]];
    }
}
