<?php

namespace App\Models;

use CodeIgniter\Model;

class InfModel extends Model
{
    protected $table         = 'inf';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'tanggal', 'no_po', 'supplier_code', 'nama_supplier', 'no_invoice_supplier',
        'no_order', 'no_invoice', 'no_polisi', 'kode_pekerjaan', 'pekerjaan', 'jumlah', 'hpp', 'harga_jual',
        'created_at', 'updated_at',
    ];
    protected $useTimestamps = false; // set manually before upsertBatch, see ImportSupport::stampTimestamps()
}
