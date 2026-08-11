<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Per-user report menu visibility (sidebar-only, not a server-side access control -- see
 * app/Libraries/MenuRegistry.php and app/Views/partials/sidebar.php). Admin role always sees
 * every report menu regardless of this table; it only restricts viewer accounts.
 */
class CreateUserMenuPermissions extends Migration
{
    /**
     * Every existing user gets every menu key granted, so nobody loses sidebar access the moment
     * this feature ships -- matches the "default = full access" decision. This list is a frozen
     * snapshot of the report menus that existed at migration time (deliberately not read from
     * MenuRegistry, which may change later) so a fresh install reproduces the same seed.
     */
    private const DEFAULT_MENU_KEYS = [
        'wip-aging', 'kpi-journey',
        'kpi-cabang', 'kpi-sa', 'kpi-teknisi', 'kpi-sublet-aditif',
        'sbe-next-visit', 'nba-nbo',
        'crt-vin', 'crt-vin-history',
    ];

    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'INT', 'unsigned' => true],
            'menu_key'   => ['type' => 'VARCHAR', 'constraint' => 40],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['user_id', 'menu_key']);
        $this->forge->addForeignKey('user_id', 'users', 'id', '', 'CASCADE');
        $this->forge->createTable('user_menu_permissions');

        $userIds = $this->db->table('users')->select('id')->get()->getResultArray();
        $now     = date('Y-m-d H:i:s');

        $rows = [];
        foreach ($userIds as $row) {
            foreach (self::DEFAULT_MENU_KEYS as $menuKey) {
                $rows[] = ['user_id' => $row['id'], 'menu_key' => $menuKey, 'created_at' => $now];
            }
        }
        if ($rows !== []) {
            $this->db->table('user_menu_permissions')->insertBatch($rows);
        }
    }

    public function down()
    {
        $this->forge->dropTable('user_menu_permissions');
    }
}
