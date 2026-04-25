<?php

declare(strict_types=1);

namespace App\Service\Import\Image;

use App\Dto\Import\ImportIssueDto;

final class ImageIngestionResult
{
    private function __construct(
        private readonly ?string $storedPath,
        private readonly ?ImportIssueDto $issue,
    ) {
    }

    public static function success(string $storedPath): self
    {
        return new self($storedPath, null);
    }

    public static function warning(ImportIssueDto $issue): self
    {
        return new self(null, $issue);
    }

    public function getStoredPath(): ?string
    {
        return $this->storedPath;
    }

    public function getIssue(): ?ImportIssueDto
    {
        return $this->issue;
    }
}
