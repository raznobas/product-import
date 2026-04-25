<?php

declare(strict_types=1);

namespace App\Dto\Catalog;

use App\Entity\Product;

final class ProductListItemDto
{
    public function __construct(
        private readonly int $id,
        private readonly string $externalCode,
        private readonly string $name,
        private readonly string $price,
        private readonly string $discount,
        private readonly ?string $thumbnail,
    ) {
    }

    public static function fromEntity(Product $product): self
    {
        $thumbnail = null;
        foreach ($product->getImages() as $image) {
            $thumbnail = $image->getPath();
            break;
        }

        return new self(
            (int) $product->getId(),
            $product->getExternalCode(),
            $product->getName(),
            $product->getPrice(),
            $product->getDiscount(),
            $thumbnail
        );
    }

    /**
     * @return array{
     *   id:int,
     *   externalCode:string,
     *   name:string,
     *   price:string,
     *   discount:string,
     *   thumbnail:?string
     * }
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'externalCode' => $this->externalCode,
            'name' => $this->name,
            'price' => $this->price,
            'discount' => $this->discount,
            'thumbnail' => $this->thumbnail,
        ];
    }
}
