<?php

namespace App\Services\Report;

use Config\Database;
use CodeIgniter\Database\ConnectionInterface;

/**
 * Mechanic KPI dashboard, per the structure agreed in docs/DATA_MODEL.md section 6.
 *
 * Categories counted: SBE, GRP, TWC, PDS, LUB (SBI excluded from the breakdown; RTJ stands
 * alone). Rate = jam terjual (sold/flat-rate hours), ARate = jam aktual (actual hours worked) --
 * these are summed across ALL job lines for a mech (not just the 5 breakdown categories), since
 * they represent total worked capacity. Nominal per category comes from rev's matching column,
 * joined via no_wo -- LEFT JOIN because ~5% of uein rows have no matching rev row yet (hours
 * still count even when the financial side hasn't landed).
 *
 * Percentage of each nominal figure is against the WORKSHOP-WIDE revenue grand total (not the
 * mech's own total) -- confirmed by user.
 *
 * Efisiensi = Rate/ARate. Utilisasi = ARate/JamTersedia. Produktivitas = Rate/JamTersedia.
 * JamTersedia = Hari Kerja (from kpi_targets for the period) x 7.25.
 */
class KpiMechReportService
{
    private const AVAILABLE_HOURS_PER_DAY = 7.25;

    private ConnectionInterface $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function generate(?string $period = null): array
    {
        $availablePeriods = $this->availablePeriods();
        $period            = $period ?? ($availablePeriods[0] ?? date('Y-m'));

        $byMech = $this->fetchByMech($period);

        $companyRevenue = 0.0;
        foreach ($byMech as $row) {
            $companyRevenue += $row['revenue'];
        }

        $target      = $this->fetchTarget($period);
        $hariKerja   = $target !== null && (float) $target['hari_kerja'] > 0 ? (float) $target['hari_kerja'] : null;
        $jamTersedia = $hariKerja !== null ? $hariKerja * self::AVAILABLE_HOURS_PER_DAY : null;

        foreach ($byMech as &$row) {
            $row['efisiensi']     = $row['arate'] > 0 ? ($row['rate'] / $row['arate']) * 100 : null;
            $row['utilisasi']     = $jamTersedia !== null ? ($row['arate'] / $jamTersedia) * 100 : null;
            $row['produktivitas'] = $jamTersedia !== null ? ($row['rate'] / $jamTersedia) * 100 : null;

            foreach (['sbe' => 'nominal_sbe', 'grp' => 'nominal_grp', 'twc' => 'nominal_twc', 'pds' => 'nominal_pds', 'lub' => 'nominal_lub', 'jasa' => 'jasa', 'part' => 'part'] as $key => $sourceField) {
                $row['pct_' . $key] = $companyRevenue > 0 ? ($row[$sourceField] / $companyRevenue) * 100 : null;
            }
        }
        unset($row);
        ksort($byMech);

        $company = $this->sumAcross($byMech);

        return [
            'period'           => $period,
            'availablePeriods' => $availablePeriods,
            'byMech'           => $byMech,
            'company'          => $company,
            'companyRevenue'   => $companyRevenue,
            'hariKerja'        => $hariKerja,
            'jamTersedia'      => $jamTersedia,
            'mechCount'        => count($byMech),
        ];
    }

    private function availablePeriods(): array
    {
        $rows = $this->db->table('uein')
            ->select("DISTINCT DATE_FORMAT(tanggal, '%Y-%m') AS period")
            ->orderBy('period', 'DESC')
            ->get()
            ->getResultArray();

        return array_column($rows, 'period');
    }

    private function fetchByMech(string $period): array
    {
        $rows = $this->db->table('uein u')
            ->select("u.mech_code,
                SUM(u.rate) AS rate,
                SUM(u.arate) AS arate,
                SUM(COALESCE(r.jasa, 0)) AS jasa,
                SUM(COALESCE(r.part, 0)) AS part,
                SUM(COALESCE(r.grand_total, 0)) AS revenue,
                COUNT(CASE WHEN u.klp_code = 'SBE' THEN 1 END) AS cnt_sbe,
                COUNT(CASE WHEN u.klp_code = 'GRP' THEN 1 END) AS cnt_grp,
                COUNT(CASE WHEN u.klp_code = 'TWC' THEN 1 END) AS cnt_twc,
                COUNT(CASE WHEN u.klp_code = 'PDS' THEN 1 END) AS cnt_pds,
                COUNT(CASE WHEN u.klp_code = 'LUB' THEN 1 END) AS cnt_lub,
                COUNT(CASE WHEN u.klp_code = 'RTJ' THEN 1 END) AS cnt_rtj,
                SUM(CASE WHEN u.klp_code = 'SBE' THEN COALESCE(r.sbe, 0) ELSE 0 END) AS nominal_sbe,
                SUM(CASE WHEN u.klp_code = 'GRP' THEN COALESCE(r.grp, 0) ELSE 0 END) AS nominal_grp,
                SUM(CASE WHEN u.klp_code = 'TWC' THEN COALESCE(r.twc, 0) ELSE 0 END) AS nominal_twc,
                SUM(CASE WHEN u.klp_code = 'PDS' THEN COALESCE(r.pds, 0) ELSE 0 END) AS nominal_pds,
                SUM(CASE WHEN u.klp_code = 'LUB' THEN COALESCE(r.lub, 0) ELSE 0 END) AS nominal_lub")
            ->join('rev r', 'r.no_wo = u.no_wo', 'left')
            ->where("DATE_FORMAT(u.tanggal, '%Y-%m')", $period)
            ->groupBy('u.mech_code')
            ->get()
            ->getResultArray();

        $result = [];
        foreach ($rows as $row) {
            $mechCode = $row['mech_code'];
            unset($row['mech_code']);
            $result[$mechCode] = array_map(static fn ($v) => (float) $v, $row);
        }

        return $result;
    }

    private function sumAcross(array $byMech): array
    {
        $keys = [
            'rate', 'arate', 'jasa', 'part', 'revenue',
            'cnt_sbe', 'cnt_grp', 'cnt_twc', 'cnt_pds', 'cnt_lub', 'cnt_rtj',
            'nominal_sbe', 'nominal_grp', 'nominal_twc', 'nominal_pds', 'nominal_lub',
        ];
        $total = array_fill_keys($keys, 0.0);

        foreach ($byMech as $row) {
            foreach ($keys as $key) {
                $total[$key] += $row[$key] ?? 0;
            }
        }

        $total['efisiensi']     = $total['arate'] > 0 ? ($total['rate'] / $total['arate']) * 100 : null;

        return $total;
    }

    private function fetchTarget(string $period): ?array
    {
        [$tahun, $bulan] = explode('-', $period);

        return $this->db->table('kpi_targets')
            ->where('tahun', (int) $tahun)
            ->where('bulan', (int) $bulan)
            ->get()
            ->getRowArray();
    }
}
