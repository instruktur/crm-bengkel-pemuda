<?php

namespace App\Models;

use CodeIgniter\Model;

class WipClosedLogModel extends Model
{
    protected $table         = 'wip_closed_log';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'no_wo', 'sa_code', 'no_polisi', 'no_rangka', 'customer',
        'opened_at', 'detected_closed_at', 'age_days_at_closing', 'last_total_omset', 'logged_at',
    ];
    protected $useTimestamps = false;
}
