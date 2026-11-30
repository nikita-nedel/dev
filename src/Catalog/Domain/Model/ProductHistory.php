<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Model;

use App\Shared\Domain\ValueObject\Actor;
use App\Shared\Domain\ValueObject\ActorType;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'product_history')]
#[ORM\Index(name: 'idx_product_history_product', columns: ['product_id', 'occurred_at'])]
class ProductHistory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    private function __construct(
        #[ORM\Column]
        private int $productId,
        #[ORM\Column]
        private int $shopId,
        #[ORM\Column(length: 16, enumType: ProductHistoryAction::class)]
        private ProductHistoryAction $action,
        #[ORM\Column(type: Types::JSON)]
        private array $changes,
        #[ORM\Column(length: 16, enumType: ActorType::class)]
        private ActorType $actorType,
        #[ORM\Column(nullable: true)]
        private ?int $actorId,
        #[ORM\Column(length: 255)]
        private string $actorLabel,
        #[ORM\Column]
        private \DateTimeImmutable $occurredAt,
    ) {
    }

    /**
     * @param array<string, array<string, string|null>> $changes
     */
    public static function record(
        int $productId,
        int $shopId,
        ProductHistoryAction $action,
        array $changes,
        Actor $actor,
        \DateTimeImmutable $occurredAt,
    ): self {
        return new self(
            productId: $productId,
            shopId: $shopId,
            action: $action,
            changes: $changes,
            actorType: $actor->type(),
            actorId: $actor->id(),
            actorLabel: $actor->label(),
            occurredAt: $occurredAt,
        );
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProductId(): int
    {
        return $this->productId;
    }

    public function getShopId(): int
    {
        return $this->shopId;
    }

    public function getAction(): ProductHistoryAction
    {
        return $this->action;
    }

    /**
     * @return array<string, array<string, string|null>>
     */
    public function getChanges(): array
    {
        return $this->changes;
    }

    public function getActorType(): ActorType
    {
        return $this->actorType;
    }

    public function getActorId(): ?int
    {
        return $this->actorId;
    }

    public function getActorLabel(): string
    {
        return $this->actorLabel;
    }

    public function getOccurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
