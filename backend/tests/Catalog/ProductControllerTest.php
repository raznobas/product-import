<?php

declare(strict_types=1);

namespace App\Tests\Catalog;

use App\Controller\ProductController;
use App\Entity\Product;
use App\Entity\ProductAttribute;
use App\Entity\ProductImage;
use App\Repository\ProductReadRepositoryInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class ProductControllerTest extends TestCase
{
    public function testListReturnsCompactCatalogPayload(): void
    {
        $product = (new Product())
            ->setExternalCode('EXT-001')
            ->setName('Catalog Item')
            ->setPrice('1990.00')
            ->setDiscount('15.50');
        $this->forceEntityId($product, 42);
        $image = (new ProductImage())
            ->setSourceUrl('https://example.com/a.jpg')
            ->setPath('uploads/products/EXT-001/a.jpg');
        $product->addImage($image);

        $repo = new class($product) implements ProductReadRepositoryInterface {
            public function __construct(private readonly Product $product)
            {
            }

            public function findCatalogList(int $limit = 100): array
            {
                return [$this->product];
            }

            public function findCatalogDetailById(int $id): ?Product
            {
                return null;
            }
        };

        $controller = new ProductController($repo);
        $response = $controller->list(new Request());
        $payload = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(42, $payload[0]['id']);
        self::assertSame('EXT-001', $payload[0]['externalCode']);
        self::assertArrayHasKey('thumbnail', $payload[0]);
    }

    public function testDetailReturnsNestedAttributesAndImages(): void
    {
        $product = (new Product())
            ->setExternalCode('EXT-002')
            ->setName('Detailed Item')
            ->setDescription('Desc')
            ->setPrice('2500.00')
            ->setDiscount('20.00');
        $this->forceEntityId($product, 7);

        $attr = (new ProductAttribute())
            ->setName('Color')
            ->setValue('Blue');
        $product->addAttribute($attr);

        $img = (new ProductImage())
            ->setSourceUrl('https://example.com/x.jpg')
            ->setPath('uploads/products/EXT-002/x.jpg');
        $product->addImage($img);

        $repo = new class($product) implements ProductReadRepositoryInterface {
            public function __construct(private readonly Product $product)
            {
            }

            public function findCatalogList(int $limit = 100): array
            {
                return [];
            }

            public function findCatalogDetailById(int $id): ?Product
            {
                return $id === 7 ? $this->product : null;
            }
        };

        $controller = new ProductController($repo);
        $response = $controller->detail(7);
        $payload = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('EXT-002', $payload['externalCode']);
        self::assertSame('Color', $payload['attributes'][0]['name']);
        self::assertSame('https://example.com/x.jpg', $payload['images'][0]['sourceUrl']);
    }

    public function testDetailNotFoundReturnsNormalizedEnvelope(): void
    {
        $repo = new class() implements ProductReadRepositoryInterface {
            public function findCatalogList(int $limit = 100): array
            {
                return [];
            }

            public function findCatalogDetailById(int $id): ?Product
            {
                return null;
            }
        };

        $controller = new ProductController($repo);
        $response = $controller->detail(9999);
        $payload = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(404, $response->getStatusCode());
        self::assertSame('PRODUCT_NOT_FOUND', $payload['code']);
        self::assertArrayHasKey('details', $payload);
    }

    public function testListSanitizesLimitToSafeRange(): void
    {
        $holder = new class() {
            public ?int $capturedLimit = null;
        };
        $repo = new class($holder) implements ProductReadRepositoryInterface {
            public function __construct(private readonly object $holder)
            {
            }

            public function findCatalogList(int $limit = 100): array
            {
                $this->holder->capturedLimit = $limit;

                return [];
            }

            public function findCatalogDetailById(int $id): ?Product
            {
                return null;
            }
        };

        $controller = new ProductController($repo);

        $responseTooHigh = $controller->list(new Request(['limit' => '9999']));
        self::assertSame(200, $responseTooHigh->getStatusCode());
        self::assertSame(100, $holder->capturedLimit);

        $responseInvalid = $controller->list(new Request(['limit' => '-3']));
        self::assertSame(200, $responseInvalid->getStatusCode());
        self::assertSame(100, $holder->capturedLimit);

        $responseOk = $controller->list(new Request(['limit' => '25']));
        self::assertSame(200, $responseOk->getStatusCode());
        self::assertSame(25, $holder->capturedLimit);
    }

    private function forceEntityId(Product $product, int $id): void
    {
        $reflection = new \ReflectionObject($product);
        $property = $reflection->getProperty('id');
        $property->setAccessible(true);
        $property->setValue($product, $id);
    }
}
