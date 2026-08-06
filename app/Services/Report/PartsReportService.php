<?php

namespace App\Services\Report;

use App\Models\ItemCategoryRuleModel;
use Config\Database;
use CodeIgniter\Database\ConnectionInterface;
use CodeIgniter\Database\BaseBuilder;

/**
 * Parts reports from scc.xlsx, per docs/DATA_MODEL.md section 2.6: Oli (in liters, via the
 * oil_products master), Battery, and Ban -- the latter two using the same detection rules as
 * item_category_rules (kept as the single source of truth, read from the DB rather than
 * duplicated here).
 */
class PartsReportService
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

        return [
            'period'           => $period,
            'availablePeriods' => $availablePeriods,
            'oli'              => $period !== null ? $this->oliReport($period) : null,
            'battery'          => $period !== null ? $this->categoryReport($period, 'Battery') : null,
            'ban'              => $period !== null ? $this->categoryReport($period, 'Ban') : null,
        ];
    }

    /**
     * Oli: total gabungan (kedua cabang) dulu, lalu breakdown per outlet -- confirmed report
     * layout. liter = qty x liter_per_qty (oil_products); items whose kode_item has no master
     * entry are shown separately as "belum dipetakan" rather than silently dropped/mis-summed.
     */
    private function oliReport(string $period): array
    {
        $rows = $this->db->table('scc s')
            ->select("s.kode_item, s.nama_barang, o.liter_per_qty, o.branch_code, o.tipe,
                      SUM(s.qty) AS qty, SUM(s.qty * COALESCE(o.liter_per_qty, 0)) AS liter, SUM(s.jumlah) AS nominal")
            ->join('oil_products o', 'o.kode_item = s.kode_item', 'left')
            ->like('s.scc_code', 'TMO', 'after')
            ->where("DATE_FORMAT(s.tgl_faktur, '%Y-%m')", $period)
            ->groupBy(['s.kode_item', 's.nama_barang', 'o.liter_per_qty', 'o.branch_code', 'o.tipe'])
            ->get()
            ->getResultArray();

        $mapped   = array_filter($rows, static fn ($r) => $r['branch_code'] !== null);
        $unmapped = array_filter($rows, static fn ($r) => $r['branch_code'] === null);

        $totalLiter   = 0.0;
        $totalNominal = 0.0;
        $byItem       = [];
        foreach ($mapped as $row) {
            $totalLiter   += (float) $row['liter'];
            $totalNominal += (float) $row['nominal'];

            $key = $row['nama_barang'];
            if (!isset($byItem[$key])) {
                $byItem[$key] = ['tipe' => $row['tipe'], 'qty' => 0.0, 'liter' => 0.0, 'nominal' => 0.0];
            }
            $byItem[$key]['qty']     += (float) $row['qty'];
            $byItem[$key]['liter']   += (float) $row['liter'];
            $byItem[$key]['nominal'] += (float) $row['nominal'];
        }
        uasort($byItem, static fn ($a, $b) => $b['nominal'] <=> $a['nominal']);

        $byOutlet = ['INDUK' => ['liter' => 0.0, 'nominal' => 0.0], 'SATELIT' => ['liter' => 0.0, 'nominal' => 0.0]];
        foreach ($mapped as $row) {
            $branch = $row['branch_code'];
            if (!isset($byOutlet[$branch])) {
                $byOutlet[$branch] = ['liter' => 0.0, 'nominal' => 0.0];
            }
            $byOutlet[$branch]['liter']   += (float) $row['liter'];
            $byOutlet[$branch]['nominal'] += (float) $row['nominal'];
        }

        $unmappedList = [];
        foreach ($unmapped as $row) {
            $unmappedList[] = [
                'kode_item'   => $row['kode_item'],
                'nama_barang' => $row['nama_barang'],
                'qty'         => (float) $row['qty'],
                'nominal'     => (float) $row['nominal'],
            ];
        }

        return [
            'totalLiter'   => $totalLiter,
            'totalNominal' => $totalNominal,
            'byItem'       => $byItem,
            'byOutlet'     => $byOutlet,
            'unmapped'     => $unmappedList,
        ];
    }

    /**
     * Battery / Ban: driven by item_category_rules (the same table ItemCategoryRuleModel::categorize()
     * reads), so the report and the per-row categorization never drift apart.
     */
    private function categoryReport(string $period, string $categoryName): array
    {
        $builder = $this->db->table('scc s')
            ->select("s.kode_item, s.nama_barang, SUM(s.qty) AS qty, SUM(s.jumlah) AS nominal")
            ->where("DATE_FORMAT(s.tgl_faktur, '%Y-%m')", $period);

        $this->applyCategoryFilter($builder, $categoryName);

        $rows = $builder
            ->groupBy(['s.kode_item', 's.nama_barang'])
            ->orderBy('nominal', 'DESC')
            ->get()
            ->getResultArray();

        $totalQty     = 0.0;
        $totalNominal = 0.0;
        foreach ($rows as $row) {
            $totalQty     += (float) $row['qty'];
            $totalNominal += (float) $row['nominal'];
        }

        return ['items' => $rows, 'totalQty' => $totalQty, 'totalNominal' => $totalNominal];
    }

    /**
     * Public so other reports needing the same Battery/Ban detection (e.g. per-SA breakdowns)
     * can reuse it instead of re-hardcoding the item_category_rules matching logic.
     */
    public function applyCategoryFilter(BaseBuilder $builder, string $categoryName): void
    {
        $rules = (new ItemCategoryRuleModel())->where('category_name', $categoryName)->findAll();

        $builder->groupStart();
        foreach ($rules as $i => $rule) {
            $i === 0 ? $builder->groupStart() : $builder->orGroupStart();

            if ($rule['match_type'] === 'kode_item_prefix') {
                $builder->like('s.kode_item', $rule['match_value']);
            } else {
                // Word-boundary match, same as ItemCategoryRuleModel::categorize() -- plain substring
                // would also match unrelated words (e.g. "BAN" inside "BAND SA FUEL TANK").
                // CI4's where($key, $value) doesn't recognize REGEXP as an operator (it would emit
                // "REGEXP = '...'", invalid SQL) -- build the escaped condition as a raw fragment instead.
                $word    = strtoupper($rule['match_value']);
                $pattern = '(^|[^A-Z0-9])' . $word . '([^A-Z0-9]|$)';
                $builder->where('UPPER(s.nama_barang) REGEXP ' . $this->db->escape($pattern), null, false);
            }

            if ($rule['scc_filter'] !== null) {
                $builder->like('s.scc_code', $rule['scc_filter'], 'after');
            }

            $builder->groupEnd();
        }
        $builder->groupEnd();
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
