<?php

namespace App\Services\Import;

use App\Models\PdpModel;
use App\Models\ServiceAdvisorModel;

/**
 * pdp.xlsx is a full-snapshot replace like wip, but (unlike wip) it does not trigger any
 * closing-history logging of its own -- only wip's disappearance defines "closed".
 */
class PdpImportService
{
    public function import(string $filePath): array
    {
        $sourceRows = SpreadsheetReader::readRows($filePath);

        $rows      = [];
        $saModel   = new ServiceAdvisorModel();
        $batchId   = date('YmdHis') . '_' . bin2hex(random_bytes(3));
        $now       = date('Y-m-d H:i:s');

        foreach ($sourceRows as $sourceRow) {
            $row = $this->mapRow($sourceRow);
            if ($row === null) {
                continue;
            }
            $saModel->ensureExists($row['sa_code']);
            $rows[] = $row + ['uploaded_batch_id' => $batchId, 'created_at' => $now];
        }

        $pdpModel = new PdpModel();
        $pdpModel->truncate();
        foreach (ImportSupport::chunk($rows) as $chunk) {
            $pdpModel->insertBatch($chunk);
        }

        return [
            'read'    => count($sourceRows),
            'active'  => count($rows),
            'batchId' => $batchId,
        ];
    }

    private function mapRow(array $sourceRow): ?array
    {
        $noOrder = (string) ($sourceRow['no_order'] ?? '');
        if ($noOrder === '') {
            return null;
        }

        return [
            'no_order'      => $noOrder,
            'no_polisi'     => (string) ($sourceRow['no_polisi'] ?? ''),
            'nama_customer' => (string) ($sourceRow['nama_customer'] ?? ''),
            'sa_code'       => (string) ($sourceRow['sa'] ?? ''),
            'tgl_pakai'     => ImportSupport::toDateString($sourceRow['tgl_pakai'] ?? null),
            'total_omset'   => ImportSupport::decimal($sourceRow['total_omset'] ?? null),
            'rasio'         => ImportSupport::decimalIndonesian($sourceRow['rasio'] ?? null),
        ];
    }
}
