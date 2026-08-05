<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateScc extends Migration
{
    public function up()
    {
        // Penjualan part (Oli/Genuine/Aditif/Non-Genuine). scc_code = [KATEGORI][DIGIT CABANG], mis. TMO1, TGP3.
        // Upsert by (no_faktur, kode_item).
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tgl_faktur'    => ['type' => 'DATE'],
            'no_faktur'     => ['type' => 'VARCHAR', 'constraint' => 20],
            'kode_cust'     => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'no_wo'         => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'kode_item'     => ['type' => 'VARCHAR', 'constraint' => 30],
            'nama_barang'   => ['type' => 'VARCHAR', 'constraint' => 150],
            'scc_code'      => ['type' => 'VARCHAR', 'constraint' => 10],
            'satuan'        => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
            'harga'         => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'qty'           => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0],
            'disc1'         => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'disc2'         => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'dpp'           => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'ppn'           => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'jumlah'        => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'harga_pokok'   => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'laba'          => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['no_faktur', 'kode_item']);
        $this->forge->addKey('kode_item');
        $this->forge->addKey('scc_code');
        $this->forge->addKey('tgl_faktur');
        $this->forge->addKey('no_wo');
        $this->forge->createTable('scc');
    }

    public function down()
    {
        $this->forge->dropTable('scc');
    }
}
