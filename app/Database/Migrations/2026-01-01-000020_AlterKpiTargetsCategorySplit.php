<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * KPI SA target redesign (confirmed with user 2026-08-05, see docs/DATA_MODEL.md section 22):
 * PDS/SBI/TWC/SBE become individually-targetable inputs; NON CPUS and Unit Entry become
 * auto-computed from their components instead of being entered directly; GRP/LUB targets are
 * derived from (CPUS - SBE) split by an admin-editable per-month ratio (pct_grp/pct_lub);
 * RTJ target is dropped entirely (RTJ no longer tracked against a target anywhere).
 */
class AlterKpiTargetsCategorySplit extends Migration
{
    public function up()
    {
        $this->forge->addColumn('kpi_targets', [
            'target_pds' => ['type' => 'INT', 'unsigned' => true, 'default' => 0, 'after' => 'target_non_cpus'],
            'target_sbi' => ['type' => 'INT', 'unsigned' => true, 'default' => 0, 'after' => 'target_pds'],
            'target_twc' => ['type' => 'INT', 'unsigned' => true, 'default' => 0, 'after' => 'target_sbi'],
            'target_sbe' => ['type' => 'INT', 'unsigned' => true, 'default' => 0, 'after' => 'target_cpus'],
            'target_grp' => ['type' => 'INT', 'unsigned' => true, 'default' => 0, 'after' => 'target_sbe'],
            'target_lub' => ['type' => 'INT', 'unsigned' => true, 'default' => 0, 'after' => 'target_grp'],
            'pct_grp'    => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 98, 'after' => 'target_lub'],
            'pct_lub'    => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 2, 'after' => 'pct_grp'],
        ]);

        $this->forge->dropColumn('kpi_targets', 'target_rtj');
    }

    public function down()
    {
        $this->forge->addColumn('kpi_targets', [
            'target_rtj' => ['type' => 'INT', 'unsigned' => true, 'default' => 0, 'after' => 'target_non_cpus'],
        ]);

        $this->forge->dropColumn('kpi_targets', [
            'target_pds', 'target_sbi', 'target_twc', 'target_sbe', 'target_grp', 'target_lub', 'pct_grp', 'pct_lub',
        ]);
    }
}
