<?php

declare(strict_types=1);

namespace App\Catalog\Application\History\Mapper;

use App\Catalog\Application\History\ProductHistoryMapperInterface;
use App\Catalog\Domain\Event\ProductFieldChanged;
use App\Catalog\Domain\Model\ProductHistoryAction;
use App\Shared\Domain\Event\DomainEventInterface;

final readonly class ProductFieldChangedHistoryMapper implements ProductHistoryMapperInterface
{
    public function supports(DomainEventInterface $event): bool
    {
        return $event instanceof ProductFieldChanged;
    }

    public function map(DomainEventInterface $event): array
    {
        if (!$event instanceof ProductFieldChanged) {
            throw new \LogicException(sprintf('Ожидалось событие, реализующее %s.', ProductFieldChanged::class));
        }

        return [[
            'action' => ProductHistoryAction::Updated,
            'changes' => [
                $event->field() => [
                    'from' => $event->from(),
                    'to' => $event->to(),
                ],
            ],
        ]];
    }
}
