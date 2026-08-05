<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateServiceAdvisors extends Migration
{
    public function up()
    {
        // Kode SA (mis. 'SIG', 'JMH') diambil apa adanya dari file sumber; nama diisi manual oleh admin.
        $this->forge->addField([
            'code'       => ['type' => 'VARCHAR', 'constraint' => 10],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('code', true);
        $this->forge->createTable('service_advisors');
    }

    public function down()
    {
        $this->forge->dropTable('service_advisors');
    }
}
