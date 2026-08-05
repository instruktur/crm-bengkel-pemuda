<?php

namespace App\Services\Import;

use App\Models\UeinModel;
use App\Models\ServiceAdvisorModel;
use App\Models\MechanicModel;
use CodeIgniter\Model;

class UeinImportService extends AbstractUpsertImportService
{
    protected function model(): Model
    {
        return new UeinModel();
    }

    protected function mapRow(array $sourceRow): ?array
    {
        $noWo = (string) ($sourceRow['no_wo'] ?? '');
        if ($noWo === '') {
            return null;
        }

        return [
            'no_wo'           => $noWo,
            'tanggal'         => ImportSupport::toDateString($sourceRow['tanggal'] ?? null),
            'no_polisi'       => (string) ($sourceRow['no_polisi'] ?? ''),
            'no_inv'          => (string) ($sourceRow['no_inv'] ?? ''),
            'customer'        => (string) ($sourceRow['customer'] ?? ''),
            'no_rangka'       => (string) ($sourceRow['no_rangka'] ?? ''),
            'model_kendaraan' => (string) ($sourceRow['model_kendaraan'] ?? ''),
            'sa_code'         => (string) ($sourceRow['sa'] ?? ''),
            'mech_code'       => (string) ($sourceRow['mech'] ?? ''),
            'klp_code'        => strtoupper((string) ($sourceRow['klp'] ?? '')),
            'pekerjaan'       => (string) ($sourceRow['pekerjaan'] ?? ''),
            'rate'            => ImportSupport::decimal($sourceRow['rate'] ?? null),
            'arate'           => ImportSupport::decimal($sourceRow['arate'] ?? null),
        ];
    }

    protected function syncMasters(array $mappedRow): void
    {
        (new ServiceAdvisorModel())->ensureExists($mappedRow['sa_code']);
        (new MechanicModel())->ensureExists($mappedRow['mech_code']);
    }
}
