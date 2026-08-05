<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateKlpCategories extends Migration
{
    public function up()
    {
        // Glossary KLP: PDS, SBI, SBE, GRP, LUB, TWC, RTJ (kode adalah PK karena selalu tetap/dikenal di seluruh file sumber)
        $this->forge->addField([
            'code'       => ['type' => 'VARCHAR', 'constraint' => 10],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('code', true);
        $this->forge->createTable('klp_categories');

        $this->db->table('klp_categories')->insertBatch([
            ['code' => 'PDS', 'name' => 'Pre Delivery Service', 'created_at' => date('Y-m-d H:i:s')],
            ['code' => 'SBI', 'name' => 'Servis Berkala Internal', 'created_at' => date('Y-m-d H:i:s')],
            ['code' => 'SBE', 'name' => 'Servis Berkala Eksternal', 'created_at' => date('Y-m-d H:i:s')],
            ['code' => 'GRP', 'name' => 'General Repair', 'created_at' => date('Y-m-d H:i:s')],
            ['code' => 'LUB', 'name' => 'Lubing / Ganti Oli', 'created_at' => date('Y-m-d H:i:s')],
            ['code' => 'TWC', 'name' => 'Toyota Warranty Claim', 'created_at' => date('Y-m-d H:i:s')],
            ['code' => 'RTJ', 'name' => 'Retur Job', 'created_at' => date('Y-m-d H:i:s')],
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('klp_categories');
    }
}
