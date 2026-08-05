<?php

namespace App\Services\Report;

use Config\Database;
use CodeIgniter\Database\ConnectionInterface;
use CodeIgniter\Database\BaseBuilder;

/**
 * NBA/NBO listing for the marketing team -- a workable call/blast list generated from
 * nba_nbo_output (the monthly RFM output), enriched with the vehicle's latest known
 * customer name / plate / model from uein (nba_nbo_output only carries no_rangka).
 *
 * No phone number exists anywhere in the source data (none of the 7 dealer files carry one) --
 * marketing is expected to look contacts up in their own system using No Polisi / Customer name
 * from this list, this app does not (and cannot yet) hold contact details.
 */
class NbaNboListingService
{
    public const PER_PAGE = 50;

    public const KLP_OPTIONS        = ['SBE', 'GRP', 'LUB'];
    public const STATUS_OPTIONS     = ['Aktif', 'Pasif1', 'Pasif2', 'Pasif3'];
    public const VALUE_TIER_OPTIONS = ['Tinggi', 'Sedang', 'Rendah'];

    private const LIST_SELECT = 'no.no_rangka, no.klp_code, no.status, no.value_tier, no.nba_channel, no.nba_action_text, no.nbo_type, no.nbo_text,
                                  latest.customer, latest.no_polisi, latest.model_kendaraan';

    private ConnectionInterface $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function generate(array $filters, int $page = 1): array
    {
        $availablePeriods   = $this->availablePeriods();
        $filters['period']  = $filters['period'] ?: ($availablePeriods[0] ?? null);

        $total = $filters['period'] !== null ? $this->baseBuilder($filters)->countAllResults() : 0;
        $rows  = [];

        if ($filters['period'] !== null && $total > 0) {
            $offset = max(0, ($page - 1) * self::PER_PAGE);
            $rows   = $this->baseBuilder($filters)
                ->select(self::LIST_SELECT)
                ->orderBy("FIELD(no.value_tier, 'Tinggi','Sedang','Rendah')", '', false)
                ->orderBy("FIELD(no.status, 'Pasif3','Pasif2','Pasif1','Aktif')", '', false)
                ->limit(self::PER_PAGE, $offset)
                ->get()
                ->getResultArray();
        }

        $summary = $filters['period'] !== null ? $this->channelSummary($filters) : [];

        return [
            'rows'             => $rows,
            'total'            => $total,
            'page'             => $page,
            'perPage'          => self::PER_PAGE,
            'totalPages'       => (int) ceil($total / self::PER_PAGE),
            'availablePeriods' => $availablePeriods,
            'summary'          => $summary,
            'filters'          => $filters,
        ];
    }

    /**
     * All matching rows, unpaginated -- for CSV export.
     */
    public function fetchAllForExport(array $filters): array
    {
        if (!$filters['period']) {
            return [];
        }

        return $this->baseBuilder($filters)
            ->select(self::LIST_SELECT)
            ->orderBy("FIELD(no.value_tier, 'Tinggi','Sedang','Rendah')", '', false)
            ->orderBy("FIELD(no.status, 'Pasif3','Pasif2','Pasif1','Aktif')", '', false)
            ->get()
            ->getResultArray();
    }

    /**
     * FROM/JOIN/WHERE only -- callers add their own SELECT (list view, count, or channel summary).
     */
    private function baseBuilder(array $filters): BaseBuilder
    {
        $builder = $this->db->table('nba_nbo_output no')
            ->join($this->latestVehicleSubquery(), 'latest.no_rangka = no.no_rangka', 'left')
            ->where('no.period', $filters['period']);

        if (!empty($filters['klp_code'])) {
            $builder->where('no.klp_code', $filters['klp_code']);
        }
        if (!empty($filters['status'])) {
            $builder->where('no.status', $filters['status']);
        }
        if (!empty($filters['value_tier'])) {
            $builder->where('no.value_tier', $filters['value_tier']);
        }
        if (!empty($filters['nba_channel'])) {
            $builder->where('no.nba_channel', $filters['nba_channel']);
        }
        if (!empty($filters['search'])) {
            $term = $filters['search'];
            $builder->groupStart()
                ->like('no.no_rangka', $term)
                ->orLike('latest.no_polisi', $term)
                ->orLike('latest.customer', $term)
                ->groupEnd();
        }

        return $builder;
    }

    /**
     * Latest known customer/plate/model per no_rangka, from uein (most recent transaction date).
     */
    private function latestVehicleSubquery(): string
    {
        return "(SELECT no_rangka, customer, no_polisi, model_kendaraan FROM (
                    SELECT no_rangka, customer, no_polisi, model_kendaraan,
                           ROW_NUMBER() OVER (PARTITION BY no_rangka ORDER BY tanggal DESC) AS rn
                    FROM uein
                 ) ranked WHERE rn = 1) latest";
    }

    private function channelSummary(array $filters): array
    {
        $rows = $this->baseBuilder($filters)
            ->select('no.nba_channel, COUNT(*) AS jumlah', false)
            ->groupBy('no.nba_channel')
            ->get()
            ->getResultArray();

        $summary = [];
        foreach ($rows as $row) {
            $summary[$row['nba_channel']] = (int) $row['jumlah'];
        }

        return $summary;
    }

    private function availablePeriods(): array
    {
        $rows = $this->db->table('nba_nbo_output')
            ->distinct()
            ->select('period')
            ->orderBy('period', 'DESC')
            ->get()
            ->getResultArray();

        return array_column($rows, 'period');
    }
}
