<?php

declare(strict_types=1);

namespace App\Catalog\Application\History;

use App\Catalog\Domain\Model\ProductHistoryAction;
use App\Shared\Domain\Event\DomainEventInterface;

interface ProductHistoryMapperInterface
{
    public function supports(DomainEventInterface $event): bool;

    /**
     * @return list<array{
     *     action: ProductHistoryAction,
     *     changes: array<string, array<string, string|null>>
     * }>
     */
    public function map(DomainEventInterface $event): array;
}
