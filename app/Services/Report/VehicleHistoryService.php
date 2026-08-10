<?php

namespace App\Services\Report;

use Config\Database;
use CodeIgniter\Database\ConnectionInterface;

/**
 * Full service-visit history for one vehicle (searched by no_polisi or no_rangka), for the
 * CRT-VIN > History Service page. One row per WO (uein), enriched with:
 * - rev.jasa / rev.sublet / rev.part / rev.grand_total -- rev is 1 row per no_wo (invoice-level
 *   totals), so a plain LEFT JOIN on no_wo is enough.
 * - aditif nominal, summed separately from scc (scc_code LIKE 'NGP%') since rev has no aditif
 *   column of its own -- NGP-prefixed scc rows are what KpiSaPartsBreakdownService already
 *   treats as "Aditif" elsewhere in this app (generateAditifItemMatrix()).
 */
class VehicleHistoryService
{
    private ConnectionInterface $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function generate(string $search): array
    {
        $search = trim($search);

        if ($search === '') {
            return $this->emptyResult($search, false);
        }

        $vehicle = $this->findVehicle($search);

        if ($vehicle === null) {
            return $this->emptyResult($search, true);
        }

        $rows = $this->history($vehicle['no_rangka']);

        $totals = ['jasa' => 0.0, 'sublet' => 0.0, 'part' => 0.0, 'aditif' => 0.0, 'revenue' => 0.0];
        foreach ($rows as $row) {
            foreach ($totals as $key => $sum) {
                $totals[$key] = $sum + (float) $row[$key];
            }
        }

        return [
            'search'    => $search,
            'vehicle'   => $vehicle,
            'notFound'  => false,
            'rows'      => $rows,
            'totals'    => $totals,
            'visitCount' => count($rows),
        ];
    }

    /**
     * Most recent uein row matching the search term against no_rangka (exact) or no_polisi
     * (partial, since plates get typed with/without spaces) -- picks one vehicle identity to
     * anchor the history query on, even if the plate was reassigned to a different VIN over time.
     */
    private function findVehicle(string $search): ?array
    {
        return $this->db->table('uein')
            ->select('no_rangka, no_polisi, customer, model_kendaraan')
            ->groupStart()
                ->where('no_rangka', $search)
                ->orLike('no_polisi', $search)
            ->groupEnd()
            ->orderBy('tanggal', 'DESC')
            ->get(1)
            ->getRowArray();
    }

    private function history(string $noRangka): array
    {
        $aditifSubquery = "(SELECT no_wo, SUM(jumlah) AS aditif_nominal
                             FROM scc WHERE scc_code LIKE 'NGP%' AND no_wo IS NOT NULL
                             GROUP BY no_wo) adt";

        return $this->db->table('uein u')
            ->select("u.tanggal, u.no_wo, u.klp_code, u.pekerjaan, u.sa_code, u.mech_code,
                      COALESCE(r.jasa, 0)             AS jasa,
                      COALESCE(r.sublet, 0)           AS sublet,
                      COALESCE(r.part, 0)             AS part,
                      COALESCE(adt.aditif_nominal, 0) AS aditif,
                      COALESCE(r.grand_total, 0)      AS revenue", false)
            ->join('rev r', 'r.no_wo = u.no_wo', 'left')
            ->join($aditifSubquery, 'adt.no_wo = u.no_wo', 'left')
            ->where('u.no_rangka', $noRangka)
            ->orderBy('u.tanggal', 'DESC')
            ->orderBy('u.no_wo', 'DESC')
            ->get()
            ->getResultArray();
    }

    private function emptyResult(string $search, bool $notFound): array
    {
        return [
            'search'     => $search,
            'vehicle'    => null,
            'notFound'   => $notFound,
            'rows'       => [],
            'totals'     => ['jasa' => 0.0, 'sublet' => 0.0, 'part' => 0.0, 'aditif' => 0.0, 'revenue' => 0.0],
            'visitCount' => 0,
        ];
    }
}
