<?php

namespace App\Services\Import;

/**
 * Small shared helpers for the upsert-based importers (uein/rev/inf/scc/har).
 *
 * Note on created_at/updated_at: CI4's upsertBatch() does a raw INSERT ... ON DUPLICATE KEY
 * UPDATE and does not go through the Model's automatic timestamp handling, so both fields
 * are stamped to "now" on every import here. For these sync tables that's the right meaning
 * anyway -- they track "last seen from an upload", not an immutable creation time.
 */
class ImportSupport
{
    public static function stampTimestamps(array $row): array
    {
        $now = date('Y-m-d H:i:s');
        $row['created_at'] = $now;
        $row['updated_at'] = $now;

        return $row;
    }

    /**
     * @return array<int, array> chunks of $rows, $size items each
     */
    public static function chunk(array $rows, int $size = 500): array
    {
        return array_chunk($rows, $size);
    }

    public static function toDateString(mixed $value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        // Fallback for cells that hold a raw Excel date serial number but weren't tagged with a
        // date number format (SpreadsheetReader only converts cells PhpSpreadsheet recognizes as dates).
        if (is_numeric($value) && (float) $value > 20000 && (float) $value < 80000) {
            try {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    public static function decimal(mixed $value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        return (float) $value;
    }

    public static function intVal(mixed $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        return (int) round((float) $value);
    }

    /**
     * Some source columns (e.g. pdp.xlsx "Rasio") are stored as text with an Indonesian
     * decimal comma, e.g. "1,61 " -- normalize to a float.
     */
    public static function decimalIndonesian(mixed $value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        $normalized = str_replace(',', '.', trim((string) $value));

        return is_numeric($normalized) ? (float) $normalized : 0.0;
    }
}
