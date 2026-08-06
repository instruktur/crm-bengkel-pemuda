<?php

namespace App\Services\Report;

use Config\Database;
use CodeIgniter\Database\ConnectionInterface;

/**
 * Per-SA Ban/Baterai breakdown, for the KPI SA dashboard's Ban/Baterai tabs.
 *
 * scc (source of Ban/Baterai) has no sa_code, but scc.no_wo joins to uein.no_wo (~97-99% match
 * rate, verified against real data) which does have sa_code -- so we attribute each scc row to
 * the SA of its work order. Uses PartsReportService::applyCategoryFilter() for the Battery/Ban
 * detection so this never drifts from the company-level Parts report's item_category_rules logic.
 *
 * category param is the item_category_rules category_name: 'Battery' or 'Ban'.
 */
class KpiSaPartsBreakdownService
{
    private ConnectionInterface $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function generate(string $category, ?string $period = null): array
    {
        $availablePeriods = $this->availablePeriods();
        $period            = $period ?? ($availablePeriods[0] ?? null);

        if ($period === null) {
            return ['period' => null, 'availablePeriods' => [], 'bySa' => [], 'unmapped' => ['qty' => 0.0, 'nominal' => 0.0]];
        }

        $builder = $this->db->table('scc s')
            ->select("u.sa_code, SUM(s.qty) AS qty, SUM(s.jumlah) AS nominal")
            ->join('uein u', 'u.no_wo = s.no_wo', 'left')
            ->where("DATE_FORMAT(s.tgl_faktur, '%Y-%m')", $period);

        (new PartsReportService())->applyCategoryFilter($builder, $category);

        $rows = $builder->groupBy('u.sa_code')->get()->getResultArray();

        $bySa     = [];
        $unmapped = ['qty' => 0.0, 'nominal' => 0.0];
        foreach ($rows as $row) {
            $qty     = (float) $row['qty'];
            $nominal = (float) $row['nominal'];

            if ($row['sa_code'] === null) {
                $unmapped['qty']     += $qty;
                $unmapped['nominal'] += $nominal;
                continue;
            }

            $bySa[$row['sa_code']] = ['qty' => $qty, 'nominal' => $nominal];
        }
        ksort($bySa);

        return [
            'period'           => $period,
            'availablePeriods' => $availablePeriods,
            'bySa'             => $bySa,
            'unmapped'         => $unmapped,
        ];
    }

    private function availablePeriods(): array
    {
        $rows = $this->db->table('scc')
            ->select("DISTINCT DATE_FORMAT(tgl_faktur, '%Y-%m') AS period")
            ->orderBy('period', 'DESC')
            ->get()
            ->getResultArray();

        return array_column($rows, 'period');
    }
}
