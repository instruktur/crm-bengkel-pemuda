<?php

namespace App\Services\Rfm;

use App\Models\RfmSummaryModel;
use App\Models\NbaNboOutputModel;
use App\Models\NbaNboRuleModel;
use CodeIgniter\Database\ConnectionInterface;
use Config\Database;
use DateTime;

/**
 * Monthly RFM + NBA/NBO calculation, per the design agreed in docs/DATA_MODEL.md section 7.
 *
 * Scope: per No Rangka (VIN), computed SEPARATELY for KLP = SBE, GRP, LUB.
 * - Data-quality filter: transactions under Rp50.000 are excluded entirely (not counted as a visit,
 *   not summed into Monetary) for all three categories. This also drops negative nominals (credit/
 *   adjustment entries seen live in rev.sbe) which would otherwise skew the Monetary total and the
 *   "Rendah" value tier's lower bound.
 * - F (Frequency): visit count within a rolling 8-year window.
 * - Status (replaces a numeric Recency score): Aktif (<=12mo since last transaction), Pasif1 (<=18mo),
 *   Pasif2 (<=24mo), Pasif3 (>24mo).
 * - M (Monetary): all-time total (not windowed), after the Rp50k/GRP filter.
 * - Value tier: relative tertile (Tinggi/Sedang/Rendah) of M, computed within each category's own
 *   customer distribution for this run.
 *
 * The transaction's "nominal" for a given KLP category comes from rev's matching column
 * (rev.sbe / rev.grp / rev.lub), joined to uein via no_wo -- uein carries the date and no_rangka,
 * rev carries the per-category nominal breakdown.
 *
 * uein-to-rev is a LEFT join, not inner: live data has recent WOs (concentrated in the last few
 * days before "today") whose invoice/rev row hasn't been finalized yet -- an ordinary billing lag,
 * not bad data. An inner join would silently drop these from Frequency and last_transaction_date
 * too, not just Monetary, understating how recently/often a vehicle has actually visited. They're
 * counted as a visit with 0 nominal for now and self-correct on the next run once rev catches up.
 * The Rp50k floor only applies to rows that DO have a rev match (NULL bypasses it, an explicit
 * below-floor value like 0.00 still doesn't).
 */
class RfmCalculationService
{
    private const CATEGORIES = ['SBE', 'GRP', 'LUB'];
    private const MIN_NOMINAL = 50000;

    private ConnectionInterface $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    /**
     * @return array<string, array{vehicles: int, statuses: array<string,int>}>
     */
    public function run(?string $period = null, ?string $asOfDate = null): array
    {
        $period   = $period ?? date('Y-m');
        $today    = $asOfDate ?? date('Y-m-d');
        $cutoff8y = (new DateTime($today))->modify('-8 years')->format('Y-m-d');

        $summary = [];

        foreach (self::CATEGORIES as $klpCode) {
            $aggregates = $this->aggregate($klpCode, $cutoff8y);
            $valueTiers = $this->assignValueTiers($aggregates);

            $rows = [];
            $statusCounts = ['Aktif' => 0, 'Pasif1' => 0, 'Pasif2' => 0, 'Pasif3' => 0];

            foreach ($aggregates as $noRangka => $agg) {
                $status = $this->determineStatus($agg['last_transaction_date'], $today);
                $statusCounts[$status]++;

                $rows[] = [
                    'no_rangka'              => $noRangka,
                    'klp_code'               => $klpCode,
                    'period'                 => $period,
                    'last_transaction_date'  => $agg['last_transaction_date'],
                    'frequency_count'        => $agg['frequency_count'],
                    'monetary_total'         => $agg['monetary_total'],
                    'status'                 => $status,
                    'value_tier'             => $valueTiers[$noRangka],
                    'computed_at'            => date('Y-m-d H:i:s'),
                ];
            }

            $this->saveRfmSummary($rows, $klpCode, $period);
            $this->generateNbaNboOutput($rows, $klpCode, $period);

            $summary[$klpCode] = ['vehicles' => count($rows), 'statuses' => $statusCounts];
        }

        return $summary;
    }

