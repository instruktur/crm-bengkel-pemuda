<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateNbaNboOutput extends Migration
{
    public function up()
    {
        // Hasil gabungan rfm_summary + nba_nbo_rules per bulan -- siap pakai untuk tim marketing (WA blast / call list).
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'no_rangka'       => ['type' => 'VARCHAR', 'constraint' => 30],
            'klp_code'        => ['type' => 'VARCHAR', 'constraint' => 10],
            'period'          => ['type' => 'CHAR', 'constraint' => 7], // 'YYYY-MM'
            'status'          => ['type' => 'VARCHAR', 'constraint' => 10],
            'value_tier'      => ['type' => 'VARCHAR', 'constraint' => 10],
            'nba_channel'     => ['type' => 'VARCHAR', 'constraint' => 30],
            'nba_action_text' => ['type' => 'TEXT'],
            'nbo_type'        => ['type' => 'VARCHAR', 'constraint' => 30],
            'nbo_text'        => ['type' => 'TEXT'],
            'generated_at'    => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['no_rangka', 'klp_code', 'period']);
        $this->forge->addKey('period');
        $this->forge->addKey(['klp_code', 'status', 'value_tier']);
        $this->forge->createTable('nba_nbo_output');
    }

    public function down()
    {
        $this->forge->dropTable('nba_nbo_output');
    }
}
