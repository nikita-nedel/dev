<?php

declare(strict_types=1);

namespace App\Catalog\Application\History\Mapper;

use App\Catalog\Application\History\ProductHistoryMapperInterface;
use App\Catalog\Domain\Event\ProductStatusChanged;
use App\Catalog\Domain\Model\ProductHistoryAction;
use App\Catalog\Domain\Model\ProductStatus;
use App\Shared\Domain\Event\DomainEventInterface;

final readonly class ProductStatusChangedHistoryMapper implements ProductHistoryMapperInterface
{
    public function supports(DomainEventInterface $event): bool
    {
        return $event instanceof ProductStatusChanged;
    }

    public function map(DomainEventInterface $event): array
    {
        if (!$event instanceof ProductStatusChanged) {
            throw new \LogicException(sprintf('Ожидалось событие, реализующее %s.', ProductStatusChanged::class));
        }

        $action = match ($event->toStatus()) {
            ProductStatus::Active => ProductHistoryAction::Published,
            ProductStatus::Archived => ProductHistoryAction::Archived,
            ProductStatus::Draft => throw new \LogicException('Возврат в черновик пока не поддерживается.'),
        };

        return [[
            'action' => $action,
            'changes' => [
                'status' => [
                    'from' => $event->fromStatus()->value,
                    'to' => $event->toStatus()->value,
                ],
            ],
        ]];
    }
}
