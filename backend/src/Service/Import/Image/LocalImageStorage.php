<?php

declare(strict_types=1);

namespace App\Service\Import\Image;

final class LocalImageStorage implements ImageStorageInterface
{
    public function __construct(
        private readonly string $baseDir,
    ) {
    }

    public function store(string $externalCode, string $sourceUrl, string $binary): string
    {
        $safeCode = preg_replace('/[^A-Za-z0-9_-]/', '_', $externalCode) ?: 'unknown';
        $dir = rtrim($this->baseDir, '/\\') . DIRECTORY_SEPARATOR . $safeCode;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Failed to create image storage directory.');
        }

        $ext = $this->detectExtension($sourceUrl);
        $filename = sha1($sourceUrl) . '.' . $ext;
        $absolutePath = $dir . DIRECTORY_SEPARATOR . $filename;

        $bytes = @file_put_contents($absolutePath, $binary);
        if ($bytes === false) {
            throw new \RuntimeException('Failed to write image to local storage.');
        }

        return '/uploads/products/' . $safeCode . '/' . $filename;
    }

    private function detectExtension(string $url): string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($ext !== '' && preg_match('/^[a-z0-9]{2,5}$/', $ext) === 1) {
            return $ext;
        }

        return 'bin';
    }
}
