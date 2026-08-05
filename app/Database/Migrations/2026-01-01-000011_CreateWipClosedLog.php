<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWipClosedLog extends Migration
{
    public function up()
    {
        // Append-only. Diisi otomatis saat proses replace wip mendeteksi No WO yang ada di snapshot lama
        // tapi hilang di snapshot baru (= dianggap closed). Basis analisis performa closing SA dari waktu ke waktu.
        $this->forge->addField([
            'id'                   => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'no_wo'                => ['type' => 'VARCHAR', 'constraint' => 20],
            'sa_code'              => ['type' => 'VARCHAR', 'constraint' => 10],
            'no_polisi'            => ['type' => 'VARCHAR', 'constraint' => 15],
            'no_rangka'            => ['type' => 'VARCHAR', 'constraint' => 30],
            'customer'             => ['type' => 'VARCHAR', 'constraint' => 150],
            'opened_at'            => ['type' => 'DATE'],
            'detected_closed_at'   => ['type' => 'DATE'],
            'age_days_at_closing'  => ['type' => 'INT', 'unsigned' => true],
            'last_total_omset'     => ['type' => 'DECIMAL', 'constraint' => '18,2', 'null' => true],
            'logged_at'            => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('no_wo');
        $this->forge->addKey('sa_code');
        $this->forge->createTable('wip_closed_log');
    }

    public function down()
    {
        $this->forge->dropTable('wip_closed_log');
    }
}
