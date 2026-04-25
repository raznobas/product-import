<?php

declare(strict_types=1);

namespace App\Service\Import;

final class ImportRowDto
{
    /**
     * @param array<string, string> $additionalFields
     */
    public function __construct(
        private readonly int $rowNumber,
        private readonly string $externalCode,
        private readonly string $name,
        private readonly string $description,
        private readonly string $price,
        private readonly string $purchasePrice,
        private readonly array $additionalFields = [],
    ) {
    }

    public function getRowNumber(): int
    {
        return $this->rowNumber;
    }

    public function getExternalCode(): string
    {
        return $this->externalCode;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getPrice(): string
    {
        return $this->price;
    }

    public function getPurchasePrice(): string
    {
        return $this->purchasePrice;
    }

    /**
     * @return array<string, string>
     */
    public function getAdditionalFields(): array
    {
        return $this->additionalFields;
    }
}
