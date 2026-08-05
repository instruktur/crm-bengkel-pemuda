<?php

namespace App\Services\Import;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\RichText\RichText;

/**
 * Reads an uploaded xlsx file into an array of associative rows, keyed by the
 * header row's column names. Handles the quirks seen across all 6L source files:
 * trailing whitespace on string values (e.g. 'SIG  ', '608279      '), and Excel
 * date cells that need converting to real PHP DateTime objects.
 */
class SpreadsheetReader
{
    /**
     * @return array<int, array<string, mixed>> rows keyed by normalized header name
     */
    public static function readRows(string $path): array
    {
        $spreadsheet = IOFactory::load($path);
        $sheet       = $spreadsheet->getActiveSheet();
        $highestRow  = $sheet->getHighestDataRow();
        $highestCol  = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        // Headers/rows are read cell-by-cell via explicit column index -> cell reference,
        // rather than a CellIterator, because CellIterator defaults to "existing cells only"
        // and silently skips blank cells -- which shifts every later column out of alignment.
        $headers = [];
        $seen    = [];
        for ($colNum = 1; $colNum <= $highestCol; $colNum++) {
            $raw  = (string) $sheet->getCell(Coordinate::stringFromColumnIndex($colNum) . '1')->getValue();
            $name = self::normalizeHeader($raw);

            // scc.xlsx has two columns literally both named "Disc " -- dedupe so the second
            // doesn't silently clobber the first when rows are built into assoc arrays.
            if (isset($seen[$name])) {
                $seen[$name]++;
                $name .= '_' . $seen[$name];
            } else {
                $seen[$name] = 1;
            }

            $headers[$colNum] = $name;
        }

        $rows = [];
        for ($rowNum = 2; $rowNum <= $highestRow; $rowNum++) {
            $row = [];
            foreach ($headers as $colNum => $name) {
                $cell = $sheet->getCell(Coordinate::stringFromColumnIndex($colNum) . $rowNum);
                $row[$name] = self::cellValue($cell);
            }

            if (self::isBlankRow($row)) {
                continue;
            }

            $rows[] = $row;
        }

        return $rows;
    }

    private static function cellValue(Cell $cell): mixed
    {
        $value = $cell->getValue();

        if ($value === null) {
            return null;
        }

        // Some cells (rich-text formatted strings) come back as a RichText object rather than
        // a plain string -- unwrap to its plain text before doing anything else with it.
        if ($value instanceof RichText) {
            $value = $value->getPlainText();
        }

        if (ExcelDate::isDateTime($cell)) {
            return ExcelDate::excelToDateTimeObject($cell->getCalculatedValue());
        }

        if (is_string($value)) {
            return trim($value);
        }

        return $value;
    }

    private static function normalizeHeader(string $header): string
    {
        $header = strtolower(trim($header));
        $header = str_replace(['.', ' '], ['', '_'], $header);

        return trim($header, '_');
    }

    private static function isBlankRow(array $row): bool
    {
        foreach ($row as $value) {
            if ($value !== null && $value !== '') {
                return false;
            }
        }

        return true;
    }
}
