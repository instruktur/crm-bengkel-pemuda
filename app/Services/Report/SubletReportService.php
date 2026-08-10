<?php

namespace App\Services\Report;

use Config\Database;
use CodeIgniter\Database\ConnectionInterface;

/**
 * Sublet (outsourced job) reports from inf.xlsx, per docs/DATA_MODEL.md section 2.5.
 *
 * Report 1 (Item): group by Kode Pekerjaan/Pekerjaan -> total Qty (Jumlah) + total Harga Jual.
 * Report 2 (Vendor): group by Supplier -> total Qty, HPP, Harga Jual, and margin (Harga Jual - HPP).
 * Report 3 (Supplier matrix): per-pekerjaan x per-SA qty matrix for one supplier, matching
 * contoh/"Contok KPI Sublet per Suplier.png" -- see generateSupplierMatrix().
 */
class SubletReportService
{
    private ConnectionInterface $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function generate(?string $period = null): array
    {
        $availablePeriods = $this->availablePeriods();
        $period            = $period ?? ($availablePeriods[0] ?? null);

        $byItem   = $period !== null ? $this->fetchByItem($period) : [];
        $byVendor = $period !== null ? $this->fetchByVendor($period) : [];

        $totalItem = ['jumlah' => 0, 'harga_jual' => 0.0];
        foreach ($byItem as $row) {
            $totalItem['jumlah']     += $row['jumlah'];
            $totalItem['harga_jual'] += $row['harga_jual'];
        }

        $totalVendor = ['jumlah' => 0, 'hpp' => 0.0, 'harga_jual' => 0.0, 'margin' => 0.0];
        foreach ($byVendor as $row) {
            $totalVendor['jumlah']     += $row['jumlah'];
            $totalVendor['hpp']        += $row['hpp'];
            $totalVendor['harga_jual'] += $row['harga_jual'];
            $totalVendor['margin']     += $row['margin'];
        }

        return [
            'period'            => $period,
            'availablePeriods'  => $availablePeriods,
            'byItem'            => $byItem,
            'byVendor'          => $byVendor,
            'totalItem'         => $totalItem,
            'totalVendor'       => $totalVendor,
        ];
    }

    private function fetchByItem(string $period): array
    {
        return $this->db->table('inf')
            ->select("kode_pekerjaan, pekerjaan, SUM(jumlah) AS jumlah, SUM(harga_jual) AS harga_jual", false)
            ->where("DATE_FORMAT(tanggal, '%Y-%m')", $period)
            ->groupBy(['kode_pekerjaan', 'pekerjaan'])
            ->orderBy('harga_jual', 'DESC')
            ->get()
            ->getResultArray();
    }

