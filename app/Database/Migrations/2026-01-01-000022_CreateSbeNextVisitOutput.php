<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSbeNextVisitOutput extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'no_rangka'           => ['type' => 'VARCHAR', 'constraint' => 30],
            'last_sbe_date'       => ['type' => 'DATE'],
            'last_sbe_km'         => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'avg_interval_days'   => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'predicted_next_date' => ['type' => 'DATE'],
            'status'              => ['type' => 'VARCHAR', 'constraint' => 20],
            'upsell_jenis'        => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
            'upsell_kode'         => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'upsell_nama'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'computed_at'         => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('no_rangka');
        $this->forge->addKey('status');
        $this->forge->createTable('sbe_next_visit_output');
    }

    public function down()
    {
        $this->forge->dropTable('sbe_next_visit_output');
    }
}
