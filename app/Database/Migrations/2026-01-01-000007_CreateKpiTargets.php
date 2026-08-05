<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateKpiTargets extends Migration
{
    public function up()
    {
        // Satu baris per bulan, disiapkan untuk 1 tahun penuh agar tren & YTD bisa dilihat.
        // jumlah_sa & hari_kerja diisi manual per bulan (bisa berbeda tiap bulan).
        // Target per-SA = target besaran / jumlah_sa. Jam Tersedia mekanik = hari_kerja x 7.25.
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tahun'               => ['type' => 'SMALLINT', 'unsigned' => true],
            'bulan'               => ['type' => 'TINYINT', 'unsigned' => true],
            'jumlah_sa'           => ['type' => 'INT', 'unsigned' => true],
            'hari_kerja'          => ['type' => 'DECIMAL', 'constraint' => '5,2'],
            'target_unit_entry'   => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'target_cpus'         => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'target_non_cpus'     => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'target_rtj'          => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'target_jasa'         => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'target_genuine'      => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'target_non_genuine'  => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'target_sublet'       => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'target_revenue'      => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tahun', 'bulan']);
        $this->forge->createTable('kpi_targets');
    }

    public function down()
    {
        $this->forge->dropTable('kpi_targets');
    }
}
