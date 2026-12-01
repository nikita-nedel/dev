<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Model;

use App\Catalog\Domain\Event\ProductArchived;
use App\Catalog\Domain\Event\ProductCategoryChanged;
use App\Catalog\Domain\Event\ProductCreated;
use App\Catalog\Domain\Event\ProductDescriptionChanged;
use App\Catalog\Domain\Event\ProductPriceChanged;
use App\Catalog\Domain\Event\ProductPublished;
use App\Catalog\Domain\Event\ProductRenamed;
use App\Catalog\Domain\Event\ProductSkuChanged;
use App\Catalog\Domain\ValueObject\Sku;
use App\Media\Domain\Model\MediaAsset;
use App\Shared\Domain\Event\RecordsEvents;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\ValueObject\Money;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'product')]
#[ORM\UniqueConstraint(name: 'uniq_product_shop_sku', columns: ['shop_id', 'sku'])]
#[ORM\Index(name: 'idx_product_shop_status', columns: ['shop_id', 'status'])]
#[ORM\Index(name: 'idx_product_category_status', columns: ['category_id', 'status'])]
class Product
{
    use RecordsEvents;

    public const string CURRENCY = 'BYN';
    public const int NAME_MAX_LENGTH = 200;
    public const int DESCRIPTION_MAX_LENGTH = 5000;
    public const int MAX_PRICE_AMOUNT = 999_999_999;
    public const int MAX_IMAGES = 10;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Category::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private Category $category;

    #[ORM\Column(length: 200)]
    private string $name;

    #[ORM\Column(length: 64)]
    private string $sku;

    #[ORM\Column]
    private int $priceAmount;

