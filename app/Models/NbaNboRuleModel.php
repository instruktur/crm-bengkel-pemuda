<?php

namespace App\Models;

use CodeIgniter\Model;

class NbaNboRuleModel extends Model
{
    protected $table            = 'nba_nbo_rules';
    protected $primaryKey       = 'id';
    protected $allowedFields    = ['klp_code', 'status', 'value_tier', 'nba_channel', 'nba_action_text', 'nbo_type', 'nbo_text'];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    public function findRule(string $klpCode, string $status, string $valueTier): ?array
    {
        return $this->where('klp_code', $klpCode)
            ->where('status', $status)
            ->where('value_tier', $valueTier)
            ->first();
    }
}
