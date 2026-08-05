<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateUein extends Migration
{
    public function up()
    {
        // Job line closed/invoiced. Upsert by no_wo (1 WO = 1 baris = 1 mekanik, terverifikasi dari data).
        // rate = jam terjual (flat rate), arate = jam aktual kerja mekanik. Basis KPI Mekanik & RFM (no_rangka).
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'no_wo'           => ['type' => 'VARCHAR', 'constraint' => 20],
            'tanggal'         => ['type' => 'DATE'],
            'no_polisi'       => ['type' => 'VARCHAR', 'constraint' => 15],
            'no_inv'          => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'customer'        => ['type' => 'VARCHAR', 'constraint' => 150],
            'no_rangka'       => ['type' => 'VARCHAR', 'constraint' => 30],
            'model_kendaraan' => ['type' => 'VARCHAR', 'constraint' => 150],
            'sa_code'         => ['type' => 'VARCHAR', 'constraint' => 10],
            'mech_code'       => ['type' => 'VARCHAR', 'constraint' => 10],
            'klp_code'        => ['type' => 'VARCHAR', 'constraint' => 10],
            'pekerjaan'       => ['type' => 'VARCHAR', 'constraint' => 255],
            'rate'            => ['type' => 'DECIMAL', 'constraint' => '8,2', 'default' => 0],
            'arate'           => ['type' => 'DECIMAL', 'constraint' => '8,2', 'default' => 0],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('no_wo');
        $this->forge->addKey('no_rangka');
        $this->forge->addKey('mech_code');
        $this->forge->addKey('sa_code');
        $this->forge->addKey('tanggal');
        $this->forge->addKey('klp_code');
        $this->forge->createTable('uein');
    }

    public function down()
    {
        $this->forge->dropTable('uein');
    }
}
