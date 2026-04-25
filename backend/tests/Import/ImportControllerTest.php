<?php

declare(strict_types=1);

namespace App\Tests\Import;

use App\Controller\ImportController;
use App\Dto\Import\ImportIssueDto;
use App\Dto\Import\ImportSummaryDto;
use App\Exception\ImportParseException;
use App\Service\Import\ImportRowDto;
use App\Service\Import\ProductImportServiceInterface;
use App\Service\Import\XlsxParserInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;

final class ImportControllerTest extends TestCase
{
    public function testSuccessfulImportReturnsSummaryPayload(): void
    {
        $parser = new class() implements XlsxParserInterface {
            public function parse(UploadedFile $file): array
            {
                return [new ImportRowDto(2, 'EXT-1', 'N', 'D', '100', '80')];
            }
        };

        $service = new class() implements ProductImportServiceInterface {
            public function import(array $rows): ImportSummaryDto
            {
                return new ImportSummaryDto(1, 0, 0, []);
            }
        };

        $controller = new ImportController($parser, $service);
        $request = new Request([], [], [], [], [
            'file' => $this->createUploadedXlsx(),
        ]);

        $response = $controller($request);
        $payload = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(1, $payload['inserted']);
        self::assertArrayHasKey('issues', $payload);
    }

    public function testSuccessfulImportCanContainWarnings(): void
    {
        $parser = new class() implements XlsxParserInterface {
            public function parse(UploadedFile $file): array
            {
                return [new ImportRowDto(2, 'EXT-1', 'N', 'D', '100', '80')];
            }
        };
        $service = new class() implements ProductImportServiceInterface {
            public function import(array $rows): ImportSummaryDto
            {
                return new ImportSummaryDto(1, 0, 0, [
                    new ImportIssueDto(2, 'IMAGE_DOWNLOAD_FAILED', 'Image failed', 'warning'),
                ]);
            }
        };

        $controller = new ImportController($parser, $service);
        $request = new Request([], [], [], [], [
            'file' => $this->createUploadedXlsx(),
        ]);

        $response = $controller($request);
        $payload = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('warning', $payload['issues'][0]['severity']);
        self::assertSame('IMAGE_DOWNLOAD_FAILED', $payload['issues'][0]['code']);
    }

    public function testMissingFileReturnsValidationErrorEnvelope(): void
    {
        $parser = new class() implements XlsxParserInterface {
            public function parse(UploadedFile $file): array
            {
                return [];
            }
        };
        $service = new class() implements ProductImportServiceInterface {
            public function import(array $rows): ImportSummaryDto
            {
                return new ImportSummaryDto(0, 0, 0, []);
            }
        };

        $controller = new ImportController($parser, $service);
        $request = new Request();
        $response = $controller($request);
        $payload = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(422, $response->getStatusCode());
        self::assertSame('FILE_REQUIRED_OR_INVALID', $payload['code']);
        self::assertArrayHasKey('details', $payload);
    }

    public function testParserFailureReturnsNormalizedParseError(): void
    {
        $parser = new class() implements XlsxParserInterface {
            public function parse(UploadedFile $file): array
            {
                throw new ImportParseException('Missing required headers', 'REQUIRED_HEADERS_MISSING');
            }
        };
        $service = new class() implements ProductImportServiceInterface {
            public function import(array $rows): ImportSummaryDto
            {
                return new ImportSummaryDto(0, 0, 0, []);
            }
        };

        $controller = new ImportController($parser, $service);
        $request = new Request([], [], [], [], [
            'file' => $this->createUploadedXlsx(),
        ]);
        $response = $controller($request);
        $payload = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame('REQUIRED_HEADERS_MISSING', $payload['code']);
        self::assertArrayHasKey('message', $payload);
    }

    public function testUnsupportedExtensionReturnsValidationEnvelope(): void
    {
        $parser = new class() implements XlsxParserInterface {
            public function parse(UploadedFile $file): array
            {
                return [];
            }
        };
        $service = new class() implements ProductImportServiceInterface {
            public function import(array $rows): ImportSummaryDto
            {
                return new ImportSummaryDto(0, 0, 0, []);
            }
        };

        $controller = new ImportController($parser, $service);
        $request = new Request([], [], [], [], [
            'file' => $this->createUploadedFile('import.csv'),
        ]);

        $response = $controller($request);
        $payload = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(422, $response->getStatusCode());
        self::assertSame('FILE_EXTENSION_NOT_SUPPORTED', $payload['code']);
        self::assertSame('csv', $payload['details']['extension']);
    }

    public function testUnexpectedFailureReturnsInternalErrorEnvelope(): void
    {
        $parser = new class() implements XlsxParserInterface {
            public function parse(UploadedFile $file): array
            {
                return [new ImportRowDto(2, 'EXT-1', 'N', 'D', '100', '80')];
            }
        };
        $service = new class() implements ProductImportServiceInterface {
            public function import(array $rows): ImportSummaryDto
            {
                throw new \RuntimeException('db timeout');
            }
        };

        $controller = new ImportController($parser, $service);
        $request = new Request([], [], [], [], [
            'file' => $this->createUploadedXlsx(),
        ]);

        $response = $controller($request);
        $payload = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('IMPORT_INTERNAL_ERROR', $payload['code']);
        self::assertSame('RuntimeException', $payload['details']['exception']);
        self::assertSame('db timeout', $payload['details']['message']);
    }

    private function createUploadedXlsx(): UploadedFile
    {
        return $this->createUploadedFile('import.xlsx');
    }

    private function createUploadedFile(string $name): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upload-');
        if ($path === false) {
            throw new \RuntimeException('Could not create temp file.');
        }

        file_put_contents($path, 'stub');

        return new UploadedFile($path, $name, null, null, true);
    }
}
