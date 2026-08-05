<?php

namespace App\Models;

use CodeIgniter\Model;

class MechanicModel extends Model
{
    protected $table            = 'mechanics';
    protected $primaryKey       = 'code';
    protected $useAutoIncrement = false;
    protected $allowedFields    = ['code', 'name', 'active'];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    /**
     * Make sure every Mech code seen in imported data has a row here (name left null for admin to fill in later).
     */
    public function ensureExists(string $code): void
    {
        if ($code === '') {
            return;
        }
        $this->builder()->ignore(true)->insert(['code' => $code]);
    }
}
