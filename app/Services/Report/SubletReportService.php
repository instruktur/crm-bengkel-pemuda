<?php

namespace App\Services\Report;

use Config\Database;
use CodeIgniter\Database\ConnectionInterface;

/**
 * Sublet (outsourced job) reports from inf.xlsx, per docs/DATA_MODEL.md section 2.5.
 *
 * Report 1 (Item): group by Kode Pekerjaan/Pekerjaan -> total Qty (Jumlah) + total Harga Jual.
 * Report 2 (Vendor): group by Supplier -> total Qty, HPP, Harga Jual, and margin (Harga Jual - HPP).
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
}
