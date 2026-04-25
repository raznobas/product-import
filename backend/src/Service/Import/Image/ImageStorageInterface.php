<?php

declare(strict_types=1);

namespace App\Service\Import\Image;

interface ImageStorageInterface
{
    public function store(string $externalCode, string $sourceUrl, string $binary): string;
}
