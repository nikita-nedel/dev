<?php

declare(strict_types=1);

namespace App\Catalog\Application\History;

use App\Catalog\Application\Event\ProductEvents;
use App\Catalog\Domain\Model\ProductHistory;
use App\Catalog\Domain\Model\ProductHistoryAction;
use App\Catalog\Domain\Repository\ProductHistoryRepositoryInterface;

final readonly class ProductHistoryRecorder
{
    /**
     * @var list<ProductHistoryMapperInterface>
     */
    private array $mappers;

    /**
     * @param iterable<ProductHistoryMapperInterface> $mappers
     */
    public function __construct(
        iterable $mappers,
        private ProductHistoryRepositoryInterface $history,
    ) {
        $this->mappers = is_array($mappers)
            ? array_values($mappers)
            : iterator_to_array($mappers, false);
    }

    public function record(ProductEvents $events): void
    {
        $rows = [];
        $updatedChanges = [];

        foreach ($events->events as $event) {
            foreach ($this->mappers as $mapper) {
                if (!$mapper->supports($event)) {
                    continue;
                }

                foreach ($mapper->map($event) as $row) {
                    if (ProductHistoryAction::Updated === $row['action']) {
                        $updatedChanges += $row['changes'];

                        continue;
                    }

                    $rows[] = $row;
                }

                break;
            }
        }

        if ([] !== $updatedChanges) {
            $rows[] = [
                'action' => ProductHistoryAction::Updated,
                'changes' => $updatedChanges,
            ];
        }

        foreach ($rows as $row) {
            $this->history->add(ProductHistory::record(
                productId: (int) $events->product->getId(),
                shopId: $events->product->getShopId(),
                action: $row['action'],
                changes: $row['changes'],
                actor: $events->actor,
                occurredAt: $events->occurredAt,
            ));
        }
    }
}