    #[ORM\Column(length: 3)]
    private string $priceCurrency;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 16, enumType: ProductStatus::class)]
    private ProductStatus $status = ProductStatus::Draft;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    /** @var Collection<int, ProductImage> */
    #[ORM\OneToMany(targetEntity: ProductImage::class, mappedBy: 'product', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC', 'id' => 'ASC'])]
    private Collection $images;

    private function __construct(
        #[ORM\Column]
        private int $shopId,
        Category $category,
        string $name,
        Sku $sku,
        Money $price,
        ?string $description,
    ) {
        self::guardPrice($price);
        self::guardCategory($category);

        $this->category = $category;

        $now = new \DateTimeImmutable();

        $this->name = self::normalizeName($name);
        $this->sku = $sku->value();
        $this->priceAmount = $price->amount();
        $this->priceCurrency = $price->currency();
        $this->description = self::normalizeDescription($description);
        $this->createdAt = $now;
        $this->updatedAt = $now;
        $this->images = new ArrayCollection();

        $this->recordEvent(new ProductCreated(
            name: $this->name,
            sku: $this->sku,
            price: $price,
            description: $this->description,
            categoryName: $category->getName(),
        ));
    }

    public static function create(
        int $shopId,
        Category $category,
        string $name,
        Sku $sku,
        Money $price,
        ?string $description = null,
    ): self {
        return new self($shopId, $category, $name, $sku, $price, $description);
    }

    public function rename(string $name): void
    {
        $this->assertEditable();

        $name = self::normalizeName($name);

        if ($name === $this->name) {
            return;
        }

        $oldName = $this->name;
        $this->name = $name;
        $this->touch();

        $this->recordEvent(new ProductRenamed($oldName, $name));
    }

    public function changeSku(Sku $sku): void
    {
        $this->assertEditable();

        $skuValue = $sku->value();

        if ($skuValue === $this->sku) {
            return;
        }

        $oldSku = $this->sku;
        $this->sku = $skuValue;
        $this->touch();

        $this->recordEvent(new ProductSkuChanged($oldSku, $skuValue));
    }

    public function changePrice(Money $price): void
    {
        $this->assertEditable();
        self::guardPrice($price);

        $oldPrice = $this->getPrice();

        if ($price->equals($oldPrice)) {
            return;
        }

        $this->priceAmount = $price->amount();
        $this->priceCurrency = $price->currency();
        $this->touch();

        $this->recordEvent(new ProductPriceChanged($oldPrice, $price));
    }

    public function changeDescription(?string $description): void
    {
        $this->assertEditable();

        $description = self::normalizeDescription($description);

        if ($description === $this->description) {
            return;
        }

        $oldDescription = $this->description;
        $this->description = $description;
        $this->touch();

        $this->recordEvent(new ProductDescriptionChanged($oldDescription, $description));
    }

    public function changeCategory(Category $category): void
    {
        $this->assertEditable();
        self::guardCategory($category);

        if (null !== $category->getId() && $category->getId() === $this->category->getId()) {
            return;
        }

        $oldCategoryName = $this->category->getName();
        $this->category = $category;
        $this->touch();

        $this->recordEvent(new ProductCategoryChanged($oldCategoryName, $category->getName()));
    }

    public function publish(): void
    {
        $this->assertEditable();

        if (ProductStatus::Draft !== $this->status) {
            throw new DomainException('Опубликовать можно только черновик.');
        }

        $fromStatus = $this->status;
        $this->status = ProductStatus::Active;
        $this->touch();

        $this->recordEvent(new ProductPublished($fromStatus));
    }

    public function archive(): void
    {
        if (ProductStatus::Archived === $this->status) {
            throw new DomainException('Товар уже в архиве.');
        }

        $fromStatus = $this->status;
        $this->status = ProductStatus::Archived;
        $this->touch();

        $this->recordEvent(new ProductArchived($fromStatus));
    }

    public function assertEditable(): void
    {
        if (ProductStatus::Archived === $this->status) {
            throw new DomainException('Архивный товар нельзя редактировать.');
        }
    }

    public function isArchived(): bool
    {
        return ProductStatus::Archived === $this->status;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getShopId(): int
    {
        return $this->shopId;
    }

    public function getCategory(): Category
    {
        return $this->category;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getSku(): string
    {
        return $this->sku;
    }

    public function getPrice(): Money
    {
        return Money::of($this->priceAmount, $this->priceCurrency);
    }

    public function getPriceDecimal(): string
    {
        return $this->getPrice()->toDecimalString();
    }

    public function getPriceFormatted(): string
    {
        return $this->getPrice()->format();
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getStatus(): ProductStatus
    {
        return $this->status;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function addImage(MediaAsset $media, ?string $alt = null): ProductImage
    {
        $this->assertEditable();

        if ($this->images->count() >= self::MAX_IMAGES) {
            throw new DomainException(sprintf('У товара может быть не больше %d фотографий.', self::MAX_IMAGES));
        }

        $position = 0;
        foreach ($this->images as $existing) {
            $position = max($position, $existing->getPosition() + 1);
        }

        $image = new ProductImage($this, $media, $alt, $position);
        $this->images->add($image);
        $this->touch();

        return $image;
    }

    public function removeImage(ProductImage $image): void
    {
        $this->assertEditable();

        if (!$this->images->contains($image)) {
            return;
        }

        $this->images->removeElement($image);
        $this->touch();
    }

    /**
     * @param list<int> $imageIds
     */
    public function reorderImages(array $imageIds): void
    {
        $this->assertEditable();

        $images = $this->images->toArray();

        if (count($imageIds) !== count($images)) {
            throw new DomainException('Нужно передать все фотографии товара.');
        }

        if (count(array_unique($imageIds)) !== count($imageIds)) {
            throw new DomainException('Список фотографий содержит повторяющиеся id.');
        }

        $byId = [];

        foreach ($images as $image) {
            $imageId = $image->getId();

            if (null === $imageId) {
                throw new DomainException('Нельзя сортировать несохранённые фотографии.');
            }

            $byId[$imageId] = $image;
        }

        $ordered = [];

        foreach ($imageIds as $imageId) {
            if (!isset($byId[$imageId])) {
                throw new DomainException('Фотография не принадлежит этому товару.');
            }

            $ordered[] = $byId[$imageId];
            unset($byId[$imageId]);
        }

        if ([] !== $byId) {
            throw new DomainException('Не все фотографии товара переданы в новом порядке.');
        }

        foreach ($ordered as $position => $image) {
            $image->moveTo($position);
        }

        $this->touch();
    }

    public function findImage(int $imageId): ?ProductImage
    {
        foreach ($this->images as $image) {
            if ($image->getId() === $imageId) {
                return $image;
            }
        }

        return null;
    }

    /**
     * @return Collection<int, ProductImage>
     */
    public function getImages(): Collection
    {
        return $this->images;
    }

    public function getPrimaryImage(): ?ProductImage
    {
        $image = $this->images->first();

        return false === $image ? null : $image;
    }

    private function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    private static function guardCategory(Category $category): void
    {
        if (!$category->isActive()) {
            throw new DomainException('Нельзя привязать товар к отключённой категории.');
        }

        if ($category->hasChildren()) {
            throw new DomainException('Товар можно привязать только к категории без подкатегорий.');
        }
    }

    private static function guardPrice(Money $price): void
    {
        if (self::CURRENCY !== $price->currency()) {
            throw new DomainException(sprintf('Цена товара должна быть в %s.', self::CURRENCY));
        }

        if ($price->isZero() || $price->isNegative()) {
            throw new DomainException('Цена должна быть больше нуля.');
        }

        if ($price->amount() > self::MAX_PRICE_AMOUNT) {
            throw new DomainException('Цена слишком большая.');
        }
    }

    private static function normalizeName(string $name): string
    {
        $name = trim($name);

        if ('' === $name) {
            throw new DomainException('Название товара не может быть пустым.');
        }

        if (mb_strlen($name) > self::NAME_MAX_LENGTH) {
            $message = sprintf(
                'Название товара не может быть длиннее %d символов.',
                self::NAME_MAX_LENGTH,
            );

            throw new DomainException($message);
        }

        return $name;
    }

    private static function normalizeDescription(?string $description): ?string
    {
        if (null === $description) {
            return null;
        }

        $description = trim($description);

        if ('' === $description) {
            return null;
        }

        if (mb_strlen($description) > self::DESCRIPTION_MAX_LENGTH) {
            $message = sprintf(
                'Описание не может быть длиннее %d символов.',
                self::DESCRIPTION_MAX_LENGTH,
            );

            throw new DomainException($message);
        }

        return $description;
    }
}
