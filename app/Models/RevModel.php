<?php

namespace App\Models;

use CodeIgniter\Model;

class RevModel extends Model
{
    protected $table         = 'rev';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'no_wo', 'no_invoice', 'no_polisi', 'customer',
        'sbi', 'sbe', 'grp', 'twc', 'pds', 'lub', 'jasa', 'part', 'oli', 'sublet', 'materai',
        'grand_total', 'kredit', 'cash', 'netto', 'pajak', 'faktur_part', 'hpp_sublet', 'sa_code',
        'created_at', 'updated_at',
    ];
    protected $useTimestamps = false; // set manually before upsertBatch, see ImportSupport::stampTimestamps()
}
