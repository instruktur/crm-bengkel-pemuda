<?php

namespace App\Services\Import;

use App\Models\SccModel;
use CodeIgniter\Model;

class SccImportService extends AbstractUpsertImportService
{
    protected function model(): Model
    {
        return new SccModel();
    }

    protected function mapRow(array $sourceRow): ?array
    {
        $noFaktur = (string) ($sourceRow['no_faktur'] ?? '');
        $kodeItem = (string) ($sourceRow['kode_item'] ?? '');
        if ($noFaktur === '' || $kodeItem === '') {
            return null; // (no_faktur, kode_item) is the upsert key -- can't upsert without both
        }

        return [
            'tgl_faktur'  => ImportSupport::toDateString($sourceRow['tgl_faktur'] ?? null),
            'no_faktur'   => $noFaktur,
            'kode_cust'   => (string) ($sourceRow['kode_cust'] ?? ''),
            'no_wo'       => (string) ($sourceRow['no_wo'] ?? ''),
            'kode_item'   => $kodeItem,
            'nama_barang' => (string) ($sourceRow['nama_barang'] ?? ''),
            // Source header is literally "SCC" -- normalizes to 'scc', holds codes like TMO1/TGP3/NGP1.
            'scc_code'    => strtoupper((string) ($sourceRow['scc'] ?? '')),
            'satuan'      => (string) ($sourceRow['satuan'] ?? ''),
            'harga'       => ImportSupport::decimal($sourceRow['harga'] ?? null),
            'qty'         => ImportSupport::decimal($sourceRow['qty'] ?? null),
            // scc.xlsx has two columns both literally named "Disc " -- SpreadsheetReader dedupes them to disc/disc_2.
            'disc1'       => ImportSupport::decimal($sourceRow['disc'] ?? null),
            'disc2'       => ImportSupport::decimal($sourceRow['disc_2'] ?? null),
            'dpp'         => ImportSupport::decimal($sourceRow['dpp'] ?? null),
            'ppn'         => ImportSupport::decimal($sourceRow['ppn'] ?? null),
            'jumlah'      => ImportSupport::decimal($sourceRow['jumlah'] ?? null),
            'harga_pokok' => ImportSupport::decimal($sourceRow['harga_pokok'] ?? null),
            'laba'        => ImportSupport::decimal($sourceRow['laba'] ?? null),
        ];
    }
}
