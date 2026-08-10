<?php

namespace App\Services\Rfm;

use App\Models\SbeNextVisitOutputModel;
use CodeIgniter\Database\ConnectionInterface;
use Config\Database;
use DateTime;

/**
 * Personalized "next SBE visit" prediction, sitting alongside (not replacing) the calendar-based
 * Aktif/Pasif1-3 status from RfmCalculationService. SBE job names encode explicit KM milestones
 * ("SERVIS BERKALA 50.000 KM"), and real vehicles' visit cadence varies far more than the blunt
 * 12/18/24-month thresholds assume -- this predicts each vehicle's next visit from its OWN
 * historical interval, falling back to a 180-day (6 month) default when there's only one visit
 * on record. Also attaches a cross-sell suggestion (highest-priority Sublet/Aditif item this
 * vehicle has never received) for vehicles that are due soon or overdue.
 *
 * Gaps under MIN_REAL_INTERVAL_DAYS are dropped before averaging -- live data has vehicles with
 * two SBE entries days apart (e.g. "SERVIS BERKALA 40.000 KM" then "50.000 KM" 3 days later), which
 * is a rework/warranty redo, not a real revisit cadence, and would otherwise drag the average
 * interval down to an unrealistically-soon prediction.
 *
 * One row per vehicle (no_rangka unique) -- a rolling "current prediction" snapshot, re-upserted
 * each run, not a period-versioned history table like rfm_summary/nba_nbo_output.
 */
class SbeNextVisitService
{
    private const DEFAULT_INTERVAL_DAYS  = 180;
    private const DUE_SOON_WINDOW_DAYS   = 30;
    private const MIN_REAL_INTERVAL_DAYS = 30;

    /**
     * Combined Sublet+Aditif cross-sell priority list, from this session's attach-rate analysis
     * against SBE work orders (all <6% attach rate). Ordered by priority (highest attach rate
     * first). 'source' says which table/join to use to check whether a vehicle already received it.
     */
    private const PRIORITY_ITEMS = [
        ['jenis' => 'Sublet', 'kode' => 'NR002004000005', 'nama' => 'ENGINE CARE', 'source' => 'inf'],
        ['jenis' => 'Sublet', 'kode' => 'NR002601002904', 'nama' => 'RUBBER DOOR & HINGE TREATMENT', 'source' => 'inf'],
        ['jenis' => 'Sublet', 'kode' => 'NR002205004453', 'nama' => 'AC BERKALA - SINGLE NON OH DASHBOARD', 'source' => 'inf'],
        ['jenis' => 'Aditif', 'kode' => 'H-FSS01-SPRAY',  'nama' => 'SILICON SPRAY', 'source' => 'scc'],
        ['jenis' => 'Sublet', 'kode' => 'NR002309008238', 'nama' => 'SPOORING AVANZA, INNOVA, ALTIS & SEJENISNYA', 'source' => 'inf'],
        ['jenis' => 'Sublet', 'kode' => 'NR002207004860', 'nama' => 'CONDENSOR CLEANER', 'source' => 'inf'],
        ['jenis' => 'Sublet', 'kode' => 'NR002502001074', 'nama' => 'HYDROGEN CARBON SYSTEM', 'source' => 'inf'],
        ['jenis' => 'Aditif', 'kode' => '1-MGM19-ADTNF',  'nama' => 'Engine Flush NF', 'source' => 'scc'],
        ['jenis' => 'Sublet', 'kode' => 'NR002309008243', 'nama' => 'BALANCING RIM <=16" - 4 RODA', 'source' => 'inf'],
        ['jenis' => 'Sublet', 'kode' => 'NR002206004506', 'nama' => 'KSI - EVAPORATOR CLEANING', 'source' => 'inf'],
        ['jenis' => 'Aditif', 'kode' => '1-MEJ14-ADTGK',  'nama' => 'Grease Kaliper', 'source' => 'scc'],
        ['jenis' => 'Sublet', 'kode' => 'NR002207004856', 'nama' => 'BACK TO BLACK', 'source' => 'inf'],
        ['jenis' => 'Aditif', 'kode' => 'H-AIR AKI',      'nama' => 'AIR ACCU', 'source' => 'scc'],
        ['jenis' => 'Aditif', 'kode' => '1-MEJ03-ADICB',  'nama' => 'Injector Cleaner Bensin', 'source' => 'scc'],
        ['jenis' => 'Aditif', 'kode' => '1-MEJ01-ADTBC',  'nama' => 'BRAKE CLEANER', 'source' => 'scc'],
    ];

