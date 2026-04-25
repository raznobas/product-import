<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Product>
 */
final class ProductRepository extends ServiceEntityRepository
    implements ProductLookupInterface, ProductReadRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    public function findOneByExternalCode(string $externalCode): ?Product
    {
        return $this->findOneBy(['externalCode' => $externalCode]);
    }

    /**
     * @return list<Product>
     */
    public function findCatalogList(int $limit = 100): array
    {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.images', 'i')
            ->addSelect('i')
            ->orderBy('p.id', 'DESC')
            ->setMaxResults($limit);

        /** @var list<Product> $result */
        $result = $qb->getQuery()->getResult();

        return $result;
    }

    public function findCatalogDetailById(int $id): ?Product
    {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.attributes', 'a')
            ->addSelect('a')
            ->leftJoin('p.images', 'i')
            ->addSelect('i')
            ->andWhere('p.id = :id')
            ->setParameter('id', $id);

        /** @var Product|null $product */
        $product = $qb->getQuery()->getOneOrNullResult();

        return $product;
    }
}
