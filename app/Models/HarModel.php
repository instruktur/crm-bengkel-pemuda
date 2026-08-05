<?php

namespace App\Models;

use CodeIgniter\Model;

class HarModel extends Model
{
    protected $table         = 'har';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'tanggal', 'sa_code', 'so', 'inv', 'jasa', 'genuine', 'non_genuine', 'sublet', 'other', 'revenue',
        'pds', 'sbi', 'twc', 'rtj', 'sbe', 'grp', 'lub', 'created_at', 'updated_at',
    ];
    protected $useTimestamps = false; // set manually before upsertBatch, see ImportSupport::stampTimestamps()
}
