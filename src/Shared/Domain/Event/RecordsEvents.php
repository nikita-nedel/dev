<?php

declare(strict_types=1);

namespace App\Shared\Domain\Event;

trait RecordsEvents
{
    /**
     * @var list<DomainEventInterface>
     */
    private array $recordedEvents = [];

    protected function recordEvent(DomainEventInterface $event): void
    {
        $this->recordedEvents[] = $event;
    }

    /**
     * @return list<DomainEventInterface>
     */
    public function pullDomainEvents(): array
    {
        $events = $this->recordedEvents;
        $this->recordedEvents = [];

        return $events;
    }
}
