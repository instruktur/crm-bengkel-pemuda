<?php

namespace App\Services\Import;

use App\Models\HarModel;
use App\Models\ServiceAdvisorModel;
use CodeIgniter\Model;

class HarImportService extends AbstractUpsertImportService
{
    /**
     * Indonesian AND English month names both map to the same month number -- some source
     * exports write "01-January-2026" instead of "01-Januari-2026" depending on the Excel/OS
     * locale that generated them, and rows silently vanish (mapRow() returns null) if the name
     * isn't recognized, with no error surfaced anywhere. Found via a real HAR file that used
     * English month names end to end.
     */
    private const BULAN_ID = [
        'januari' => 1, 'january' => 1,
        'februari' => 2, 'february' => 2,
        'maret' => 3, 'march' => 3,
        'april' => 4,
        'mei' => 5, 'may' => 5,
        'juni' => 6, 'june' => 6,
        'juli' => 7, 'july' => 7,
        'agustus' => 8, 'august' => 8,
        'september' => 9,
        'oktober' => 10, 'october' => 10,
        'november' => 11,
        'desember' => 12, 'december' => 12,
    ];

    protected function model(): Model
    {
        return new HarModel();
    }

    protected function mapRow(array $sourceRow): ?array
    {
        $saCode  = (string) ($sourceRow['sa'] ?? '');
        $tanggal = $this->parseTanggal($sourceRow['tanggal'] ?? null);
        if ($saCode === '' || $tanggal === null) {
            return null; // (tanggal, sa_code) is the upsert key -- can't upsert without both
        }

        return [
            'tanggal'     => $tanggal,
            'sa_code'     => $saCode,
            'so'          => ImportSupport::intVal($sourceRow['so'] ?? null),
            'inv'         => ImportSupport::intVal($sourceRow['inv'] ?? null),
            'jasa'        => ImportSupport::decimal($sourceRow['jasa'] ?? null),
            'genuine'     => ImportSupport::decimal($sourceRow['genuine'] ?? null),
            'non_genuine' => ImportSupport::decimal($sourceRow['non_genuine'] ?? null),
            'sublet'      => ImportSupport::decimal($sourceRow['sublet'] ?? null),
            'other'       => ImportSupport::decimal($sourceRow['other'] ?? null),
            'revenue'     => ImportSupport::decimal($sourceRow['revenue'] ?? null),
            'pds'         => ImportSupport::intVal($sourceRow['pds'] ?? null),
            'sbi'         => ImportSupport::intVal($sourceRow['sbi'] ?? null),
            'twc'         => ImportSupport::intVal($sourceRow['twc'] ?? null),
            'rtj'         => ImportSupport::intVal($sourceRow['rtj'] ?? null),
            'sbe'         => ImportSupport::intVal($sourceRow['sbe'] ?? null),
            'grp'         => ImportSupport::intVal($sourceRow['grp'] ?? null),
            'lub'         => ImportSupport::intVal($sourceRow['lub'] ?? null),
        ];
    }

    protected function syncMasters(array $mappedRow): void
    {
        (new ServiceAdvisorModel())->ensureExists($mappedRow['sa_code']);
    }

    /**
     * har.xlsx stores Tanggal as Indonesian text like "01-Juli-2026", not an Excel date cell,
     * so it arrives from SpreadsheetReader as a plain trimmed string rather than a DateTime.
     */
    private function parseTanggal(mixed $value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (!is_string($value) || $value === '') {
            return null;
        }

        $parts = explode('-', $value);
        if (count($parts) !== 3) {
            return null;
        }

        [$day, $monthName, $year] = $parts;
        $month = self::BULAN_ID[strtolower($monthName)] ?? null;
        if ($month === null) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', (int) $year, $month, (int) $day);
    }
}
