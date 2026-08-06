<?php

namespace App\Services\Report;

use Config\Database;
use CodeIgniter\Database\ConnectionInterface;

/**
 * WIP aging monitoring, per the two views agreed in docs/DATA_MODEL.md section 4:
 * (1) aggregate potential-revenue-by-age-bucket (macro, for management), and
 * (2) per-SA breakdown of aged orders (micro, to push individual SAs to close).
 *
 * Age = today - wip.tanggal (order-open date). Potential revenue comes from pdp.total_omset,
 * joined via no_order = wip.no_wo (left join -- not every open WO has a pdp estimate yet).
 */
class WipAgingReportService
{
    public const BUCKETS = ['1-30', '31-60', '61-90', '>90'];

    private ConnectionInterface $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function generate(): array
    {
        $rows = $this->fetchRows();

        $macro      = $this->emptyBucketMap();
        $bySa       = [];
        $ageSumBySa = [];

        foreach ($rows as $row) {
            $bucket  = $this->bucketFor((int) $row['age_days']);
            $omset   = (float) $row['total_omset'];
            $ageDays = (int) $row['age_days'];

            $macro[$bucket]['count']++;
            $macro[$bucket]['omset'] += $omset;

            $saCode = $row['sa_code'] !== '' ? $row['sa_code'] : '(Tanpa SA)';
            if (!isset($bySa[$saCode])) {
                $bySa[$saCode] = $this->emptyBucketMap();
                $ageSumBySa[$saCode] = 0;
            }
            $bySa[$saCode][$bucket]['count']++;
            $bySa[$saCode][$bucket]['omset'] += $omset;
            $ageSumBySa[$saCode] += $ageDays;
        }

        ksort($bySa);

        $avgAgeBySa = [];
        foreach ($bySa as $saCode => $bucketsForSa) {
            $count = $this->sumBucketMap($bucketsForSa)['count'];
            $avgAgeBySa[$saCode] = $count > 0 ? (int) round($ageSumBySa[$saCode] / $count) : 0;
        }

        return [
            'buckets'      => self::BUCKETS,
            'macro'        => $macro,
            'macroTotal'   => $this->sumBucketMap($macro),
            'bySa'         => $bySa,
            'avgAgeBySa'   => $avgAgeBySa,
            'totalOrders'  => count($rows),
            'generatedAt'  => date('Y-m-d H:i:s'),
        ];
    }

    private function fetchRows(): array
    {
        return $this->db->table('wip w')
            ->select("w.no_wo, w.sa_code, DATEDIFF(CURDATE(), w.tanggal) AS age_days, COALESCE(p.total_omset, 0) AS total_omset")
            ->join('pdp p', 'p.no_order = w.no_wo', 'left')
            ->get()
            ->getResultArray();
    }

    private function bucketFor(int $ageDays): string
    {
        if ($ageDays <= 30) {
            return '1-30';
        }
        if ($ageDays <= 60) {
            return '31-60';
        }
        if ($ageDays <= 90) {
            return '61-90';
        }

        return '>90';
    }

    private function emptyBucketMap(): array
    {
        $map = [];
        foreach (self::BUCKETS as $bucket) {
            $map[$bucket] = ['count' => 0, 'omset' => 0.0];
        }

        return $map;
    }

    private function sumBucketMap(array $map): array
    {
        $count = 0;
        $omset = 0.0;
        foreach ($map as $bucket) {
            $count += $bucket['count'];
            $omset += $bucket['omset'];
        }

        return ['count' => $count, 'omset' => $omset];
    }
}
