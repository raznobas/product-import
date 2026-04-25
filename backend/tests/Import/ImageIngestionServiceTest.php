<?php

declare(strict_types=1);

namespace App\Tests\Import;

use App\Service\Import\Image\ImageDownloadClientInterface;
use App\Service\Import\Image\ImageIngestionService;
use App\Service\Import\Image\ImageStorageInterface;
use PHPUnit\Framework\TestCase;

final class ImageIngestionServiceTest extends TestCase
{
    public function testReturnsWarningForInvalidUrl(): void
    {
        $download = new class() implements ImageDownloadClientInterface {
            public function download(string $url, int $timeoutSeconds = 5): string
            {
                return 'binary';
            }
        };
        $storage = new class() implements ImageStorageInterface {
            public function store(string $externalCode, string $sourceUrl, string $binary): string
            {
                return 'uploads/products/' . $externalCode . '/x.jpg';
            }
        };

        $service = new ImageIngestionService($download, $storage);
        $result = $service->ingest('EXT-001', 2, 'bad-url');

        self::assertNull($result->getStoredPath());
        self::assertNotNull($result->getIssue());
        self::assertSame('IMAGE_URL_INVALID', $result->getIssue()?->toArray()['code']);
    }

    public function testRetriesAndReturnsWarningWhenDownloadAlwaysFails(): void
    {
        $download = new class() implements ImageDownloadClientInterface {
            public int $calls = 0;

            public function download(string $url, int $timeoutSeconds = 5): string
            {
                $this->calls++;
                throw new \RuntimeException('timeout');
            }
        };
        $storage = new class() implements ImageStorageInterface {
            public function store(string $externalCode, string $sourceUrl, string $binary): string
            {
                return 'uploads/products/' . $externalCode . '/x.jpg';
            }
        };

        $service = new ImageIngestionService($download, $storage);
        $result = $service->ingest('EXT-001', 3, 'https://example.com/a.jpg');

        self::assertNull($result->getStoredPath());
        self::assertNotNull($result->getIssue());
        self::assertSame('warning', $result->getIssue()?->toArray()['severity']);
        self::assertSame(2, $download->calls);
    }
}
