<?php

namespace App\Services\Report;

use Config\Database;
use CodeIgniter\Database\ConnectionInterface;

/**
 * SA KPI dashboard, per the structure agreed in docs/DATA_MODEL.md section 5.
 *
 * Unit Entry = INV. CPUS (Customer Paid Unit Service) = SBE+GRP+LUB. NON CPUS = PDS+TWC+SBI.
 * RTJ stands alone (not summed into either). Revenue = Jasa + Genuine + Non-Genuine + Sublet.
 * Each item is tracked individually because each has its own monthly target (kpi_targets),
 * and each SA's individual target = target besaran / jumlah_sa for that month.
 */
class KpiSaReportService
{
    private ConnectionInterface $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function generate(?string $period = null): array
    {
        $availablePeriods = $this->availablePeriods();
        $period            = $period ?? ($availablePeriods[0] ?? date('Y-m'));

        $bySa = $this->fetchBySa($period);
        foreach ($bySa as $saCode => &$row) {
            $row['unit_entry'] = $row['inv'];
            $row['cpus']       = $row['sbe'] + $row['grp'] + $row['lub'];
            $row['non_cpus']   = $row['pds'] + $row['twc'] + $row['sbi'];
        }
        unset($row);
        ksort($bySa);

        $company = $this->sumAcross($bySa);
        $target  = $this->fetchTarget($period);

        return [
            'period'            => $period,
            'availablePeriods'  => $availablePeriods,
            'bySa'              => $bySa,
            'company'           => $company,
            'target'            => $target,
            'saCount'           => count($bySa),
        ];
    }

    private function availablePeriods(): array
    {
        $rows = $this->db->table('har')
            ->select("DISTINCT DATE_FORMAT(tanggal, '%Y-%m') AS period")
            ->orderBy('period', 'DESC')
            ->get()
            ->getResultArray();

        return array_column($rows, 'period');
    }

    /**
     * @return array<string, array<string, float>> keyed by sa_code
     */
    private function fetchBySa(string $period): array
    {
        $rows = $this->db->table('har')
            ->select("sa_code, SUM(so) AS so, SUM(inv) AS inv, SUM(jasa) AS jasa, SUM(genuine) AS genuine,
                      SUM(non_genuine) AS non_genuine, SUM(sublet) AS sublet, SUM(revenue) AS revenue,
                      SUM(pds) AS pds, SUM(sbi) AS sbi, SUM(twc) AS twc, SUM(rtj) AS rtj,
                      SUM(sbe) AS sbe, SUM(grp) AS grp, SUM(lub) AS lub")
            ->where("DATE_FORMAT(tanggal, '%Y-%m')", $period)
            ->groupBy('sa_code')
            ->get()
            ->getResultArray();

        $result = [];
        foreach ($rows as $row) {
            $saCode = $row['sa_code'];
            unset($row['sa_code']);
            $result[$saCode] = array_map(static fn ($v) => (float) $v, $row);
        }

        return $result;
    }

    private function sumAcross(array $bySa): array
    {
        $keys  = ['so', 'inv', 'jasa', 'genuine', 'non_genuine', 'sublet', 'revenue', 'pds', 'sbi', 'twc', 'rtj', 'sbe', 'grp', 'lub', 'unit_entry', 'cpus', 'non_cpus'];
        $total = array_fill_keys($keys, 0.0);

        foreach ($bySa as $row) {
            foreach ($keys as $key) {
                $total[$key] += $row[$key] ?? 0;
            }
        }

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
