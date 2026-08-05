<?php

namespace App\Models;

use CodeIgniter\Model;

class UeinModel extends Model
{
    protected $table         = 'uein';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'no_wo', 'tanggal', 'no_polisi', 'no_inv', 'customer', 'no_rangka', 'model_kendaraan',
        'sa_code', 'mech_code', 'klp_code', 'pekerjaan', 'rate', 'arate', 'created_at', 'updated_at',
    ];
    protected $useTimestamps = false; // timestamps are set manually per-row before upsertBatch, see ImportSupport::stampTimestamps()
}
