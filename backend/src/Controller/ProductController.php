<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\Catalog\ProductDetailDto;
use App\Dto\Catalog\ProductListItemDto;
use App\Repository\ProductReadRepositoryInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ProductController
{
    public function __construct(
        private readonly ProductReadRepositoryInterface $productReadRepository,
    ) {
    }

    #[OA\Get(
        path: '/api/products',
        summary: 'Get product catalog list',
        tags: ['Catalog'],
        parameters: [
            new OA\Parameter(
                name: 'limit',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 500),
                description: 'Max number of products to return',
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'List of products',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(
                        required: ['id', 'externalCode', 'name', 'price', 'discount', 'thumbnail'],
                        properties: [
                            new OA\Property(property: 'id', type: 'integer', example: 42),
                            new OA\Property(property: 'externalCode', type: 'string', example: 'ABC-001'),
                            new OA\Property(property: 'name', type: 'string', example: 'Winter Jacket'),
                            new OA\Property(property: 'price', type: 'string', example: '1290.00'),
                            new OA\Property(property: 'discount', type: 'string', example: '32.00'),
                            new OA\Property(property: 'thumbnail', type: 'string', nullable: true, example: 'https://img.example/item.jpg'),
                        ]
                    )
                )
            ),
        ]
    )]
    #[Route('/api/products', name: 'api_products_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $limitRaw = (string) $request->query->get('limit', '100');
        $limit = (int) $limitRaw;
        if ($limit <= 0 || $limit > 500) {
            $limit = 100;
        }

        $products = $this->productReadRepository->findCatalogList($limit);
        $payload = array_map(
            static fn ($product): array => ProductListItemDto::fromEntity($product)->toArray(),
            $products
        );

        return new JsonResponse($payload, JsonResponse::HTTP_OK);
    }

    #[OA\Get(
        path: '/api/products/{id}',
        summary: 'Get product details by id',
        tags: ['Catalog'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', minimum: 1),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Product detail',
                content: new OA\JsonContent(
                    required: ['id', 'externalCode', 'name', 'description', 'price', 'discount', 'attributes', 'images'],
                    properties: [
                        new OA\Property(property: 'id', type: 'integer', example: 42),
                        new OA\Property(property: 'externalCode', type: 'string', example: 'ABC-001'),
                        new OA\Property(property: 'name', type: 'string', example: 'Winter Jacket'),
                        new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Warm and lightweight'),
                        new OA\Property(property: 'price', type: 'string', example: '1290.00'),
                        new OA\Property(property: 'discount', type: 'string', example: '32.00'),
                        new OA\Property(
                            property: 'attributes',
                            type: 'array',
                            items: new OA\Items(
                                required: ['name', 'value'],
                                properties: [
                                    new OA\Property(property: 'name', type: 'string', example: 'Color'),
                                    new OA\Property(property: 'value', type: 'string', example: 'Black'),
                                ]
                            )
                        ),
                        new OA\Property(
                            property: 'images',
                            type: 'array',
                            items: new OA\Items(
                                required: ['sourceUrl', 'path'],
                                properties: [
                                    new OA\Property(property: 'sourceUrl', type: 'string', example: 'https://cdn.example/a.jpg'),
                                    new OA\Property(property: 'path', type: 'string', example: '/uploads/products/a.jpg'),
                                ]
                            )
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Product not found',
                content: new OA\JsonContent(
                    required: ['code', 'message', 'details'],
                    properties: [
                        new OA\Property(property: 'code', type: 'string', example: 'PRODUCT_NOT_FOUND'),
                        new OA\Property(property: 'message', type: 'string', example: 'Product with id 999 was not found.'),
                        new OA\Property(
                            property: 'details',
                            type: 'object',
                            properties: [new OA\Property(property: 'id', type: 'integer', example: 999)]
                        ),
                    ]
                )
            ),
        ]
    )]
    #[Route('/api/products/{id}', name: 'api_products_detail', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function detail(int $id): JsonResponse
    {
        $product = $this->productReadRepository->findCatalogDetailById($id);
        if ($product === null) {
            return new JsonResponse([
                'code' => 'PRODUCT_NOT_FOUND',
                'message' => sprintf('Product with id %d was not found.', $id),
                'details' => ['id' => $id],
            ], JsonResponse::HTTP_NOT_FOUND);
        }

        return new JsonResponse(ProductDetailDto::fromEntity($product)->toArray(), JsonResponse::HTTP_OK);
    }
}
