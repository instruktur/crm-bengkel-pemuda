<?php

namespace App\Services\Import;

use App\Models\WipModel;
use App\Models\PdpModel;
use App\Models\WipClosedLogModel;
use App\Models\ServiceAdvisorModel;
use App\Models\MechanicModel;

/**
 * wip.xlsx is a full-snapshot replace, not an upsert -- a WO is considered "closed" the moment
 * it stops appearing in a fresh upload (there is no explicit status field in the source data).
 * So before replacing the table, this diffs the old snapshot against the new one and logs every
 * WO that disappeared into wip_closed_log, carrying over its last-known potential revenue from pdp.
 */
class WipImportService
{
    public function import(string $filePath): array
    {
        $sourceRows = SpreadsheetReader::readRows($filePath);

        $newRows = [];
        foreach ($sourceRows as $sourceRow) {
            $row = $this->mapRow($sourceRow);
            if ($row !== null) {
                $newRows[$row['no_wo']] = $row;
            }
        }

        $wipModel = new WipModel();
        $db       = $wipModel->db;

        $db->transStart();

        $oldRows = [];
        foreach ($wipModel->findAll() as $old) {
            $oldRows[$old['no_wo']] = $old;
        }

        $closedNoWo = array_diff(array_keys($oldRows), array_keys($newRows));
        if ($closedNoWo !== []) {
            $this->logClosedOrders($closedNoWo, $oldRows);
        }

        $saModel   = new ServiceAdvisorModel();
        $mechModel = new MechanicModel();
        foreach ($newRows as $row) {
            $saModel->ensureExists($row['sa_code']);
            $mechModel->ensureExists($row['mech_code']);
        }

        $batchId = date('YmdHis') . '_' . bin2hex(random_bytes(3));
        $toInsert = array_values(array_map(
            static fn (array $row) => $row + ['uploaded_batch_id' => $batchId, 'created_at' => date('Y-m-d H:i:s')],
            $newRows
        ));

        $wipModel->truncate();
        foreach (ImportSupport::chunk($toInsert) as $chunk) {
            $wipModel->insertBatch($chunk);
        }

        $db->transComplete();

        return [
            'read'    => count($sourceRows),
            'active'  => count($newRows),
            'closed'  => count($closedNoWo),
            'batchId' => $batchId,
        ];
    }

    private function mapRow(array $sourceRow): ?array
    {
        $noWo = (string) ($sourceRow['no_wo'] ?? '');
        if ($noWo === '') {
            return null;
        }

        return [
            'no_wo'           => $noWo,
            'tanggal'         => ImportSupport::toDateString($sourceRow['tanggal'] ?? null),
            'no_polisi'       => (string) ($sourceRow['no_polisi'] ?? ''),
            'customer'        => (string) ($sourceRow['customer'] ?? ''),
            'no_rangka'       => (string) ($sourceRow['no_rangka'] ?? ''),
            'model_kendaraan' => (string) ($sourceRow['model_kendaraan'] ?? ''),
            'sa_code'         => (string) ($sourceRow['sa'] ?? ''),
            'mech_code'       => (string) ($sourceRow['mech'] ?? ''),
            'klp_code'        => strtoupper((string) ($sourceRow['klp'] ?? '')),
            'pekerjaan'       => (string) ($sourceRow['pekerjaan'] ?? ''),
        ];
    }

    private function logClosedOrders(array $closedNoWo, array $oldRows): void
    {
        $pdpModel = new PdpModel();
        $today    = date('Y-m-d');
        $now      = date('Y-m-d H:i:s');

        $logRows = [];
        foreach ($closedNoWo as $noWo) {
            $old = $oldRows[$noWo];

            $pdp         = $pdpModel->where('no_order', $noWo)->first();
            $lastOmset   = $pdp['total_omset'] ?? null;
            $openedAt    = $old['tanggal'];
            $ageDays     = $openedAt ? (int) ((strtotime($today) - strtotime($openedAt)) / 86400) : 0;

            $logRows[] = [
                'no_wo'                => $noWo,
                'sa_code'              => $old['sa_code'],
                'no_polisi'            => $old['no_polisi'],
                'no_rangka'            => $old['no_rangka'],
                'customer'             => $old['customer'],
                'opened_at'            => $openedAt,
                'detected_closed_at'   => $today,
                'age_days_at_closing'  => $ageDays,
                'last_total_omset'     => $lastOmset,
                'logged_at'            => $now,
            ];
        }

        $logModel = new WipClosedLogModel();
        foreach (ImportSupport::chunk($logRows) as $chunk) {
            $logModel->insertBatch($chunk);
        }
    }
}
