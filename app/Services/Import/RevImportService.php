<?php

namespace App\Services\Import;

use App\Models\RevModel;
use App\Models\ServiceAdvisorModel;
use CodeIgniter\Model;

class RevImportService extends AbstractUpsertImportService
{
    protected function model(): Model
    {
        return new RevModel();
    }

    protected function mapRow(array $sourceRow): ?array
    {
        $noWo = (string) ($sourceRow['no_wo'] ?? '');
        if ($noWo === '') {
            return null;
        }

        return [
            'no_wo'       => $noWo,
            'no_invoice'  => (string) ($sourceRow['no_invoice'] ?? ''),
            'no_polisi'   => (string) ($sourceRow['no_polisi'] ?? ''),
            'customer'    => (string) ($sourceRow['customer'] ?? ''),
            'sbi'         => ImportSupport::decimal($sourceRow['sbi'] ?? null),
            'sbe'         => ImportSupport::decimal($sourceRow['sbe'] ?? null),
            'grp'         => ImportSupport::decimal($sourceRow['grp'] ?? null),
            'twc'         => ImportSupport::decimal($sourceRow['twc'] ?? null),
            'pds'         => ImportSupport::decimal($sourceRow['pds'] ?? null),
            'lub'         => ImportSupport::decimal($sourceRow['lub'] ?? null),
            'jasa'        => ImportSupport::decimal($sourceRow['jasa'] ?? null),
            'part'        => ImportSupport::decimal($sourceRow['part'] ?? null),
            'oli'         => ImportSupport::decimal($sourceRow['oli'] ?? null),
            'sublet'      => ImportSupport::decimal($sourceRow['sublet'] ?? null),
            'materai'     => ImportSupport::decimal($sourceRow['materai'] ?? null),
            'grand_total' => ImportSupport::decimal($sourceRow['g_total'] ?? null),
            'kredit'      => ImportSupport::decimal($sourceRow['kredit'] ?? null),
            'cash'        => ImportSupport::decimal($sourceRow['cash'] ?? null),
            'netto'       => ImportSupport::decimal($sourceRow['netto'] ?? null),
            'pajak'       => ImportSupport::decimal($sourceRow['pajak'] ?? null),
            'faktur_part' => (string) ($sourceRow['faktur_part'] ?? ''),
            'hpp_sublet'  => ImportSupport::decimal($sourceRow['hpp_sublet'] ?? null),
            'sa_code'     => (string) ($sourceRow['sa'] ?? ''),
        ];
    }

    protected function syncMasters(array $mappedRow): void
    {
        (new ServiceAdvisorModel())->ensureExists($mappedRow['sa_code']);
    }
}
