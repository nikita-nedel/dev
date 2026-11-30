<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Repository;

use App\Catalog\Domain\Model\ProductHistory;

interface ProductHistoryRepositoryInterface
{
    public function add(ProductHistory $history): void;

    /**
     * @return list<ProductHistory>
     */
    public function findByProduct(int $productId): array;
}
