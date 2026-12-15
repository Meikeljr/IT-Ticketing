<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * Minimal XLSX writer for tabular report exports.
 *
 * The application intentionally avoids an Excel/PDF dependency, so this class
 * assembles the required Open XML parts with PHP's bundled ZipArchive.
 */
class XlsxWriter
{
    /**
     * Cell style names supported by the generated workbook.
     *
     * @var array<string, int>
     */
    private const STYLES = [
        'normal' => 0,
        'header' => 1,
        'title' => 2,
    ];

    /**
     * Write rows into a single-sheet XLSX file.
     *
     * @param  array<int, array{cells: array<int, string|int|float|null>, style?: string}>  $rows
     * @param  array<int, float>  $columnWidths
     */
    public function write(
        string $path,
        array $rows,
        string $sheetName = 'Laporan',
        array $columnWidths = [],
    ): void {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException(__('Berkas Excel tidak dapat dibuat.'));
        }

        $this->addPart($zip, '[Content_Types].xml', $this->contentTypesXml());
        $this->addPart($zip, '_rels/.rels', $this->rootRelationshipsXml());
        $this->addPart($zip, 'xl/workbook.xml', $this->workbookXml($sheetName));
        $this->addPart($zip, 'xl/_rels/workbook.xml.rels', $this->workbookRelationshipsXml());
        $this->addPart($zip, 'xl/styles.xml', $this->stylesXml());
        $this->addPart(
            $zip,
            'xl/worksheets/sheet1.xml',
            $this->worksheetXml($rows, $columnWidths),
        );

        if (! $zip->close()) {
            throw new RuntimeException(__('Berkas Excel tidak dapat disimpan.'));
        }
    }

    private function addPart(ZipArchive $zip, string $name, string $contents): void
    {
        if (! $zip->addFromString($name, $contents)) {
            throw new RuntimeException(__('Bagian berkas Excel tidak dapat dibuat.'));
        }
    }

    private function contentTypesXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
    <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
    <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>
XML;
    }

    private function rootRelationshipsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML;
    }

    private function workbookXml(string $sheetName): string
    {
        return sprintf(
            <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
    <sheets>
        <sheet name="%s" sheetId="1" r:id="rId1"/>
    </sheets>
</workbook>
XML,
            $this->escape($sheetName),
        );
    }

    private function workbookRelationshipsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
    <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>
XML;
    }

    private function stylesXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <fonts count="3">
        <font><sz val="11"/><name val="Calibri"/></font>
        <font><b/><sz val="11"/><name val="Calibri"/></font>
        <font><b/><sz val="14"/><name val="Calibri"/></font>
    </fonts>
    <fills count="3">
        <fill><patternFill patternType="none"/></fill>
        <fill><patternFill patternType="gray125"/></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FFE5E7EB"/><bgColor indexed="64"/></patternFill></fill>
    </fills>
    <borders count="1">
        <border><left/><right/><top/><bottom/><diagonal/></border>
    </borders>
    <cellStyleXfs count="1">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
    </cellStyleXfs>
    <cellXfs count="3">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
        <xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>
        <xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1">
            <alignment vertical="center"/>
        </xf>
    </cellXfs>
    <cellStyles count="1">
        <cellStyle name="Normal" xfId="0" builtinId="0"/>
    </cellStyles>
</styleSheet>
XML;
    }

    /**
     * @param  array<int, array{cells: array<int, string|int|float|null>, style?: string}>  $rows
     * @param  array<int, float>  $columnWidths
     */
    private function worksheetXml(array $rows, array $columnWidths): string
    {
        $columns = '';

        if ($columnWidths !== []) {
            $columns = '<cols>';

            foreach (array_values($columnWidths) as $index => $width) {
                $number = $index + 1;
                $columns .= sprintf(
                    '<col min="%d" max="%d" width="%s" customWidth="1"/>',
                    $number,
                    $number,
                    $this->escape((string) $width),
                );
            }

            $columns .= '</cols>';
        }

        $sheetRows = '';

        foreach (array_values($rows) as $index => $row) {
            $number = $index + 1;
            $style = self::STYLES[$row['style'] ?? 'normal'] ?? 0;
            $cells = '';

            foreach (array_values($row['cells']) as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $reference = $this->columnLetter($column).$number;
                $styleAttribute = $style > 0 ? ' s="'.$style.'"' : '';

                if (is_int($value) || is_float($value)) {
                    $cells .= sprintf(
                        '<c r="%s"%s><v>%s</v></c>',
                        $reference,
                        $styleAttribute,
                        $this->escape((string) $value),
                    );

                    continue;
                }

                $cells .= sprintf(
                    '<c r="%s"%s t="inlineStr"><is><t xml:space="preserve">%s</t></is></c>',
                    $reference,
                    $styleAttribute,
                    $this->escape((string) $value),
                );
            }

            $sheetRows .= sprintf('<row r="%d">%s</row>', $number, $cells);
        }

        return sprintf(
            <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <sheetViews><sheetView workbookViewId="0"/></sheetViews>
    <sheetFormatPr defaultRowHeight="15"/>
    %s
    <sheetData>%s</sheetData>
</worksheet>
XML,
            $columns,
            $sheetRows,
        );
    }

    private function columnLetter(int $index): string
    {
        $letters = '';
        $number = $index + 1;

        while ($number > 0) {
            $remainder = ($number - 1) % 26;
            $letters = chr(65 + $remainder).$letters;
            $number = intdiv($number - 1, 26);
        }

        return $letters;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
