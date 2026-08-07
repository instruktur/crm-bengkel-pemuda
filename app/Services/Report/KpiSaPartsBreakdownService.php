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

    /**
     * Per-item x per-SA quantity matrix for Aditif (scc_code NGP%), matching the "Chemical
     * Monitoring" report -- item rows, SA columns, row/column sums. Grouped by kode_item (not
     * kode_item+nama_barang) since the same code appears with inconsistent nama_barang casing
     * (e.g. "Grease Kaliper" vs "GREASE CALIPER") -- MAX(nama_barang) picks one representative
     * name per code, same fix already applied in this session's ad-hoc NGP analysis.
     */
    public function generateAditifItemMatrix(?string $period = null): array
    {
        $availablePeriods = $this->availablePeriods();
        $period            = $period ?? ($availablePeriods[0] ?? null);

        if ($period === null) {
            return ['period' => null, 'items' => [], 'saCodes' => [], 'saTotals' => [], 'grandTotal' => 0.0, 'unmapped' => 0.0];
        }

        $rows = $this->db->table('scc s')
            ->select("s.kode_item, u.sa_code, SUM(s.qty) AS qty", false)
            ->join('uein u', 'u.no_wo = s.no_wo', 'left')
            ->like('s.scc_code', 'NGP', 'after')
            ->where("DATE_FORMAT(s.tgl_faktur, '%Y-%m')", $period)
            ->groupBy(['s.kode_item', 'u.sa_code'])
            ->get()
            ->getResultArray();

        $names = $this->db->table('scc')
            ->select('kode_item, MAX(nama_barang) AS nama_barang', false)
            ->like('scc_code', 'NGP', 'after')
            ->where("DATE_FORMAT(tgl_faktur, '%Y-%m')", $period)
            ->groupBy('kode_item')
            ->get()
            ->getResultArray();
        $nameByKode = array_column($names, 'nama_barang', 'kode_item');

        $items      = [];
        $saTotals   = [];
        $grandTotal = 0.0;
        $unmapped   = 0.0;

        foreach ($rows as $row) {
            $kode = $row['kode_item'];
            $qty  = (float) $row['qty'];
            $grandTotal += $qty;

            if (!isset($items[$kode])) {
                $items[$kode] = ['nama' => $nameByKode[$kode] ?? $kode, 'bySa' => [], 'total' => 0.0];
            }
            $items[$kode]['total'] += $qty;

            if ($row['sa_code'] === null) {
                $unmapped += $qty;
                continue;
            }
            $items[$kode]['bySa'][$row['sa_code']] = $qty;
            $saTotals[$row['sa_code']] = ($saTotals[$row['sa_code']] ?? 0.0) + $qty;
        }

        uasort($items, static fn ($a, $b) => strcasecmp($a['nama'], $b['nama']));
        ksort($saTotals);

        return [
            'period'           => $period,
            'availablePeriods' => $availablePeriods,
            'items'            => $items,
            'saCodes'          => array_keys($saTotals),
            'saTotals'         => $saTotals,
            'grandTotal'       => $grandTotal,
            'unmapped'         => $unmapped,
        ];
    }

    /**
     * Per-SA TMO (Oli, scc_code TMO%) in liters, for the KPI SA dashboard's TMO Sales tab.
     * liter = qty x liter_per_qty (oil_products master, same conversion as PartsReportService's
     * oliReport()) -- items with no oil_products match contribute 0 liter here and are counted
     * separately as unmappedQty, consistent with oliReport()'s "belum dipetakan" handling.
     */
    public function generateTmoBySa(?string $period = null): array
    {
        $availablePeriods = $this->availablePeriods();
        $period            = $period ?? ($availablePeriods[0] ?? null);

        if ($period === null) {
            return ['period' => null, 'availablePeriods' => [], 'bySa' => [], 'unmappedQty' => 0.0, 'unmappedLiter' => 0.0];
        }

        $rows = $this->db->table('scc s')
            ->select("u.sa_code,
                      SUM(CASE WHEN o.liter_per_qty IS NOT NULL THEN s.qty * o.liter_per_qty ELSE 0 END) AS liter,
                      SUM(CASE WHEN o.liter_per_qty IS NULL THEN s.qty ELSE 0 END) AS unmapped_qty", false)
            ->join('oil_products o', 'o.kode_item = s.kode_item', 'left')
            ->join('uein u', 'u.no_wo = s.no_wo', 'left')
            ->like('s.scc_code', 'TMO', 'after')
            ->where("DATE_FORMAT(s.tgl_faktur, '%Y-%m')", $period)
            ->groupBy('u.sa_code')
            ->get()
            ->getResultArray();

        $bySa          = [];
        $unmappedQty   = 0.0;
        $unmappedLiter = 0.0;
        foreach ($rows as $row) {
            $liter       = (float) $row['liter'];
            $unmappedQty += (float) $row['unmapped_qty'];

            if ($row['sa_code'] === null) {
                $unmappedLiter += $liter;
                continue;
            }
            $bySa[$row['sa_code']] = $liter;
        }
        ksort($bySa);

        return [
            'period'           => $period,
            'availablePeriods' => $availablePeriods,
            'bySa'             => $bySa,
            'unmappedQty'      => $unmappedQty,
            'unmappedLiter'    => $unmappedLiter,
        ];
    }
}
