<?php

declare(strict_types=1);

namespace App\Dto\Import;

final class ImportSummaryDto
{
    /**
     * @param list<ImportIssueDto> $issues
     */
    public function __construct(
        private readonly int $inserted,
        private readonly int $updated,
        private readonly int $skipped,
        private readonly array $issues = [],
    ) {
    }

    /**
     * @return array{
     *   inserted:int,
     *   updated:int,
     *   skipped:int,
     *   issues: list<array{row:int,code:string,message:string,severity:string}>
     * }
     */
    public function toArray(): array
    {
        return [
            'inserted' => $this->inserted,
            'updated' => $this->updated,
            'skipped' => $this->skipped,
            'issues' => array_map(
                static fn (ImportIssueDto $issue): array => $issue->toArray(),
                $this->issues
            ),
        ];
    }
}
