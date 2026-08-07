<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AlterKpiTargetsAddTmo extends Migration
{
    public function up()
    {
        $this->forge->addColumn('kpi_targets', [
            'target_tmo' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0, 'after' => 'target_revenue'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('kpi_targets', 'target_tmo');
    }
}
