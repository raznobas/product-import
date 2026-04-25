<?php

declare(strict_types=1);

namespace App\Service\Import;

use App\Dto\Import\ImportIssueDto;
use App\Dto\Import\ImportSummaryDto;
use App\Entity\Product;
use App\Entity\ProductAttribute;
use App\Entity\ProductImage;
use App\Repository\ProductLookupInterface;
use App\Service\Import\Image\ImageIngestionService;
use App\Service\Import\Image\ImageUrlExtractor;
use Doctrine\ORM\EntityManagerInterface;

final class ProductImportService implements ProductImportServiceInterface
{
    public function __construct(
        private readonly ProductLookupInterface $productLookup,
        private readonly DiscountCalculator $discountCalculator,
        private readonly ImageUrlExtractor $imageUrlExtractor,
        private readonly ImageIngestionService $imageIngestionService,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @param list<ImportRowDto> $rows
     */
    public function import(array $rows): ImportSummaryDto
    {
        $inserted = 0;
        $updated = 0;
        $skipped = 0;
        $issues = [];

        $this->entityManager->wrapInTransaction(function () use (
            $rows,
            &$inserted,
            &$updated,
            &$skipped,
            &$issues
        ): void {
            foreach ($rows as $row) {
                $externalCode = trim($row->getExternalCode());
                if ($externalCode === '' || trim($row->getName()) === '') {
                    $skipped++;
                    $issues[] = new ImportIssueDto(
                        $row->getRowNumber(),
                        'ROW_REQUIRED_FIELDS_MISSING',
                        'Required product fields are missing.',
                        'error'
                    );
                    continue;
                }

                $price = $this->discountCalculator->toDecimal($row->getPrice());
                if ($price <= 0.0) {
                    $skipped++;
                    $issues[] = new ImportIssueDto(
                        $row->getRowNumber(),
                        'ROW_INVALID_PRICE',
                        'Price must be greater than zero.',
                        'error'
                    );
                    continue;
                }

                $product = $this->productLookup->findOneByExternalCode($externalCode);
                if ($product === null) {
                    $product = new Product();
                    $product->setCreatedAt(new \DateTimeImmutable());
                    $inserted++;
                } else {
                    $updated++;
                }

                $discount = $this->discountCalculator->calculate($row->getPrice(), $row->getPurchasePrice());
                $product
                    ->setExternalCode($externalCode)
                    ->setName($row->getName())
                    ->setDescription($row->getDescription())
                    ->setPrice(number_format($price, 2, '.', ''))
                    ->setDiscount($discount)
                    ->setUpdatedAt(new \DateTimeImmutable());

                $this->entityManager->persist($product);

                $product->clearAttributes();
                $product->clearImages();
                if ($product->getId() !== null) {
                    $this->entityManager->flush();
                }

                foreach ($row->getAdditionalFields() as $name => $value) {
                    if ($this->imageUrlExtractor->isImageFieldName($name)) {
                        continue;
                    }
                    $attribute = (new ProductAttribute())
                        ->setName($name)
                        ->setValue($value);
                    $product->addAttribute($attribute);
                    $this->entityManager->persist($attribute);
                }

                $imageUrls = $this->imageUrlExtractor->extractFromAdditionalFields($row->getAdditionalFields());
                foreach ($imageUrls as $imageUrl) {
                    $result = $this->imageIngestionService->ingest($externalCode, $row->getRowNumber(), $imageUrl);
                    if ($result->getIssue() !== null) {
                        $issues[] = $result->getIssue();
                        continue;
                    }

                    if ($result->getStoredPath() !== null) {
                        $image = (new ProductImage())
                            ->setSourceUrl($imageUrl)
                            ->setPath($result->getStoredPath());
                        $product->addImage($image);
                        $this->entityManager->persist($image);
                    }
                }
            }

            $this->entityManager->flush();
        });

        return new ImportSummaryDto($inserted, $updated, $skipped, $issues);
    }
}
