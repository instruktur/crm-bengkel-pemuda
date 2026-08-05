<?php

namespace App\Models;

use CodeIgniter\Model;

class RfmSummaryModel extends Model
{
    protected $table         = 'rfm_summary';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'no_rangka', 'klp_code', 'period', 'last_transaction_date',
        'frequency_count', 'monetary_total', 'status', 'value_tier', 'computed_at',
    ];
    protected $useTimestamps = false;
}
