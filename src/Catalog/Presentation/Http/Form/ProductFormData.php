<?php

declare(strict_types=1);

namespace App\Catalog\Presentation\Http\Form;

use App\Catalog\Domain\Model\Category;
use App\Catalog\Domain\Model\Product;
use App\Seller\Domain\Model\Shop;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class ProductFormData
{
    public ?Shop $shop = null;

    public ?Category $category = null;

    public string $name = '';

    public string $sku = '';

    public string $price = '';

    public ?string $description = null;

    /** @var list<UploadedFile> */
    public array $images = [];

    public static function fromProduct(Product $product, Shop $shop): self
    {
        $data = new self();
        $data->shop = $shop;
        $data->category = $product->getCategory();
        $data->name = $product->getName();
        $data->sku = $product->getSku();
        $data->price = $product->getPriceDecimal();
        $data->description = $product->getDescription();

        return $data;
    }
}
