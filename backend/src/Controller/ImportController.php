<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\ImportParseException;
use App\Exception\ImportValidationException;
use App\Service\Import\ProductImportServiceInterface;
use App\Service\Import\XlsxParserInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ImportController
{
    public function __construct(
        private readonly XlsxParserInterface $parser,
        private readonly ProductImportServiceInterface $productImportService,
    ) {
    }

    #[OA\Post(
        path: '/api/import',
        summary: 'Upload XLSX and import products',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ['file'],
                    properties: [new OA\Property(property: 'file', type: 'string', format: 'binary')]
                )
            )
        ),
        tags: ['Import'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Import summary',
                content: new OA\JsonContent(
                    required: ['inserted', 'updated', 'skipped', 'issues'],
                    properties: [
                        new OA\Property(property: 'inserted', type: 'integer', example: 3),
                        new OA\Property(property: 'updated', type: 'integer', example: 2),
                        new OA\Property(property: 'skipped', type: 'integer', example: 1),
                        new OA\Property(
                            property: 'issues',
                            type: 'array',
                            items: new OA\Items(
                                required: ['row', 'code', 'message', 'severity'],
                                properties: [
                                    new OA\Property(property: 'row', type: 'integer', example: 11),
                                    new OA\Property(property: 'code', type: 'string', example: 'IMAGE_DOWNLOAD_FAILED'),
                                    new OA\Property(property: 'message', type: 'string', example: 'Image download timed out'),
                                    new OA\Property(property: 'severity', type: 'string', example: 'warning'),
                                ]
                            )
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error',
                content: new OA\JsonContent(
                    required: ['code', 'message', 'details'],
                    properties: [
                        new OA\Property(property: 'code', type: 'string', example: 'FILE_REQUIRED_OR_INVALID'),
                        new OA\Property(property: 'message', type: 'string', example: 'Valid XLSX file is required.'),
                        new OA\Property(property: 'details', type: 'object')
                    ]
                )
            ),
            new OA\Response(
                response: 400,
                description: 'Parse error',
                content: new OA\JsonContent(
                    required: ['code', 'message', 'details'],
                    properties: [
                        new OA\Property(property: 'code', type: 'string', example: 'REQUIRED_HEADERS_MISSING'),
                        new OA\Property(property: 'message', type: 'string', example: 'Missing required headers'),
                        new OA\Property(property: 'details', type: 'object')
                    ]
                )
            ),
            new OA\Response(
                response: 500,
                description: 'Internal error',
                content: new OA\JsonContent(
                    required: ['code', 'message', 'details'],
                    properties: [
                        new OA\Property(property: 'code', type: 'string', example: 'IMPORT_INTERNAL_ERROR'),
                        new OA\Property(property: 'message', type: 'string', example: 'Import failed due to an internal error.'),
                        new OA\Property(property: 'details', type: 'array', items: new OA\Items(type: 'string'))
                    ]
                )
            ),
        ]
    )]
    #[Route('/api/import', name: 'api_import_products', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        try {
            $file = $request->files->get('file');
            if (!$file instanceof UploadedFile || !$file->isValid()) {
                throw new ImportValidationException(
                    'Valid XLSX file is required.',
                    'FILE_REQUIRED_OR_INVALID'
                );
            }

            $extension = strtolower($file->getClientOriginalExtension());
            if ($extension !== 'xlsx') {
                throw new ImportValidationException(
                    'Only XLSX files are supported.',
                    'FILE_EXTENSION_NOT_SUPPORTED',
                    ['extension' => $extension]
                );
            }

            $rows = $this->parser->parse($file);
            $summary = $this->productImportService->import($rows);

            return new JsonResponse($summary->toArray(), JsonResponse::HTTP_OK);
        } catch (ImportValidationException $e) {
            return new JsonResponse([
                'code' => $e->getErrorCode(),
                'message' => $e->getMessage(),
                'details' => $e->getDetails(),
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        } catch (ImportParseException $e) {
            return new JsonResponse([
                'code' => $e->getErrorCode(),
                'message' => $e->getMessage(),
                'details' => $e->getDetails(),
            ], JsonResponse::HTTP_BAD_REQUEST);
        } catch (\Throwable $e) {
            error_log(sprintf('Import failed: %s: %s', $e::class, $e->getMessage()));
            $details = [];
            if ((string) ($_SERVER['APP_DEBUG'] ?? $_ENV['APP_DEBUG'] ?? '') === '1') {
                $details = [
                    'exception' => $e::class,
                    'message' => $e->getMessage(),
                ];
            }

            return new JsonResponse([
                'code' => 'IMPORT_INTERNAL_ERROR',
                'message' => 'Import failed due to an internal error.',
                'details' => $details,
            ], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
