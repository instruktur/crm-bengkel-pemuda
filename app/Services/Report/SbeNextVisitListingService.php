<?php

namespace App\Services\Report;

use Config\Database;
use CodeIgniter\Database\ConnectionInterface;
use CodeIgniter\Database\BaseBuilder;

/**
 * Listing for sbe_next_visit_output (see SbeNextVisitService) -- personalized next-SBE-visit
 * predictions + cross-sell suggestion, sitting alongside (not replacing) the calendar-based
 * NBA/NBO listing in NbaNboListingService. Same "enrich with latest vehicle info from uein"
 * pattern, since sbe_next_visit_output only carries no_rangka.
 */
class SbeNextVisitListingService
{
    public const PER_PAGE = 50;

    public const STATUS_OPTIONS = ['Lewat Jatuh Tempo', 'Segera Jatuh Tempo', 'Belum Jatuh Tempo'];

    private const LIST_SELECT = 'v.no_rangka, v.last_sbe_date, v.last_sbe_km, v.predicted_next_date, v.status,
                                  v.upsell_jenis, v.upsell_nama,
                                  latest.customer, latest.no_polisi, latest.model_kendaraan, latest.sa_code';

    private ConnectionInterface $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function generate(array $filters, int $page = 1): array
    {
        $total = $this->baseBuilder($filters)->countAllResults();

        $offset = max(0, ($page - 1) * self::PER_PAGE);
        $rows   = $this->baseBuilder($filters)
            ->select(self::LIST_SELECT)
            ->orderBy("FIELD(v.status, 'Lewat Jatuh Tempo','Segera Jatuh Tempo','Belum Jatuh Tempo')", '', false)
            ->orderBy('v.predicted_next_date', 'ASC')
            ->limit(self::PER_PAGE, $offset)
            ->get()
            ->getResultArray();

        $statusSummary = $this->statusSummary($filters);

        return [
            'rows'          => $rows,
            'total'         => $total,
            'page'          => $page,
            'perPage'       => self::PER_PAGE,
            'totalPages'    => (int) ceil($total / self::PER_PAGE),
            'statusSummary' => $statusSummary,
            'filters'       => $filters,
        ];
    }

    private function baseBuilder(array $filters): BaseBuilder
    {
        $builder = $this->db->table('sbe_next_visit_output v')
            ->join($this->latestVehicleSubquery(), 'latest.no_rangka = v.no_rangka', 'left');

        if (!empty($filters['status'])) {
            $builder->where('v.status', $filters['status']);
        }
        if (!empty($filters['search'])) {
            $term = $filters['search'];
            $builder->groupStart()
                ->like('v.no_rangka', $term)
                ->orLike('latest.no_polisi', $term)
                ->orLike('latest.customer', $term)
                ->groupEnd();
        }

        return $builder;
    }

    /**
     * sa_code here is the SA on the vehicle's most recent job line -- used as the PIC suggestion
     * for jobsheet handoff, not a formal "assigned SA" concept (this app has none).
     */
    private function latestVehicleSubquery(): string
    {
        return "(SELECT no_rangka, customer, no_polisi, model_kendaraan, sa_code FROM (
                    SELECT no_rangka, customer, no_polisi, model_kendaraan, sa_code,
                           ROW_NUMBER() OVER (PARTITION BY no_rangka ORDER BY tanggal DESC) AS rn
                    FROM uein
                 ) ranked WHERE rn = 1) latest";
    }

    /**
     * All matching rows, unpaginated -- for CSV export (WA blasting / PIC jobsheet prep).
     */
    public function fetchAllForExport(array $filters): array
    {
        return $this->baseBuilder($filters)
            ->select(self::LIST_SELECT)
            ->orderBy("FIELD(v.status, 'Lewat Jatuh Tempo','Segera Jatuh Tempo','Belum Jatuh Tempo')", '', false)
            ->orderBy('v.predicted_next_date', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function statusSummary(array $filters): array
    {
        $withoutStatus = $filters;
        unset($withoutStatus['status']);

        $rows = $this->baseBuilder($withoutStatus)
            ->select('v.status, COUNT(*) AS jumlah', false)
            ->groupBy('v.status')
            ->get()
            ->getResultArray();

        $summary = array_fill_keys(self::STATUS_OPTIONS, 0);
        foreach ($rows as $row) {
            $summary[$row['status']] = (int) $row['jumlah'];
        }

        return $summary;
    }
}
