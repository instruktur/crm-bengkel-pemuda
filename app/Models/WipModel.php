<?php

namespace App\Models;

use CodeIgniter\Model;

class WipModel extends Model
{
    protected $table         = 'wip';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'no_wo', 'tanggal', 'no_polisi', 'customer', 'no_rangka', 'model_kendaraan',
        'sa_code', 'mech_code', 'klp_code', 'pekerjaan', 'uploaded_batch_id',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
}
