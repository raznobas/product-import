<?php

declare(strict_types=1);

namespace App\Service\Import;

use App\Dto\Import\ImportSummaryDto;

interface ProductImportServiceInterface
{
    /**
     * @param list<ImportRowDto> $rows
     */
    public function import(array $rows): ImportSummaryDto;
}
