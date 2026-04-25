<?php

declare(strict_types=1);

namespace App\Service\Import\Image;

final class HttpImageDownloadClient implements ImageDownloadClientInterface
{
    public function download(string $url, int $timeoutSeconds = 5): string
    {
        $context = stream_context_create([
            'http' => [
                'timeout' => $timeoutSeconds,
                'follow_location' => 1,
                'max_redirects' => 3,
                'ignore_errors' => true,
                'user_agent' => 'SymfonyImportBot/1.0',
            ],
        ]);

        $payload = @file_get_contents($url, false, $context);
        if (!is_string($payload) || $payload === '') {
            throw new \RuntimeException('Failed to download image payload.');
        }

        $headers = $http_response_header ?? [];
        $statusLine = isset($headers[0]) ? (string) $headers[0] : '';
        if ($statusLine !== '' && preg_match('/\s(\d{3})\s/', $statusLine, $matches) === 1) {
            $status = (int) $matches[1];
            if ($status < 200 || $status >= 300) {
                throw new \RuntimeException(sprintf('Image endpoint returned status %d.', $status));
            }
        }

        return $payload;
    }
}
