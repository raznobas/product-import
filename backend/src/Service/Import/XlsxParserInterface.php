<?php

declare(strict_types=1);

namespace App\Service\Import;

use App\Exception\ImportParseException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

interface XlsxParserInterface
{
    /**
     * @return list<ImportRowDto>
     *
     * @throws ImportParseException
     */
    public function parse(UploadedFile $file): array;
}
