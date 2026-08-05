<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateInf extends Migration
{
    public function up()
    {
        // Penjualan sublet, semua baris sudah closed/final. Upsert by (no_invoice, kode_pekerjaan).
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tanggal'             => ['type' => 'DATE'],
            'no_po'               => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'supplier_code'       => ['type' => 'VARCHAR', 'constraint' => 30],
            'nama_supplier'       => ['type' => 'VARCHAR', 'constraint' => 150],
            'no_invoice_supplier' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'no_order'            => ['type' => 'VARCHAR', 'constraint' => 20],
            'no_invoice'          => ['type' => 'VARCHAR', 'constraint' => 20],
            'no_polisi'           => ['type' => 'VARCHAR', 'constraint' => 15],
            'kode_pekerjaan'      => ['type' => 'VARCHAR', 'constraint' => 30],
            'pekerjaan'           => ['type' => 'VARCHAR', 'constraint' => 255],
            'jumlah'              => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'hpp'                 => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'harga_jual'          => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['no_invoice', 'kode_pekerjaan']);
        $this->forge->addKey('supplier_code');
        $this->forge->addKey('no_order');
        $this->forge->addKey('kode_pekerjaan');
        $this->forge->addKey('tanggal');
        $this->forge->createTable('inf');
    }

    public function down()
    {
        $this->forge->dropTable('inf');
    }
}