    /**
     * @return array<string, array{frequency_count: int, monetary_total: float, last_transaction_date: ?string}>
     *         keyed by no_rangka
     */
    private function aggregate(string $klpCode, string $cutoff8y): array
    {
        $nominalColumn = strtolower($klpCode); // rev.sbe / rev.grp / rev.lub

        $builder = $this->db->table('uein u')
            ->select("u.no_rangka, r.{$nominalColumn} AS nominal, u.tanggal")
            ->join('rev r', 'r.no_wo = u.no_wo', 'left')
            ->where('u.klp_code', $klpCode)
            ->where('u.no_rangka !=', '')
            ->where("(r.{$nominalColumn} IS NULL OR r.{$nominalColumn} >= " . self::MIN_NOMINAL . ')', null, false);

        $result = [];
        foreach ($builder->get()->getResultArray() as $row) {
            $noRangka = $row['no_rangka'];
            $tanggal  = $row['tanggal'];
            $nominal  = (float) $row['nominal'];

            if (!isset($result[$noRangka])) {
                $result[$noRangka] = [
                    'frequency_count'       => 0,
                    'monetary_total'        => 0.0,
                    'last_transaction_date' => null,
                ];
            }

            // Monetary is all-time (every row counts); Frequency only counts visits within the 8-year window.
            $result[$noRangka]['monetary_total'] += $nominal;
            if ($tanggal >= $cutoff8y) {
                $result[$noRangka]['frequency_count']++;
            }
            if ($result[$noRangka]['last_transaction_date'] === null || $tanggal > $result[$noRangka]['last_transaction_date']) {
                $result[$noRangka]['last_transaction_date'] = $tanggal;
            }
        }

        return $result;
    }

    /**
     * Relative tertile of monetary_total within this run's distribution for one category.
     *
     * @param array<string, array{monetary_total: float}> $aggregates
     * @return array<string, string> no_rangka => 'Tinggi'|'Sedang'|'Rendah'
     */
    private function assignValueTiers(array $aggregates): array
    {
        $sorted = $aggregates;
        uasort($sorted, static fn (array $a, array $b) => $a['monetary_total'] <=> $b['monetary_total']);

        $keys = array_keys($sorted);
        $n    = count($keys);

        $tiers = [];
        foreach ($keys as $i => $noRangka) {
            if ($i < intdiv($n, 3)) {
                $tiers[$noRangka] = 'Rendah';
            } elseif ($i < intdiv(2 * $n, 3)) {
                $tiers[$noRangka] = 'Sedang';
            } else {
                $tiers[$noRangka] = 'Tinggi';
            }
        }

        return $tiers;
    }

    private function determineStatus(string $lastTransactionDate, string $today): string
    {
        $last = new DateTime($lastTransactionDate);
        $ref  = new DateTime($today);

        if ($ref <= (clone $last)->modify('+12 months')) {
            return 'Aktif';
        }
        if ($ref <= (clone $last)->modify('+18 months')) {
            return 'Pasif1';
        }
        if ($ref <= (clone $last)->modify('+24 months')) {
            return 'Pasif2';
        }

        return 'Pasif3';
    }

    /**
     * aggregate() recomputes the FULL vehicle set for this klp_code+period from scratch every run,
     * so any row left over in the table for this klp_code+period that ISN'T in $rows belongs to a
     * vehicle that no longer qualifies (e.g. dropped below the Rp50k floor) -- delete before
     * inserting so stale rows don't linger under the same (no_rangka, klp_code, period) key.
     */
    private function saveRfmSummary(array $rows, string $klpCode, string $period): void
    {
        $this->db->table('rfm_summary')
            ->where('klp_code', $klpCode)
            ->where('period', $period)
            ->delete();

        if ($rows === []) {
            return;
        }

        $model = new RfmSummaryModel();
        foreach (array_chunk($rows, 500) as $chunk) {
            $model->upsertBatch($chunk);
        }
    }

    private function generateNbaNboOutput(array $rfmRows, string $klpCode, string $period): void
    {
        $this->db->table('nba_nbo_output')
            ->where('klp_code', $klpCode)
            ->where('period', $period)
            ->delete();

        if ($rfmRows === []) {
            return;
        }

        $ruleModel = new NbaNboRuleModel();
        $rules     = [];
        foreach ($ruleModel->findAll() as $rule) {
            $rules[$rule['klp_code'] . '|' . $rule['status'] . '|' . $rule['value_tier']] = $rule;
        }

        $now  = date('Y-m-d H:i:s');
        $rows = [];

        foreach ($rfmRows as $rfm) {
            $ruleKey = $rfm['klp_code'] . '|' . $rfm['status'] . '|' . $rfm['value_tier'];
            $rule    = $rules[$ruleKey] ?? null;

            $rows[] = [
                'no_rangka'       => $rfm['no_rangka'],
                'klp_code'        => $rfm['klp_code'],
                'period'          => $period,
                'status'          => $rfm['status'],
                'value_tier'      => $rfm['value_tier'],
                'nba_channel'     => $rule['nba_channel'] ?? '',
                'nba_action_text' => $rule['nba_action_text'] ?? '',
                'nbo_type'        => $rule['nbo_type'] ?? '',
                'nbo_text'        => $rule['nbo_text'] ?? '',
                'generated_at'    => $now,
            ];
        }

        $outputModel = new NbaNboOutputModel();
        foreach (array_chunk($rows, 500) as $chunk) {
            $outputModel->upsertBatch($chunk);
        }
    }
}