    private ConnectionInterface $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    /**
     * @return array{vehicles:int, statuses: array<string,int>}
     */
    public function run(?string $asOfDate = null): array
    {
        $today = $asOfDate ?? date('Y-m-d');

        $visitsByVehicle = $this->fetchSbeVisitsByVehicle();

        $rows          = [];
        $statusCounts  = ['Belum Jatuh Tempo' => 0, 'Segera Jatuh Tempo' => 0, 'Lewat Jatuh Tempo' => 0];
        $dueVehicles   = [];

        foreach ($visitsByVehicle as $noRangka => $visits) {
            $prediction = $this->predict($visits, $today);
            $statusCounts[$prediction['status']]++;

            $row = [
                'no_rangka'           => $noRangka,
                'last_sbe_date'       => $prediction['last_sbe_date'],
                'last_sbe_km'         => $prediction['last_sbe_km'],
                'avg_interval_days'   => $prediction['avg_interval_days'],
                'predicted_next_date' => $prediction['predicted_next_date'],
                'status'              => $prediction['status'],
                'upsell_jenis'        => null,
                'upsell_kode'         => null,
                'upsell_nama'         => null,
                'computed_at'         => date('Y-m-d H:i:s'),
            ];

            $rows[$noRangka] = $row;

            if ($prediction['status'] !== 'Belum Jatuh Tempo') {
                $dueVehicles[] = $noRangka;
            }
        }

        $receivedByVehicle = $this->fetchReceivedPriorityItems($dueVehicles);

        foreach ($dueVehicles as $noRangka) {
            $received = $receivedByVehicle[$noRangka] ?? [];
            foreach (self::PRIORITY_ITEMS as $item) {
                if (!in_array($item['kode'], $received, true)) {
                    $rows[$noRangka]['upsell_jenis'] = $item['jenis'];
                    $rows[$noRangka]['upsell_kode']  = $item['kode'];
                    $rows[$noRangka]['upsell_nama']  = $item['nama'];
                    break;
                }
            }
        }

        $this->save(array_values($rows));

        return ['vehicles' => count($rows), 'statuses' => $statusCounts];
    }

    /**
     * @return array<string, list<array{tanggal:string, pekerjaan:string}>> keyed by no_rangka,
     *         each list ordered by tanggal ascending
     */
    private function fetchSbeVisitsByVehicle(): array
    {
        $result = [];

        $rows = $this->db->table('uein')
            ->select('no_rangka, tanggal, pekerjaan')
            ->where('klp_code', 'SBE')
            ->where('no_rangka !=', '')
            ->orderBy('no_rangka', 'ASC')
            ->orderBy('tanggal', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $result[$row['no_rangka']][] = ['tanggal' => $row['tanggal'], 'pekerjaan' => $row['pekerjaan']];
        }

        return $result;
    }

    /**
     * @param list<array{tanggal:string, pekerjaan:string}> $visits ordered ascending by tanggal
     */
    private function predict(array $visits, string $today): array
    {
        $last     = $visits[count($visits) - 1];
        $lastDate = $last['tanggal'];
        $lastKm   = $this->parseKm($last['pekerjaan']);

        $gaps = [];
        for ($i = 1; $i < count($visits); $i++) {
            $prev = new DateTime($visits[$i - 1]['tanggal']);
            $curr = new DateTime($visits[$i]['tanggal']);
            $gap  = (int) $curr->diff($prev)->days;
            if ($gap >= self::MIN_REAL_INTERVAL_DAYS) {
                $gaps[] = $gap;
            }
        }
        $avgIntervalDays = $gaps !== [] ? (int) round(array_sum($gaps) / count($gaps)) : null;

        $intervalToUse   = $avgIntervalDays ?? self::DEFAULT_INTERVAL_DAYS;
        $predictedNext   = (new DateTime($lastDate))->modify("+{$intervalToUse} days");
        $predictedNextStr = $predictedNext->format('Y-m-d');

        $todayDt = new DateTime($today);
        if ($todayDt > $predictedNext) {
            $status = 'Lewat Jatuh Tempo';
        } elseif ($predictedNext->diff($todayDt)->days <= self::DUE_SOON_WINDOW_DAYS) {
            $status = 'Segera Jatuh Tempo';
        } else {
            $status = 'Belum Jatuh Tempo';
        }

        return [
            'last_sbe_date'       => $lastDate,
            'last_sbe_km'         => $lastKm,
            'avg_interval_days'   => $avgIntervalDays,
            'predicted_next_date' => $predictedNextStr,
            'status'              => $status,
        ];
    }

    private function parseKm(string $pekerjaan): ?int
    {
        if (preg_match('/([\d.]+)\s*KM/i', $pekerjaan, $m) !== 1) {
            return null;
        }

        return (int) str_replace('.', '', $m[1]);
    }

    /**
     * @param string[] $noRangkaList
     * @return array<string, string[]> no_rangka => list of priority kode already received
     */
    private function fetchReceivedPriorityItems(array $noRangkaList): array
    {
        if ($noRangkaList === []) {
            return [];
        }

        $result = [];

        foreach (self::PRIORITY_ITEMS as $item) {
            if ($item['source'] === 'inf') {
                $rows = $this->db->table('inf i')
                    ->select('u.no_rangka')
                    ->distinct()
                    ->join('uein u', 'u.no_wo = i.no_order')
                    ->where('i.kode_pekerjaan', $item['kode'])
                    ->whereIn('u.no_rangka', $noRangkaList)
                    ->get()
                    ->getResultArray();
            } else {
                $rows = $this->db->table('scc s')
                    ->select('u.no_rangka')
                    ->distinct()
                    ->join('uein u', 'u.no_wo = s.no_wo')
                    ->where('s.kode_item', $item['kode'])
                    ->whereIn('u.no_rangka', $noRangkaList)
                    ->get()
                    ->getResultArray();
            }

            foreach ($rows as $row) {
                $result[$row['no_rangka']][] = $item['kode'];
            }
        }

        return $result;
    }

    private function save(array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $model = new SbeNextVisitOutputModel();
        foreach (array_chunk($rows, 500) as $chunk) {
            $model->upsertBatch($chunk);
        }
    }
}
