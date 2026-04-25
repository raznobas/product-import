<?php

declare(strict_types=1);

namespace App\Service\Import;

use App\Exception\ImportParseException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class XlsxParser implements XlsxParserInterface
{
    /**
     * @return list<ImportRowDto>
     */
    public function parse(UploadedFile $file): array
    {
        $path = $file->getPathname();
        if ($path === '' || !is_file($path)) {
            throw new ImportParseException('Uploaded file is not readable.', 'FILE_NOT_READABLE');
        }

        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new ImportParseException('Unable to open XLSX archive.', 'XLSX_OPEN_FAILED');
        }

        try {
            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            if ($sheetXml === false) {
                throw new ImportParseException('Worksheet sheet1.xml is missing.', 'XLSX_SHEET_MISSING');
            }

            $sharedStrings = $this->parseSharedStrings($zip->getFromName('xl/sharedStrings.xml'));
            $rows = $this->parseSheetRows($sheetXml, $sharedStrings);

            return $this->mapRowsToDtos($rows);
        } finally {
            $zip->close();
        }
    }

    /**
     * @return list<string>
     */
    private function parseSharedStrings(string|false $sharedStringsXml): array
    {
        if ($sharedStringsXml === false) {
            return [];
        }

        $xml = @simplexml_load_string($sharedStringsXml);
        if ($xml === false) {
            throw new ImportParseException('Shared strings XML is malformed.', 'XLSX_SHARED_STRINGS_INVALID');
        }

        $items = $xml->xpath('//*[local-name()="si"]');
        $result = [];
        if ($items === false) {
            return $result;
        }

        foreach ($items as $item) {
            $texts = $item->xpath('.//*[local-name()="t"]');
            if ($texts === false || $texts === []) {
                $result[] = '';
                continue;
            }

            $value = '';
            foreach ($texts as $text) {
                $value .= (string) $text;
            }
            $result[] = $value;
        }

        return $result;
    }

    /**
     * @param list<string> $sharedStrings
     *
     * @return array<int, array<int, string>>
     */
    private function parseSheetRows(string $sheetXml, array $sharedStrings): array
    {
        $xml = @simplexml_load_string($sheetXml);
        if ($xml === false) {
            throw new ImportParseException('Worksheet XML is malformed.', 'XLSX_SHEET_INVALID');
        }

        $rowNodes = $xml->xpath('//*[local-name()="sheetData"]/*[local-name()="row"]');
        if ($rowNodes === false) {
            throw new ImportParseException('Worksheet rows are not readable.', 'XLSX_ROWS_INVALID');
        }

        $rows = [];
        foreach ($rowNodes as $rowNode) {
            $cells = [];
            $cellNodes = $rowNode->xpath('./*[local-name()="c"]');
            if ($cellNodes === false) {
                continue;
            }

            foreach ($cellNodes as $cellNode) {
                $ref = (string) $cellNode['r'];
                $column = $this->columnIndexFromReference($ref);
                $cells[$column] = $this->extractCellValue($cellNode, $sharedStrings);
            }

            if ($cells !== []) {
                $rows[] = $cells;
            }
        }

        return $rows;
    }

    /**
     * @param \SimpleXMLElement $cellNode
     * @param list<string> $sharedStrings
     */
    private function extractCellValue(\SimpleXMLElement $cellNode, array $sharedStrings): string
    {
        $type = (string) $cellNode['t'];

        if ($type === 'inlineStr') {
            $texts = $cellNode->xpath('./*[local-name()="is"]/*[local-name()="t"]');
            if ($texts === false || $texts === []) {
                return '';
            }
            return trim((string) $texts[0]);
        }

        $vNode = $cellNode->xpath('./*[local-name()="v"]');
        if ($vNode === false || $vNode === []) {
            return '';
        }

        $rawValue = (string) $vNode[0];
        if ($type === 's') {
            $idx = (int) $rawValue;
            return trim($sharedStrings[$idx] ?? '');
        }

        return trim($rawValue);
    }

    private function columnIndexFromReference(string $cellRef): int
    {
        $letters = preg_replace('/\d+/', '', strtoupper($cellRef)) ?? '';
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - 64);
        }

        return max(0, $index - 1);
    }

    /**
     * @param array<int, array<int, string>> $rows
     *
     * @return list<ImportRowDto>
     */
    private function mapRowsToDtos(array $rows): array
    {
        if ($rows === []) {
            throw new ImportParseException('Worksheet has no rows.', 'XLSX_EMPTY');
        }

        $headerRow = $rows[0];
        $headerMap = [];
        $additionalColumns = [];
        foreach ($headerRow as $index => $headerText) {
            $headerText = trim($headerText);
            if ($headerText === '') {
                continue;
            }

            $requiredHeader = ImportHeaderMap::resolveRequiredHeader($headerText);
            if ($requiredHeader !== null) {
                $headerMap[$requiredHeader] = $index;
                continue;
            }

            if (ImportHeaderMap::isAdditionalField($headerText)) {
                $additionalColumns[$index] = ImportHeaderMap::additionalFieldName($headerText);
            }
        }

        $missing = array_values(array_diff(ImportHeaderMap::requiredHeaders(), array_keys($headerMap)));
        if ($missing !== []) {
            throw new ImportParseException(
                'Required headers are missing.',
                'REQUIRED_HEADERS_MISSING',
                ['missing_headers' => $missing]
            );
        }

        $result = [];
        for ($i = 1, $count = count($rows); $i < $count; $i++) {
            $row = $rows[$i];
            $rowNumber = $i + 1;

            $additionalFields = [];
            foreach ($additionalColumns as $column => $name) {
                $value = trim((string) ($row[$column] ?? ''));
                if ($value !== '') {
                    $additionalFields[$name] = $value;
                }
            }

            $result[] = new ImportRowDto(
                $rowNumber,
                trim((string) ($row[$headerMap[ImportHeaderMap::EXTERNAL_CODE]] ?? '')),
                trim((string) ($row[$headerMap[ImportHeaderMap::NAME]] ?? '')),
                trim((string) ($row[$headerMap[ImportHeaderMap::DESCRIPTION]] ?? '')),
                trim((string) ($row[$headerMap[ImportHeaderMap::PRICE]] ?? '')),
                trim((string) ($row[$headerMap[ImportHeaderMap::PURCHASE_PRICE]] ?? '')),
                $additionalFields
            );
        }

        return $result;
    }
}
