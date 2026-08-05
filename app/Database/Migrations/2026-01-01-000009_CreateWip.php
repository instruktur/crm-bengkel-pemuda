<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWip extends Migration
{
    public function up()
    {
        // Snapshot order terbuka -- di-replace penuh tiap upload (lihat WipImportService).
        // uploaded_batch_id menandai proses upload yang menghasilkan baris ini, dipakai untuk diff/deteksi closing.
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'no_wo'              => ['type' => 'VARCHAR', 'constraint' => 20],
            'tanggal'            => ['type' => 'DATE'],
            'no_polisi'          => ['type' => 'VARCHAR', 'constraint' => 15],
            'customer'           => ['type' => 'VARCHAR', 'constraint' => 150],
            'no_rangka'          => ['type' => 'VARCHAR', 'constraint' => 30],
            'model_kendaraan'    => ['type' => 'VARCHAR', 'constraint' => 150],
            'sa_code'            => ['type' => 'VARCHAR', 'constraint' => 10],
            'mech_code'          => ['type' => 'VARCHAR', 'constraint' => 10],
            'klp_code'           => ['type' => 'VARCHAR', 'constraint' => 10],
            'pekerjaan'          => ['type' => 'VARCHAR', 'constraint' => 255],
            'uploaded_batch_id'  => ['type' => 'VARCHAR', 'constraint' => 40],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('no_wo');
        $this->forge->addKey('no_rangka');
        $this->forge->addKey('sa_code');
        $this->forge->createTable('wip');
    }

    public function down()
    {
        $this->forge->dropTable('wip');
    }
}
