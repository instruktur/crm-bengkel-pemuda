<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateMechanics extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'code'       => ['type' => 'VARCHAR', 'constraint' => 10],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('code', true);
        $this->forge->createTable('mechanics');
    }

    public function down()
    {
        $this->forge->dropTable('mechanics');
    }
}