    private function fetchByVendor(string $period): array
    {
        $rows = $this->db->table('inf')
            ->select("supplier_code, nama_supplier, SUM(jumlah) AS jumlah, SUM(hpp) AS hpp, SUM(harga_jual) AS harga_jual", false)
            ->where("DATE_FORMAT(tanggal, '%Y-%m')", $period)
            ->groupBy(['supplier_code', 'nama_supplier'])
            ->orderBy('harga_jual', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($rows as &$row) {
            $row['margin'] = (float) $row['harga_jual'] - (float) $row['hpp'];
        }
        unset($row);

        return $rows;
    }

    private function availablePeriods(): array
    {
        $rows = $this->db->table('inf')
            ->select("DISTINCT DATE_FORMAT(tanggal, '%Y-%m') AS period")
            ->orderBy('period', 'DESC')
            ->get()
            ->getResultArray();

        return array_column($rows, 'period');
    }

    /**
     * Per-pekerjaan x per-SA quantity matrix for one supplier, for the KPI Sublet & Aditif
     * dashboard's Sublet tab. inf has no sa_code -- attribute via inf.no_order = uein.no_wo, same
     * join pattern as KpiSaPartsBreakdownService. Row list is every kode_pekerjaan this supplier
     * has ever recorded in inf (not just this period), so jobs with zero qty this month still show
     * a row -- matches the reference report. Target comes from sublet_job_targets (NULL = tak
     * terbatas / unlimited); that table isn't supplier-scoped, it's just keyed by kode_pekerjaan.
     */
    public function generateSupplierMatrix(?string $supplierCode = null, ?string $period = null): array
    {
        $availablePeriods   = $this->availablePeriods();
        $period             = $period ?? ($availablePeriods[0] ?? null);
        $availableSuppliers = $this->availableSuppliers();
        $supplierCode       = $supplierCode ?? ($availableSuppliers[0]['supplier_code'] ?? null);

        if ($period === null || $supplierCode === null) {
            return [
                'period'             => $period,
                'availablePeriods'   => $availablePeriods,
                'supplierCode'       => $supplierCode,
                'availableSuppliers' => $availableSuppliers,
                'items'              => [],
                'saCodes'            => [],
                'saTotals'           => [],
                'grandTotal'         => 0.0,
                'unmapped'           => 0.0,
            ];
        }

        $targets = $this->db->table('sublet_job_targets')
            ->select('kode_pekerjaan, target_qty')
            ->get()
            ->getResultArray();
        $targetByKode = array_column($targets, 'target_qty', 'kode_pekerjaan');

        $items = [];
        $pekerjaanList = $this->db->table('inf')
            ->select('DISTINCT kode_pekerjaan, pekerjaan')
            ->where('supplier_code', $supplierCode)
            ->get()
            ->getResultArray();

        foreach ($pekerjaanList as $row) {
            $kode          = $row['kode_pekerjaan'];
            $target        = $targetByKode[$kode] ?? null;
            $items[$kode] = [
                'pekerjaan' => $row['pekerjaan'],
                'target'    => $target !== null ? (int) $target : null,
                'bySa'      => [],
                'total'     => 0.0,
            ];
        }

        $rows = $this->db->table('inf i')
            ->select("i.kode_pekerjaan, u.sa_code, SUM(i.jumlah) AS qty", false)
            ->join('uein u', 'u.no_wo = i.no_order', 'left')
            ->where('i.supplier_code', $supplierCode)
            ->where("DATE_FORMAT(i.tanggal, '%Y-%m')", $period)
            ->groupBy(['i.kode_pekerjaan', 'u.sa_code'])
            ->get()
            ->getResultArray();

        $saTotals   = [];
        $grandTotal = 0.0;
        $unmapped   = 0.0;

        foreach ($rows as $row) {
            $kode = $row['kode_pekerjaan'];
            $qty  = (float) $row['qty'];
            $grandTotal += $qty;

            if (!isset($items[$kode])) {
                $target        = $targetByKode[$kode] ?? null;
                $items[$kode] = [
                    'pekerjaan' => $kode,
                    'target'    => $target !== null ? (int) $target : null,
                    'bySa'      => [],
                    'total'     => 0.0,
                ];
            }
            $items[$kode]['total'] += $qty;

            if ($row['sa_code'] === null) {
                $unmapped += $qty;
                continue;
            }
            $items[$kode]['bySa'][$row['sa_code']] = $qty;
            $saTotals[$row['sa_code']] = ($saTotals[$row['sa_code']] ?? 0.0) + $qty;
        }

        uasort($items, static fn ($a, $b) => strcasecmp($a['pekerjaan'], $b['pekerjaan']));
        ksort($saTotals);

        return [
            'period'             => $period,
            'availablePeriods'   => $availablePeriods,
            'supplierCode'       => $supplierCode,
            'availableSuppliers' => $availableSuppliers,
            'items'              => $items,
            'saCodes'            => array_keys($saTotals),
            'saTotals'           => $saTotals,
            'grandTotal'         => $grandTotal,
            'unmapped'           => $unmapped,
        ];
    }

    private function availableSuppliers(): array
    {
        return $this->db->table('inf')
            ->select("supplier_code, nama_supplier, SUM(jumlah) AS total_qty", false)
            ->groupBy(['supplier_code', 'nama_supplier'])
            ->orderBy('total_qty', 'DESC')
            ->get()
            ->getResultArray();
    }
}
