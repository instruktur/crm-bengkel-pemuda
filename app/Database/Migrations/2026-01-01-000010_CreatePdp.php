<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePdp extends Migration
{
    public function up()
    {
        // Snapshot potensi revenue order terbuka -- di-replace penuh tiap upload, join ke wip via no_order = wip.no_wo.
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'no_order'          => ['type' => 'VARCHAR', 'constraint' => 20],
            'no_polisi'         => ['type' => 'VARCHAR', 'constraint' => 15],
            'nama_customer'     => ['type' => 'VARCHAR', 'constraint' => 150],
            'sa_code'           => ['type' => 'VARCHAR', 'constraint' => 10],
            'tgl_pakai'         => ['type' => 'DATE', 'null' => true],
            'total_omset'       => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'rasio'             => ['type' => 'DECIMAL', 'constraint' => '8,2', 'null' => true],
            'uploaded_batch_id' => ['type' => 'VARCHAR', 'constraint' => 40],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('no_order');
        $this->forge->addKey('sa_code');
        $this->forge->createTable('pdp');
    }

    public function down()
    {
        $this->forge->dropTable('pdp');
    }
}
