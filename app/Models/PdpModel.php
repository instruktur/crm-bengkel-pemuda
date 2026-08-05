<?php

namespace App\Models;

use CodeIgniter\Model;

class PdpModel extends Model
{
    protected $table         = 'pdp';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'no_order', 'no_polisi', 'nama_customer', 'sa_code', 'tgl_pakai', 'total_omset', 'rasio', 'uploaded_batch_id',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
}
