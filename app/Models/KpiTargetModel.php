<?php

namespace App\Models;

use CodeIgniter\Model;

class KpiTargetModel extends Model
{
    protected $table            = 'kpi_targets';
    protected $primaryKey       = 'id';
    protected $allowedFields    = [
        'tahun', 'bulan', 'jumlah_sa', 'hari_kerja',
        'target_unit_entry', 'target_cpus', 'target_non_cpus', 'target_rtj',
        'target_jasa', 'target_genuine', 'target_non_genuine', 'target_sublet', 'target_revenue',
    ];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
}
