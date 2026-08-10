<?php

namespace App\Models;

use CodeIgniter\Model;

class KpiTargetModel extends Model
{
    protected $table            = 'kpi_targets';
    protected $primaryKey       = 'id';
    protected $allowedFields    = [
        'tahun', 'bulan', 'jumlah_sa', 'hari_kerja',
        'target_pds', 'target_sbi', 'target_twc', 'target_non_cpus',
        'target_sbe', 'target_grp', 'target_lub', 'pct_grp', 'pct_lub', 'target_cpus',
        'target_unit_entry',
        'target_jasa', 'target_genuine', 'target_non_genuine', 'target_sublet', 'target_revenue',
        'target_tmo',
    ];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
}
