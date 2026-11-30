<?php

declare(strict_types=1);

namespace App\Catalog\Application\Command\PublishProduct;

use App\Catalog\Application\Event\ProductEventPublisherInterface;
use App\Shared\Domain\Port\TransactionManagerInterface;

final readonly class PublishProductHandler
{
    public function __construct(
        private ProductEventPublisherInterface $events,
        private TransactionManagerInterface $transactions,
    ) {
    }

    public function __invoke(PublishProduct $command): void
    {
        $this->transactions->transactional(function () use ($command): void {
            $command->product->publish();
            $this->events->publish($command->product, $command->actor);
        });
    }
}
