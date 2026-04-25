<?php

declare(strict_types=1);

namespace App\Dto\Catalog;

use App\Entity\ProductAttribute;

final class ProductAttributeDto
{
    public function __construct(
        private readonly string $name,
        private readonly string $value,
    ) {
    }

    public static function fromEntity(ProductAttribute $attribute): self
    {
        return new self($attribute->getName(), $attribute->getValue());
    }

    /**
     * @return array{name:string,value:string}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'value' => $this->value,
        ];
    }
}
