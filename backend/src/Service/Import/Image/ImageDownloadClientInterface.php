<?php

declare(strict_types=1);

namespace App\Service\Import\Image;

interface ImageDownloadClientInterface
{
    public function download(string $url, int $timeoutSeconds = 5): string;
}
