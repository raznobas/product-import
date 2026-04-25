<?php

declare(strict_types=1);

namespace App\Tests\Import;

use App\Exception\ImportParseException;
use App\Service\Import\XlsxParser;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class ImportParserTest extends TestCase
{
    public function testParsesRowsWithRequiredHeadersAndAdditionalFields(): void
    {
        $filePath = $this->createXlsxFile(
            ['external_code', 'name', 'description', 'price', 'purchase_price', 'Доп. поле: Сезон'],
            [
                ['EXT-001', 'Product 1', 'Desc 1', '1000', '750', 'winter'],
                ['EXT-002', 'Product 2', 'Desc 2', '2000', '1600', 'summer'],
            ]
        );

        try {
            $parser = new XlsxParser();
            $uploaded = new UploadedFile($filePath, 'products.xlsx', null, null, true);
            $rows = $parser->parse($uploaded);

            self::assertCount(2, $rows);
            self::assertSame('EXT-001', $rows[0]->getExternalCode());
            self::assertSame('winter', $rows[0]->getAdditionalFields()['Сезон']);
            self::assertSame(2, $rows[0]->getRowNumber());
        } finally {
            @unlink($filePath);
        }
    }

    public function testThrowsWhenRequiredHeadersAreMissing(): void
    {
        $filePath = $this->createXlsxFile(
            ['external_code', 'name', 'description'],
            [
                ['EXT-001', 'Product 1', 'Desc 1'],
            ]
        );

        try {
            $parser = new XlsxParser();
            $uploaded = new UploadedFile($filePath, 'products.xlsx', null, null, true);
            $this->expectException(ImportParseException::class);
            $parser->parse($uploaded);
        } finally {
            @unlink($filePath);
        }
    }

    public function testParsesRowsWithRussianHeaderAliases(): void
    {
        $filePath = $this->createXlsxFile(
            ['Внешний код', 'Наименование', 'Описание', 'Цена: Цена продажи', 'Закупочная цена', 'Доп. поле: Размер'],
            [
                ['EXT-RU-001', 'Товар 1', 'Описание 1', '1290', '1000', 'M'],
            ]
        );

        try {
            $parser = new XlsxParser();
            $uploaded = new UploadedFile($filePath, 'products.xlsx', null, null, true);
            $rows = $parser->parse($uploaded);

            self::assertCount(1, $rows);
            self::assertSame('EXT-RU-001', $rows[0]->getExternalCode());
            self::assertSame('Товар 1', $rows[0]->getName());
            self::assertSame('1290', $rows[0]->getPrice());
            self::assertSame('1000', $rows[0]->getPurchasePrice());
            self::assertSame('M', $rows[0]->getAdditionalFields()['Размер']);
        } finally {
            @unlink($filePath);
        }
    }

    /**
     * @param list<string> $headers
     * @param list<list<string>> $rows
     */
    private function createXlsxFile(array $headers, array $rows): string
    {
        $sheetRows = [];
        $sheetRows[] = $this->createSheetRow(1, $headers);

        $rowIndex = 2;
        foreach ($rows as $row) {
            $sheetRows[] = $this->createSheetRow($rowIndex, $row);
            $rowIndex++;
        }

        $sheetXml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetData>' . implode('', $sheetRows) . '</sheetData>'
            . '</worksheet>';

        $filePath = tempnam(sys_get_temp_dir(), 'xlsx-test-');
        if ($filePath === false) {
            throw new \RuntimeException('Failed to create temporary file.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($filePath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Failed to create XLSX archive.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Sheet1" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        return $filePath;
    }

    /**
     * @param list<string> $values
     */
    private function createSheetRow(int $rowIndex, array $values): string
    {
        $cells = [];
        foreach ($values as $idx => $value) {
            $cellRef = $this->columnLetters($idx + 1) . $rowIndex;
            if (is_numeric($value)) {
                $cells[] = sprintf('<c r="%s"><v>%s</v></c>', $cellRef, htmlspecialchars($value, ENT_XML1));
                continue;
            }
            $cells[] = sprintf(
                '<c r="%s" t="inlineStr"><is><t>%s</t></is></c>',
                $cellRef,
                htmlspecialchars($value, ENT_XML1)
            );
        }

        return sprintf('<row r="%d">%s</row>', $rowIndex, implode('', $cells));
    }

    private function columnLetters(int $column): string
    {
        $result = '';
        while ($column > 0) {
            $mod = ($column - 1) % 26;
            $result = chr(65 + $mod) . $result;
            $column = intdiv($column - $mod, 26);
        }

        return $result;
    }
}
