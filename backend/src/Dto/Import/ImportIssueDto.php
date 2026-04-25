<?php

declare(strict_types=1);

namespace App\Dto\Import;

final class ImportIssueDto
{
    public function __construct(
        private readonly int $row,
        private readonly string $code,
        private readonly string $message,
        private readonly string $severity = 'error',
    ) {
    }

    /**
     * @return array{row:int,code:string,message:string,severity:string}
     */
    public function toArray(): array
    {
        return [
            'row' => $this->row,
            'code' => $this->code,
            'message' => $this->message,
            'severity' => $this->severity,
        ];
    }
}
