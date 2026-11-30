<?php

declare(strict_types=1);

namespace App\Media\Domain\Model;

use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\ValueObject\Uuid;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'media_asset')]
#[ORM\Index(name: 'idx_media_asset_scope', columns: ['scope'])]
class MediaAsset
{
    #[ORM\Id]
    #[ORM\Column(type: 'guid')]
    private string $id;

    #[ORM\Column(length: 16, enumType: MediaScope::class)]
    private MediaScope $scope;

    #[ORM\Column(length: 32)]
    private string $mimeType;

    #[ORM\Column]
    private int $width;

    #[ORM\Column]
    private int $height;

    /**
     * @var list<array{name: string, key: string, width: int, height: int, size: int, mimeType: string}>
     */
    #[ORM\Column(type: Types::JSON)]
    private array $variants;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /**
     * @param list<MediaVariant> $variants
     */
    private function __construct(
        string $id,
        MediaScope $scope,
        string $mimeType,
        int $width,
        int $height,
        array $variants,
        \DateTimeImmutable $createdAt,
    ) {
        if ([] === $variants) {
            throw new DomainException('У медиафайла должен быть хотя бы один вариант.');
        }

        $this->id = $id;
        $this->scope = $scope;
        $this->mimeType = $mimeType;
        $this->width = $width;
        $this->height = $height;
        $this->createdAt = $createdAt;
        $this->variants = array_map(
            static fn (MediaVariant $variant): array => $variant->toArray(),
            $variants,
        );
    }

    /**
     * @param list<MediaVariant> $variants
     */
    public static function create(
        Uuid $id,
        MediaScope $scope,
        string $mimeType,
        int $width,
        int $height,
        array $variants,
        ?\DateTimeImmutable $createdAt = null,
    ): self {
        return new self(
            $id->value(),
            $scope,
            $mimeType,
            $width,
            $height,
            $variants,
            $createdAt ?? new \DateTimeImmutable(),
        );
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getScope(): MediaScope
    {
        return $this->scope;
    }

    public function getMimeType(): string
    {
        return $this->mimeType;
    }

    public function getWidth(): int
    {
        return $this->width;
    }

    public function getHeight(): int
    {
        return $this->height;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * @return list<MediaVariant>
     */
    public function getVariants(): array
    {
        return array_map(MediaVariant::fromArray(...), $this->variants);
    }

    public function getVariant(string $name): MediaVariant
    {
        foreach ($this->variants as $variant) {
            if ($name === $variant['name']) {
                return MediaVariant::fromArray($variant);
            }
        }

        throw new DomainException(sprintf('У медиафайла нет варианта "%s".', $name));
    }
}
