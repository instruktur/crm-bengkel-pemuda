<?php

namespace App\Models;

use CodeIgniter\Model;

class UserMenuPermissionModel extends Model
{
    protected $table         = 'user_menu_permissions';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['user_id', 'menu_key'];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';

    public function allowedKeysFor(int $userId): array
    {
        return $this->where('user_id', $userId)->findColumn('menu_key') ?? [];
    }

    /**
     * Replaces this user's whole permission set with $menuKeys -- called on every user
     * create/update, not just when permissions actually change, since the form always submits
     * the full checked set.
     */
    public function syncFor(int $userId, array $menuKeys): void
    {
        $this->where('user_id', $userId)->delete();

        $menuKeys = array_values(array_unique($menuKeys));
        if ($menuKeys === []) {
            return;
        }

        $now  = date('Y-m-d H:i:s');
        $rows = array_map(
            static fn (string $key) => ['user_id' => $userId, 'menu_key' => $key, 'created_at' => $now],
            $menuKeys
        );
        $this->insertBatch($rows);
    }
}
