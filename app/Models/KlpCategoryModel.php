<?php

namespace App\Models;

use CodeIgniter\Model;

class KlpCategoryModel extends Model
{
    protected $table            = 'klp_categories';
    protected $primaryKey       = 'code';
    protected $useAutoIncrement = false;
    protected $allowedFields    = ['code', 'name'];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
}
