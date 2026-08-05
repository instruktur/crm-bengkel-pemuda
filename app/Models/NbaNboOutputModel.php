<?php

namespace App\Models;

use CodeIgniter\Model;

class NbaNboOutputModel extends Model
{
    protected $table         = 'nba_nbo_output';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'no_rangka', 'klp_code', 'period', 'status', 'value_tier',
        'nba_channel', 'nba_action_text', 'nbo_type', 'nbo_text', 'generated_at',
    ];
    protected $useTimestamps = false;
}
