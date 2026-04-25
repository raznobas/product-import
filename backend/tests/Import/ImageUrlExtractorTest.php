<?php

declare(strict_types=1);

namespace App\Tests\Import;

use App\Service\Import\Image\ImageUrlExtractor;
use PHPUnit\Framework\TestCase;

final class ImageUrlExtractorTest extends TestCase
{
    public function testExtractsUrlsFromPhotoFieldWithDifferentDelimiters(): void
    {
        $extractor = new ImageUrlExtractor();
        $urls = $extractor->extractFromAdditionalFields([
            'Ссылки на фото' => "https://a.com/1.jpg, https://a.com/2.jpg\nhttps://a.com/3.jpg;http://a.com/4.jpg",
            'Color' => 'Black',
        ]);

        self::assertCount(4, $urls);
        self::assertSame('https://a.com/1.jpg', $urls[0]);
        self::assertSame('http://a.com/4.jpg', $urls[3]);
    }

    public function testSkipsInvalidAndUnsupportedLinks(): void
    {
        $extractor = new ImageUrlExtractor();
        $urls = $extractor->extractFromAdditionalFields([
            'photo links' => 'not-url, ftp://server/file.jpg, https://a.com/good.jpg, https://a.com/good.jpg',
        ]);

        self::assertCount(1, $urls);
        self::assertSame('https://a.com/good.jpg', $urls[0]);
    }
}
