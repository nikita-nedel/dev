<?php

declare(strict_types=1);

namespace App\Catalog\Application\Event\Listener;

use App\Catalog\Application\Event\ProductEvents;
use App\Catalog\Application\History\ProductHistoryRecorder;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: ProductEvents::class)]
final readonly class RecordProductHistoryListener
{
    public function __construct(private ProductHistoryRecorder $recorder)
    {
    }

    public function __invoke(ProductEvents $events): void
    {
        $this->recorder->record($events);
    }
}
