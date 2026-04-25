<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Product;

interface ProductLookupInterface
{
    public function findOneByExternalCode(string $externalCode): ?Product;
}
