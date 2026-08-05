<?php

namespace App\Services\Import;

use App\Models\InfModel;
use CodeIgniter\Model;

class InfImportService extends AbstractUpsertImportService
{
    protected function model(): Model
    {
        return new InfModel();
    }

    protected function mapRow(array $sourceRow): ?array
    {
        $noInvoice     = (string) ($sourceRow['no_invoice'] ?? '');
        $kodePekerjaan = (string) ($sourceRow['kode_pekerjaan'] ?? '');
        if ($noInvoice === '' || $kodePekerjaan === '') {
            return null; // (no_invoice, kode_pekerjaan) is the upsert key -- can't upsert without both
        }

        return [
            'tanggal'             => ImportSupport::toDateString($sourceRow['tanggal'] ?? null),
            'no_po'               => (string) ($sourceRow['no_po'] ?? ''),
            'supplier_code'       => (string) ($sourceRow['supplier'] ?? ''),
            'nama_supplier'       => (string) ($sourceRow['nama_supplier'] ?? ''),
            'no_invoice_supplier' => (string) ($sourceRow['no_invoice_supplier'] ?? ''),
            'no_order'            => (string) ($sourceRow['no_order'] ?? ''),
            'no_invoice'          => $noInvoice,
            'no_polisi'           => (string) ($sourceRow['no_polisi'] ?? ''),
            'kode_pekerjaan'      => $kodePekerjaan,
            'pekerjaan'           => (string) ($sourceRow['pekerjaan'] ?? ''),
            'jumlah'              => ImportSupport::intVal($sourceRow['jumlah'] ?? null),
            'hpp'                 => ImportSupport::decimal($sourceRow['hpp'] ?? null),
            'harga_jual'          => ImportSupport::decimal($sourceRow['harga_jual'] ?? null),
        ];
    }
}
