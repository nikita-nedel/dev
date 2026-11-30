<?php

declare(strict_types=1);

namespace App\Catalog\Application\Command\ArchiveProduct;

use App\Catalog\Application\Event\ProductEventPublisherInterface;
use App\Shared\Domain\Port\TransactionManagerInterface;

final readonly class ArchiveProductHandler
{
    public function __construct(
        private ProductEventPublisherInterface $events,
        private TransactionManagerInterface $transactions,
    ) {
    }

    public function __invoke(ArchiveProduct $command): void
    {
        $this->transactions->transactional(function () use ($command): void {
            $command->product->archive();
            $this->events->publish($command->product, $command->actor);
        });
    }
}
