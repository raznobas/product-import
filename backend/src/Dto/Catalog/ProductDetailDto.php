<?php

declare(strict_types=1);

namespace App\Dto\Catalog;

use App\Entity\Product;

final class ProductDetailDto
{
    /**
     * @param list<ProductAttributeDto> $attributes
     * @param list<ProductImageDto> $images
     */
    public function __construct(
        private readonly int $id,
        private readonly string $externalCode,
        private readonly string $name,
        private readonly ?string $description,
        private readonly string $price,
        private readonly string $discount,
        private readonly array $attributes,
        private readonly array $images,
    ) {
    }

    public static function fromEntity(Product $product): self
    {
        $attributes = [];
        foreach ($product->getAttributes() as $attribute) {
            $attributes[] = ProductAttributeDto::fromEntity($attribute);
        }

        $images = [];
        foreach ($product->getImages() as $image) {
            $images[] = ProductImageDto::fromEntity($image);
        }

        return new self(
            (int) $product->getId(),
            $product->getExternalCode(),
            $product->getName(),
            $product->getDescription(),
            $product->getPrice(),
            $product->getDiscount(),
            $attributes,
            $images
        );
    }

    /**
     * @return array{
     *   id:int,
     *   externalCode:string,
     *   name:string,
     *   description:?string,
     *   price:string,
     *   discount:string,
     *   attributes:list<array{name:string,value:string}>,
     *   images:list<array{sourceUrl:string,path:string}>
     * }
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'externalCode' => $this->externalCode,
            'name' => $this->name,
            'description' => $this->description,
            'price' => $this->price,
            'discount' => $this->discount,
            'attributes' => array_map(
                static fn (ProductAttributeDto $item): array => $item->toArray(),
                $this->attributes
            ),
            'images' => array_map(
                static fn (ProductImageDto $item): array => $item->toArray(),
                $this->images
            ),
        ];
    }
}
