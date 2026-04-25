<?php

declare(strict_types=1);

namespace App\Dto\Catalog;

use App\Entity\ProductImage;

final class ProductImageDto
{
    public function __construct(
        private readonly string $sourceUrl,
        private readonly string $path,
    ) {
    }

    public static function fromEntity(ProductImage $image): self
    {
        return new self($image->getSourceUrl(), $image->getPath());
    }

    /**
     * @return array{sourceUrl:string,path:string}
     */
    public function toArray(): array
    {
        return [
            'sourceUrl' => $this->sourceUrl,
            'path' => $this->path,
        ];
    }
}
