<?php

declare(strict_types=1);

namespace App\Service\Import\Image;

final class ImageUrlExtractor
{
    /**
     * @var list<string>
     */
    private const PHOTO_FIELD_TOKENS = [
        'ссылки на фото',
        'photo links',
        'photo urls',
        'image links',
        'image urls',
    ];

    /**
     * @param array<string, string> $additionalFields
     *
     * @return list<string>
     */
    public function extractFromAdditionalFields(array $additionalFields): array
    {
        $urls = [];
        foreach ($additionalFields as $fieldName => $fieldValue) {
            if (!$this->isImageFieldName($fieldName)) {
                continue;
            }

            $parts = preg_split('/[,\n;\r]+/', $fieldValue) ?: [];
            foreach ($parts as $rawPart) {
                $url = trim($rawPart);
                if ($url === '' || !$this->isSupportedUrl($url)) {
                    continue;
                }
                $urls[$url] = true;
            }
        }

        return array_keys($urls);
    }

    public function isImageFieldName(string $fieldName): bool
    {
        $normalized = mb_strtolower(trim($fieldName));
        foreach (self::PHOTO_FIELD_TOKENS as $token) {
            if (str_contains($normalized, $token)) {
                return true;
            }
        }

        return false;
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
