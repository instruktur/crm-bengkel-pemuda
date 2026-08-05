<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateItemCategoryRules extends Migration
{
    public function up()
    {
        // Rule admin-editable untuk auto-tag kategori item di laporan scc (Battery, Ban, dst).
        // match_type 'kode_item_prefix' -> cocokkan awalan Kode Item (mis. '28800' utk Battery, '4265H' utk Ban TGP).
        // match_type 'nama_barang_keyword' -> cocokkan kata kunci di Nama Barang (mis. 'BAN' utk Ban NGP).
        // scc_filter membatasi rule ke kategori SCC tertentu (TGP/NGP/dst), null = berlaku untuk semua.
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'category_name' => ['type' => 'VARCHAR', 'constraint' => 50],
            'match_type'    => ['type' => 'ENUM', 'constraint' => ['kode_item_prefix', 'nama_barang_keyword']],
            'match_value'   => ['type' => 'VARCHAR', 'constraint' => 50],
            'scc_filter'    => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('item_category_rules');

        $now = date('Y-m-d H:i:s');
        $this->db->table('item_category_rules')->insertBatch([
            ['category_name' => 'Battery', 'match_type' => 'kode_item_prefix', 'match_value' => '28800', 'scc_filter' => null, 'created_at' => $now],
            ['category_name' => 'Ban', 'match_type' => 'kode_item_prefix', 'match_value' => '4265H', 'scc_filter' => 'TGP', 'created_at' => $now],
            ['category_name' => 'Ban', 'match_type' => 'nama_barang_keyword', 'match_value' => 'BAN', 'scc_filter' => 'NGP', 'created_at' => $now],
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('item_category_rules');
    }
}
