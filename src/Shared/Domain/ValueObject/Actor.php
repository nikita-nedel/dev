<?php

declare(strict_types=1);

namespace App\Shared\Domain\ValueObject;

final readonly class Actor
{
    private function __construct(
        private ActorType $type,
        private ?int $id,
        private string $label,
    ) {
    }

    public static function seller(int $id, string $label): self
    {
        return new self(ActorType::Seller, $id, $label);
    }

    public static function admin(int $id, string $label): self
    {
        return new self(ActorType::Admin, $id, $label);
    }

    public static function system(): self
    {
        return new self(ActorType::System, null, 'Система');
    }

    public function type(): ActorType
    {
        return $this->type;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function label(): string
    {
        return $this->label;
    }
}
