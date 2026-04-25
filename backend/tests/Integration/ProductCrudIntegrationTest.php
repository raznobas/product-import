<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Entity\Product;
use App\Entity\ProductAttribute;
use App\Entity\ProductImage;
use App\Repository\ProductLookupInterface;
use App\Service\Import\DiscountCalculator;
use App\Service\Import\Image\ImageDownloadClientInterface;
use App\Service\Import\Image\ImageIngestionService;
use App\Service\Import\Image\ImageStorageInterface;
use App\Service\Import\Image\ImageUrlExtractor;
use App\Service\Import\ImportRowDto;
use App\Service\Import\ProductImportService;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\TestCase;

final class ProductCrudIntegrationTest extends TestCase
{
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('pdo_sqlite is required for Doctrine CRUD integration tests.');
        }

        $config = ORMSetup::createAttributeMetadataConfig(
            [dirname(__DIR__, 2) . '/src/Entity'],
            true
        );
        $config->setProxyDir(sys_get_temp_dir());
        $config->setProxyNamespace('DoctrineTestProxies');
        $connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ], $config);

        $this->entityManager = new EntityManager($connection, $config);

        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        (new SchemaTool($this->entityManager))->createSchema($metadata);
    }

    public function testProductAttributeAndImageCrudLifecycle(): void
    {
        $product = (new Product())
            ->setExternalCode('CRUD-001')
            ->setName('CRUD Product')
            ->setDescription('Created by integration test')
            ->setPrice('100.00')
            ->setDiscount('10.00');
        $product->addAttribute((new ProductAttribute())->setName('Color')->setValue('Black'));
        $product->addImage(
            (new ProductImage())
                ->setSourceUrl('https://example.com/crud.jpg')
                ->setPath('/uploads/products/CRUD-001/crud.jpg')
        );

        $this->entityManager->persist($product);
        $this->entityManager->flush();
        $id = (int) $product->getId();
        self::assertGreaterThan(0, $id);

        $this->entityManager->clear();

        $created = $this->entityManager->find(Product::class, $id);
        self::assertInstanceOf(Product::class, $created);
        self::assertSame('CRUD-001', $created->getExternalCode());
        self::assertCount(1, $created->getAttributes());
        self::assertCount(1, $created->getImages());

        $created
            ->setName('CRUD Product Updated')
            ->clearAttributes()
            ->clearImages();
        $created->addAttribute((new ProductAttribute())->setName('Size')->setValue('L'));
        $this->entityManager->flush();
        $this->entityManager->clear();

        $updated = $this->entityManager->find(Product::class, $id);
        self::assertInstanceOf(Product::class, $updated);
        self::assertSame('CRUD Product Updated', $updated->getName());
        self::assertCount(1, $updated->getAttributes());
        self::assertSame('Size', $updated->getAttributes()->first()->getName());
        self::assertCount(0, $updated->getImages());

        $this->entityManager->remove($updated);
        $this->entityManager->flush();
        $this->entityManager->clear();

        self::assertNull($this->entityManager->find(Product::class, $id));
    }

    public function testExternalCodeUniqueConstraintIsEnforced(): void
    {
        $first = (new Product())
            ->setExternalCode('DUP-001')
            ->setName('First')
            ->setPrice('100.00')
            ->setDiscount('0.00');
        $second = (new Product())
            ->setExternalCode('DUP-001')
            ->setName('Second')
            ->setPrice('200.00')
            ->setDiscount('0.00');

        $this->entityManager->persist($first);
        $this->entityManager->persist($second);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->entityManager->flush();
    }

    public function testProductImportCanReplaceAttributesAndImagesIdempotently(): void
    {
        $lookup = new class($this->entityManager) implements ProductLookupInterface {
            public function __construct(private readonly EntityManagerInterface $entityManager)
            {
            }

            public function findOneByExternalCode(string $externalCode): ?Product
            {
                return $this->entityManager
                    ->createQuery('SELECT p FROM App\Entity\Product p WHERE p.externalCode = :externalCode')
                    ->setParameter('externalCode', $externalCode)
                    ->getOneOrNullResult();
            }
        };
        $ingestion = new ImageIngestionService(
            new class() implements ImageDownloadClientInterface {
                public function download(string $url, int $timeoutSeconds = 5): string
                {
                    return 'binary';
                }
            },
            new class() implements ImageStorageInterface {
                public function store(string $externalCode, string $sourceUrl, string $binary): string
                {
                    return '/uploads/products/' . $externalCode . '/' . sha1($sourceUrl) . '.jpg';
                }
            }
        );
        $service = new ProductImportService(
            $lookup,
            new DiscountCalculator(),
            new ImageUrlExtractor(),
            $ingestion,
            $this->entityManager
        );

        $first = $service->import([
            new ImportRowDto(2, 'IMP-001', 'Imported Product', 'Desc', '100', '70', [
                'Size' => 'M',
                'photo links' => 'https://example.com/a.jpg',
            ]),
        ])->toArray();
        self::assertSame(1, $first['inserted']);

        $second = $service->import([
            new ImportRowDto(2, 'IMP-001', 'Imported Product Updated', 'Desc 2', '120', '90', [
                'Size' => 'L',
                'photo links' => 'https://example.com/a.jpg',
            ]),
        ])->toArray();
        self::assertSame(0, $second['inserted']);
        self::assertSame(1, $second['updated']);

        $this->entityManager->clear();
        $product = $this->entityManager
            ->createQuery('SELECT p FROM App\Entity\Product p WHERE p.externalCode = :externalCode')
            ->setParameter('externalCode', 'IMP-001')
            ->getOneOrNullResult();

        self::assertInstanceOf(Product::class, $product);
        self::assertSame('Imported Product Updated', $product->getName());
        self::assertCount(1, $product->getAttributes());
        self::assertSame('L', $product->getAttributes()->first()->getValue());
        self::assertCount(1, $product->getImages());
    }
}
