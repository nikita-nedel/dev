<?php

declare(strict_types=1);

namespace App\Catalog\Application\Command\PublishProduct;

use App\Catalog\Domain\Model\Product;
use App\Shared\Domain\ValueObject\Actor;

final readonly class PublishProduct
{
    public function __construct(
        public Product $product,
        public Actor $actor,
    ) {
    }
}
