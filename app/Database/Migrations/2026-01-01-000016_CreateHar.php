<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateHar extends Migration
{
    public function up()
    {
        // Performa harian per SA. Upsert by (tanggal, sa_code).
        // pds/sbi/twc/rtj/sbe/grp/lub = jumlah (count) job kategori tsb hari itu, totalnya = inv.
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tanggal'     => ['type' => 'DATE'],
            'sa_code'     => ['type' => 'VARCHAR', 'constraint' => 10],
            'so'          => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'inv'         => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'jasa'        => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'genuine'     => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'non_genuine' => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'sublet'      => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'other'       => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'revenue'     => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'pds'         => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'sbi'         => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'twc'         => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'rtj'         => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'sbe'         => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'grp'         => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'lub'         => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tanggal', 'sa_code']);
        $this->forge->addKey('sa_code');
        $this->forge->createTable('har');
    }

    public function down()
    {
        $this->forge->dropTable('har');
    }
}
