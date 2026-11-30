<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Doctrine\Repository;

use App\Catalog\Domain\Model\ProductHistory;
use App\Catalog\Domain\Repository\ProductHistoryRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ProductHistory>
 */
final class DoctrineProductHistoryRepository extends ServiceEntityRepository implements ProductHistoryRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProductHistory::class);
    }

    public function add(ProductHistory $history): void
    {
        $this->getEntityManager()->persist($history);
    }

    public function findByProduct(int $productId): array
    {
        return $this->findBy(
            ['productId' => $productId],
            ['occurredAt' => 'DESC', 'id' => 'DESC'],
        );
    }
}
