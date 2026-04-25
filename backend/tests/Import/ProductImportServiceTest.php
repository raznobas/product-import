<?php

declare(strict_types=1);

namespace App\Tests\Import;

use App\Entity\Product;
use App\Repository\ProductLookupInterface;
use App\Service\Import\DiscountCalculator;
use App\Service\Import\ImportRowDto;
use App\Service\Import\Image\ImageDownloadClientInterface;
use App\Service\Import\Image\ImageIngestionService;
use App\Service\Import\Image\ImageUrlExtractor;
use App\Service\Import\Image\ImageStorageInterface;
use App\Service\Import\ProductImportService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

final class ProductImportServiceTest extends TestCase
{
    public function testImportIsIdempotentByExternalCodeAndPersistsAttributes(): void
    {
        $fixtureRows = require __DIR__ . '/../fixtures/import_rows.php';
        $productsByCode = [];
        $productLookup = $this->createMock(ProductLookupInterface::class);
        $productLookup
            ->method('findOneByExternalCode')
            ->willReturnCallback(static function (string $externalCode) use (&$productsByCode): ?Product {
                return $productsByCode[$externalCode] ?? null;
            });

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager
            ->method('persist')
            ->willReturnCallback(static function (object $entity) use (&$productsByCode): void {
                if ($entity instanceof Product) {
                    $productsByCode[$entity->getExternalCode()] = $entity;
                }
            });
        $entityManager
            ->method('wrapInTransaction')
            ->willReturnCallback(static fn (callable $func) => $func());

        $extractor = new ImageUrlExtractor();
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
                    return 'uploads/products/' . $externalCode . '/image.jpg';
                }
            }
        );

        $service = new ProductImportService(
            $productLookup,
            new DiscountCalculator(),
            $extractor,
            $ingestion,
            $entityManager
        );

        $rowsFirst = [
            new ImportRowDto(
                2,
                $fixtureRows['seed_valid']['external_code'],
                $fixtureRows['seed_valid']['name'],
                $fixtureRows['seed_valid']['description'],
                $fixtureRows['seed_valid']['price'],
                $fixtureRows['seed_valid']['purchase_price'],
                $fixtureRows['seed_valid']['additional_fields'],
            ),
        ];
        $summaryFirst = $service->import($rowsFirst)->toArray();
        self::assertSame(1, $summaryFirst['inserted']);
        self::assertSame(0, $summaryFirst['updated']);

        $rowsSecond = [
            new ImportRowDto(2, 'EXT-001', 'Product One Updated', 'Desc 2', '1200', '900', ['Color' => 'Blue']),
        ];
        $summarySecond = $service->import($rowsSecond)->toArray();
        self::assertSame(0, $summarySecond['inserted']);
        self::assertSame(1, $summarySecond['updated']);
        self::assertCount(1, $productsByCode);

        $product = $productsByCode['EXT-001'];
        self::assertSame('Product One Updated', $product->getName());
        self::assertSame('25.00', $product->getDiscount());
        self::assertCount(1, $product->getAttributes());
    }

    public function testInvalidPriceSkipsRowAndReturnsIssue(): void
    {
        $productLookup = $this->createMock(ProductLookupInterface::class);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager
            ->method('wrapInTransaction')
            ->willReturnCallback(static fn (callable $func) => $func());

        $extractor = new ImageUrlExtractor();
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
                    return 'uploads/products/' . $externalCode . '/image.jpg';
                }
            }
        );

        $service = new ProductImportService(
            $productLookup,
            new DiscountCalculator(),
            $extractor,
            $ingestion,
            $entityManager
        );

        $rows = [
            new ImportRowDto(2, 'EXT-001', 'Product One', 'Desc', '0', '100', []),
        ];
        $summary = $service->import($rows)->toArray();

        self::assertSame(1, $summary['skipped']);
        self::assertSame('ROW_INVALID_PRICE', $summary['issues'][0]['code']);
    }

    public function testMissingRequiredFieldsSkipsRowWithErrorIssue(): void
    {
        $productLookup = $this->createMock(ProductLookupInterface::class);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager
            ->method('wrapInTransaction')
            ->willReturnCallback(static fn (callable $func) => $func());

        $service = new ProductImportService(
            $productLookup,
            new DiscountCalculator(),
            new ImageUrlExtractor(),
            new ImageIngestionService(
                new class() implements ImageDownloadClientInterface {
                    public function download(string $url, int $timeoutSeconds = 5): string
                    {
                        return 'binary';
                    }
                },
                new class() implements ImageStorageInterface {
                    public function store(string $externalCode, string $sourceUrl, string $binary): string
                    {
                        return 'uploads/products/' . $externalCode . '/image.jpg';
                    }
                }
            ),
            $entityManager
        );

        $rows = [
            new ImportRowDto(10, '', 'Name Missing Code', 'Desc', '100', '80'),
            new ImportRowDto(11, 'EXT-MISSING-NAME', '', 'Desc', '100', '80'),
        ];
        $summary = $service->import($rows)->toArray();

        self::assertSame(2, $summary['skipped']);
        self::assertSame('ROW_REQUIRED_FIELDS_MISSING', $summary['issues'][0]['code']);
        self::assertSame('ROW_REQUIRED_FIELDS_MISSING', $summary['issues'][1]['code']);
    }

    public function testUnsupportedImageUrlIsIgnoredAndNoImagePersists(): void
    {
        $productsByCode = [];
        $productLookup = $this->createMock(ProductLookupInterface::class);
        $productLookup
            ->method('findOneByExternalCode')
            ->willReturnCallback(static function (string $externalCode) use (&$productsByCode): ?Product {
                return $productsByCode[$externalCode] ?? null;
            });

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager
            ->method('persist')
            ->willReturnCallback(static function (object $entity) use (&$productsByCode): void {
                if ($entity instanceof Product) {
                    $productsByCode[$entity->getExternalCode()] = $entity;
                }
            });
        $entityManager
            ->method('wrapInTransaction')
            ->willReturnCallback(static fn (callable $func) => $func());

        $service = new ProductImportService(
            $productLookup,
            new DiscountCalculator(),
            new ImageUrlExtractor(),
            new ImageIngestionService(
                new class() implements ImageDownloadClientInterface {
                    public function download(string $url, int $timeoutSeconds = 5): string
                    {
                        throw new \RuntimeException('network disabled');
                    }
                },
                new class() implements ImageStorageInterface {
                    public function store(string $externalCode, string $sourceUrl, string $binary): string
                    {
                        return 'uploads/products/' . $externalCode . '/image.jpg';
                    }
                }
            ),
            $entityManager
        );

        $rows = [
            new ImportRowDto(5, 'EXT-IMG', 'Image Product', 'Desc', '100', '80', [
                'photo links' => 'not-a-url',
            ]),
        ];
        $summary = $service->import($rows)->toArray();

        self::assertSame(1, $summary['inserted']);
        self::assertSame(0, $summary['updated']);
        self::assertCount(0, $summary['issues'], 'Extractor should ignore unsupported URLs.');
        self::assertArrayHasKey('EXT-IMG', $productsByCode);
        self::assertCount(0, $productsByCode['EXT-IMG']->getImages());
    }
}
