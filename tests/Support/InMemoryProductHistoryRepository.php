<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Catalog\Domain\Model\ProductHistory;
use App\Catalog\Domain\Repository\ProductHistoryRepositoryInterface;

final class InMemoryProductHistoryRepository implements ProductHistoryRepositoryInterface
{
    /**
     * @var list<ProductHistory>
     */
    public array $entries = [];

    public function add(ProductHistory $history): void
    {
        $this->entries[] = $history;
    }

    public function findByProduct(int $productId): array
    {
        return array_values(array_filter(
            $this->entries,
            static fn (ProductHistory $history): bool => $history->getProductId() === $productId,
        ));
    }
}
