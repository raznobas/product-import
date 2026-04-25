<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Product;

interface ProductReadRepositoryInterface
{
    /**
     * @return list<Product>
     */
    public function findCatalogList(int $limit = 100): array;

    public function findCatalogDetailById(int $id): ?Product;
}
