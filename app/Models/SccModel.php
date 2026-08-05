<?php

namespace App\Models;

use CodeIgniter\Model;

class SccModel extends Model
{
    protected $table         = 'scc';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'tgl_faktur', 'no_faktur', 'kode_cust', 'no_wo', 'kode_item', 'nama_barang', 'scc_code', 'satuan',
        'harga', 'qty', 'disc1', 'disc2', 'dpp', 'ppn', 'jumlah', 'harga_pokok', 'laba',
        'created_at', 'updated_at',
    ];
    protected $useTimestamps = false; // set manually before upsertBatch, see ImportSupport::stampTimestamps()
}
