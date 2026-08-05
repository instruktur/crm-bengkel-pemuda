<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateRev extends Migration
{
    public function up()
    {
        // Nominal per invoice/WO. Upsert by no_wo. Tidak punya tanggal sendiri -- selalu join ke uein.tanggal via no_wo.
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'no_wo'               => ['type' => 'VARCHAR', 'constraint' => 20],
            'no_invoice'          => ['type' => 'VARCHAR', 'constraint' => 20],
            'no_polisi'           => ['type' => 'VARCHAR', 'constraint' => 15],
            'customer'            => ['type' => 'VARCHAR', 'constraint' => 150],
            'sbi'                 => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'sbe'                 => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'grp'                 => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'twc'                 => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'pds'                 => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'lub'                 => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'jasa'                => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'part'                => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'oli'                 => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'sublet'              => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'materai'             => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'grand_total'         => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'kredit'              => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'cash'                => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'netto'               => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'pajak'               => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'faktur_part'         => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'hpp_sublet'          => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'sa_code'             => ['type' => 'VARCHAR', 'constraint' => 10],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('no_wo');
        $this->forge->addKey('sa_code');
        $this->forge->createTable('rev');
    }

    public function down()
    {
        $this->forge->dropTable('rev');
    }
}
