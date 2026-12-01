<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Model;

use App\Media\Domain\Model\MediaAsset;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'product_image')]
#[ORM\Index(name: 'idx_product_image_product_position', columns: ['product_id', 'position'])]
#[ORM\Index(name: 'idx_product_image_media', columns: ['media_id'])]
class ProductImage
{
    public const int ALT_MAX_LENGTH = 160;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 160, nullable: true)]
    private ?string $alt = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Product::class, inversedBy: 'images')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Product $product,
        #[ORM\ManyToOne(targetEntity: MediaAsset::class)]
        #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
        private MediaAsset $media,
        ?string $alt = null,
        #[ORM\Column]
        private int $position = 0,
    ) {
        $this->alt = self::normalizeAlt($alt);
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function getMedia(): MediaAsset
    {
        return $this->media;
    }

    public function getAlt(): ?string
    {
        return $this->alt;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function moveTo(int $position): void
    {
        if ($position < 0) {
            throw new \InvalidArgumentException('Позиция не может быть отрицательной.');
        }

        $this->position = $position;
    }

    private static function normalizeAlt(?string $alt): ?string
    {
        if (null === $alt) {
            return null;
        }

        $alt = trim($alt);

        return '' === $alt ? null : mb_substr($alt, 0, self::ALT_MAX_LENGTH);
    }
}
