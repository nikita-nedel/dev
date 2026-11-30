<?php

declare(strict_types=1);

namespace App\Media\Infrastructure\Doctrine\Repository;

use App\Media\Domain\Model\MediaAsset;
use App\Media\Domain\Repository\MediaAssetRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<MediaAsset>
 */
final class DoctrineMediaAssetRepository extends ServiceEntityRepository implements MediaAssetRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MediaAsset::class);
    }

    public function add(MediaAsset $asset): void
    {
        $this->getEntityManager()->persist($asset);
    }

    public function remove(MediaAsset $asset): void
    {
        $this->getEntityManager()->remove($asset);
    }

    public function findById(string $id): ?MediaAsset
    {
        return $this->find($id);
    }

    public function flush(): void
    {
        $this->getEntityManager()->flush();
    }
}
