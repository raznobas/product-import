<?php

declare(strict_types=1);

namespace App\Service\Import\Image;

use App\Dto\Import\ImportIssueDto;

final class ImageIngestionService
{
    private const MAX_RETRIES = 2;

    public function __construct(
        private readonly ImageDownloadClientInterface $downloadClient,
        private readonly ImageStorageInterface $storage,
    ) {
    }

    public function ingest(string $externalCode, int $rowNumber, string $sourceUrl): ImageIngestionResult
    {
        $url = trim($sourceUrl);
        if (!$this->isSupportedUrl($url)) {
            return ImageIngestionResult::warning(new ImportIssueDto(
                $rowNumber,
                'IMAGE_URL_INVALID',
                sprintf('Image URL is invalid: %s', $sourceUrl),
                'warning'
            ));
        }

        $lastError = null;
        for ($attempt = 1; $attempt <= self::MAX_RETRIES; $attempt++) {
            try {
                $binary = $this->downloadClient->download($url, 5);
                $path = $this->storage->store($externalCode, $url, $binary);

                return ImageIngestionResult::success($path);
            } catch (\Throwable $e) {
                $lastError = $e;
                if ($attempt < self::MAX_RETRIES) {
                    usleep(100000);
                }
            }
        }

        return ImageIngestionResult::warning(new ImportIssueDto(
            $rowNumber,
            'IMAGE_DOWNLOAD_FAILED',
            sprintf('Image download failed for URL: %s (%s)', $url, $lastError?->getMessage() ?? 'unknown error'),
            'warning'
        ));
    }

    private function isSupportedUrl(string $url): bool
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return $scheme === 'http' || $scheme === 'https';
    }
}
