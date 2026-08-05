<?php

namespace App\Models;

use CodeIgniter\Model;

class OilProductModel extends Model
{
    protected $table            = 'oil_products';
    protected $primaryKey       = 'id';
    protected $allowedFields    = ['kode_item', 'suffix', 'branch_code', 'nama_barang', 'liter_per_qty', 'tipe', 'grade'];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
}
