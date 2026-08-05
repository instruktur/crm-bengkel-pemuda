<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateOilProducts extends Migration
{
    public function up()
    {
        // Master oli TMO. kode_item = kode mentah dari scc (mis. 'C-08880-80117' utk Induk, '1-08880-80117' utk Satelit).
        // suffix = bagian angka setelah prefix cabang (mis. '80117'), dipakai untuk mencocokkan produk yg sama antar cabang
        // saat nama barang di cabang Satelit ambigu/disingkat.
        // liter_per_qty: untuk item 20L yang dijual ecer per liter, nilainya 1 (bukan 20) -- lihat docs/DATA_MODEL.md.
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'kode_item'      => ['type' => 'VARCHAR', 'constraint' => 30],
            'suffix'         => ['type' => 'VARCHAR', 'constraint' => 20],
            'branch_code'    => ['type' => 'VARCHAR', 'constraint' => 10],
            'nama_barang'    => ['type' => 'VARCHAR', 'constraint' => 100],
            'liter_per_qty'  => ['type' => 'DECIMAL', 'constraint' => '6,2'],
            'tipe'           => ['type' => 'ENUM', 'constraint' => ['gasoline', 'diesel']],
            'grade'          => ['type' => 'ENUM', 'constraint' => ['sintetis', 'full_sintetis'], 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('kode_item');
        $this->forge->addKey('suffix');
        $this->forge->createTable('oil_products');
    }

    public function down()
    {
        $this->forge->dropTable('oil_products');
    }
}
