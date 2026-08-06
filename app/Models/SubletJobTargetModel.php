<?php

namespace App\Models;

use CodeIgniter\Model;

class SubletJobTargetModel extends Model
{
    protected $table            = 'sublet_job_targets';
    protected $primaryKey       = 'id';
    protected $allowedFields    = ['kode_pekerjaan', 'pekerjaan', 'target_qty'];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
}
