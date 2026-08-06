<?php

namespace App\Models;

use CodeIgniter\Model;

class SbeNextVisitOutputModel extends Model
{
    protected $table            = 'sbe_next_visit_output';
    protected $primaryKey       = 'id';
    protected $allowedFields    = [
        'no_rangka', 'last_sbe_date', 'last_sbe_km', 'avg_interval_days', 'predicted_next_date',
        'status', 'upsell_jenis', 'upsell_kode', 'upsell_nama', 'computed_at',
    ];
    protected $useTimestamps    = false;
}
