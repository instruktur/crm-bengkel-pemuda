<?php

namespace App\Services\Report;

use Config\Database;
use CodeIgniter\Database\ConnectionInterface;

/**
 * Yearly KPI journey: actual vs target per KPI, month by month, for one year.
 * Reuses the same actual-value derivations as KpiSaReportService (unit_entry = inv,
 * cpus = sbe+grp+lub, non_cpus = pds+sbi+twc), aggregated at company level per month.
 */
class KpiJourneyReportService
{
    private ConnectionInterface $db;

    private const METRIC_KEYS = [
        'inv', 'jasa', 'genuine', 'non_genuine', 'sublet', 'revenue',
        'pds', 'sbi', 'twc', 'sbe', 'grp', 'lub',
    ];

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function generate(?int $tahun = null): array
    {
        $availableYears = $this->availableYears();
        $tahun          = $tahun ?? ($availableYears[0] ?? (int) date('Y'));

        $actualByMonth = $this->fetchActualByMonth($tahun);
        $targetByMonth = $this->fetchTargetByMonth($tahun);

        $months = [];
        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $months[] = [
                'bulan'  => $bulan,
                'actual' => $actualByMonth[$bulan] ?? $this->emptyRow(),
                'target' => $targetByMonth[$bulan] ?? null,
            ];
        }

        return [
            'tahun'           => $tahun,
            'availableYears'  => $availableYears,
            'months'          => $months,
        ];
    }

    private function availableYears(): array
    {
        $rows = $this->db->table('har')
            ->select('DISTINCT YEAR(tanggal) AS tahun')
            ->orderBy('tahun', 'DESC')
            ->get()
            ->getResultArray();

        return array_map(static fn ($r) => (int) $r['tahun'], $rows);
    }

    /**
     * @return array<int, array<string, float>> keyed by bulan (1-12)
     */
    private function fetchActualByMonth(int $tahun): array
    {
        $select = 'MONTH(tanggal) AS bulan, ' . implode(', ', array_map(
            static fn ($k) => "SUM({$k}) AS {$k}",
            self::METRIC_KEYS
        ));

        $rows = $this->db->table('har')
            ->select($select)
            ->where('YEAR(tanggal)', $tahun)
            ->groupBy('bulan')
            ->get()
            ->getResultArray();

        $result = [];
        foreach ($rows as $row) {
            $bulan = (int) $row['bulan'];
            unset($row['bulan']);
            $row = array_map(static fn ($v) => (float) $v, $row);

            $row['unit_entry'] = $row['inv'];
            $row['cpus']       = $row['sbe'] + $row['grp'] + $row['lub'];
            $row['non_cpus']   = $row['pds'] + $row['sbi'] + $row['twc'];

            $result[$bulan] = $row;
        }

        return $result;
    }

    /**
     * @return array<int, array> keyed by bulan (1-12)
     */
    private function fetchTargetByMonth(int $tahun): array
    {
        $rows = $this->db->table('kpi_targets')
            ->where('tahun', $tahun)
            ->get()
            ->getResultArray();

        $result = [];
        foreach ($rows as $row) {
            $result[(int) $row['bulan']] = $row;
        }

        return $result;
    }

    private function emptyRow(): array
    {
        $row = array_fill_keys(self::METRIC_KEYS, 0.0);
        $row['unit_entry'] = 0.0;
        $row['cpus']       = 0.0;
        $row['non_cpus']   = 0.0;

        return $row;
    }
}
