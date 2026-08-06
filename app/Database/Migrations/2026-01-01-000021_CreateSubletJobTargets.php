<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSubletJobTargets extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'kode_pekerjaan' => ['type' => 'VARCHAR', 'constraint' => 30],
            'pekerjaan'      => ['type' => 'VARCHAR', 'constraint' => 255],
            'target_qty'     => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('kode_pekerjaan');
        $this->forge->createTable('sublet_job_targets');
    }

    public function down()
    {
        $this->forge->dropTable('sublet_job_targets');
    }
}
