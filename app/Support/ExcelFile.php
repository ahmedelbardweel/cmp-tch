<?php

namespace App\Support;

use Carbon\CarbonInterface;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

/** One table as a real Excel file (.xlsx): bold headings that stay in sight, and numbers and dates Excel can sum and sort. */
class ExcelFile
{
    private const MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private const REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    private const PACKAGE = 'http://schemas.openxmlformats.org/package/2006';

    /**
     * @param  array<string, int>  $columns  heading => width in letters
     * @param  iterable<list<mixed>>  $rows  a date is written as a date, a float as an amount, the rest as text
     */
    public static function download(string $filename, string $sheet, array $columns, iterable $rows, bool $rtl): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'xls');
        $zip = new ZipArchive;
        if ($path === false || $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the Excel file.');
        }

        foreach (self::parts($sheet, self::sheet($columns, $rows, $rtl)) as $name => $xml) {
            $zip->addFromString($name, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'.$xml);
        }
        $zip->close();

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    private static function sheet(array $columns, iterable $rows, bool $rtl): string
    {
        $widths = '';
        foreach (array_values($columns) as $i => $width) {
            $widths .= sprintf('<col min="%1$d" max="%1$d" width="%2$d" customWidth="1"/>', $i + 1, $width);
        }

        $body = self::row(1, array_keys($columns), 1);
        $line = 1;
        foreach ($rows as $row) {
            $body .= self::row(++$line, $row);
        }

        return '<worksheet xmlns="'.self::MAIN.'"><sheetViews><sheetView workbookViewId="0"'.($rtl ? ' rightToLeft="1"' : '').'>'
            .'<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .'<cols>'.$widths.'</cols><sheetData>'.$body.'</sheetData>'
            .'<autoFilter ref="A1:'.self::letter(count($columns) - 1).$line.'"/></worksheet>';
    }

    private static function row(int $line, array $values, int $style = 0): string
    {
        $cells = '';
        foreach (array_values($values) as $i => $value) {
            $at = self::letter($i).$line;
            $cells .= match (true) {
                $value === null, $value === '' => '',
                // Excel counts days from the end of 1899
                $value instanceof CarbonInterface => sprintf('<c r="%s" s="3"><v>%.6F</v></c>', $at, ($value->getTimestamp() + $value->getOffset()) / 86400 + 25569),
                is_float($value) => sprintf('<c r="%s" s="2"><v>%.2F</v></c>', $at, $value),
                default => sprintf('<c r="%s" s="%d" t="inlineStr"><is><t xml:space="preserve">%s</t></is></c>', $at, $style, self::text((string) $value)),
            };
        }

        return "<row r=\"{$line}\">{$cells}</row>";
    }

    private static function text(string $value): string
    {
        // Control characters are not allowed in the file and would stop Excel from opening it
        return htmlspecialchars(preg_replace('/[^\P{C}\t\n\r\x{200C}-\x{200F}]/u', '', $value) ?? '', ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function letter(int $index): string
    {
        return ($index > 25 ? chr(64 + intdiv($index, 26)) : '').chr(65 + $index % 26);
    }

    /** @return array<string, string> */
    private static function parts(string $name, string $sheet): array
    {
        $type = 'application/vnd.openxmlformats-officedocument.spreadsheetml.';
        $title = self::text(mb_substr(str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $name), 0, 31));

        return [
            '[Content_Types].xml' => '<Types xmlns="'.self::PACKAGE.'/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/xl/workbook.xml" ContentType="'.$type.'sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="'.$type.'worksheet+xml"/>'
                .'<Override PartName="/xl/styles.xml" ContentType="'.$type.'styles+xml"/></Types>',
            '_rels/.rels' => '<Relationships xmlns="'.self::PACKAGE.'/relationships"><Relationship Id="rId1" Type="'.self::REL.'/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<workbook xmlns="'.self::MAIN.'" xmlns:r="'.self::REL.'"><sheets><sheet name="'.$title.'" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<Relationships xmlns="'.self::PACKAGE.'/relationships"><Relationship Id="rId1" Type="'.self::REL.'/worksheet" Target="worksheets/sheet1.xml"/>'
                .'<Relationship Id="rId2" Type="'.self::REL.'/styles" Target="styles.xml"/></Relationships>',
            // Styles by number: 0 text, 1 heading, 2 amount, 3 date
            'xl/styles.xml' => '<styleSheet xmlns="'.self::MAIN.'"><numFmts count="1"><numFmt numFmtId="164" formatCode="yyyy\-mm\-dd\ hh:mm"/></numFmts>'
                .'<fonts count="2"><font><sz val="11"/><name val="Arial"/></font><font><b/><sz val="11"/><name val="Arial"/></font></fonts>'
                .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE8EEEE"/></patternFill></fill></fills>'
                .'<borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs>'
                .'<cellXfs count="4"><xf/><xf fontId="1" fillId="2" applyFont="1" applyFill="1"/><xf numFmtId="4" applyNumberFormat="1"/><xf numFmtId="164" applyNumberFormat="1"/></cellXfs></styleSheet>',
            'xl/worksheets/sheet1.xml' => $sheet,
        ];
    }
}
