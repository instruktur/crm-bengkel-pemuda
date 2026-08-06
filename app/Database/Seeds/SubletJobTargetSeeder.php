<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Seeds sublet_job_targets from the distinct kode_pekerjaan/pekerjaan already present in inf
 * (verified 1:1 mapping, 65 distinct codes at seed time) -- target_qty left null (= unlimited/∞)
 * for admin to fill in later via the Target Pekerjaan Sublet admin page, same "seed known values,
 * admin fills in details" pattern as OilProductSeeder. Safe to re-run: skips codes already present.
 */
class SubletJobTargetSeeder extends Seeder
{
    public function run()
    {
        $this->db->query(
            'INSERT INTO sublet_job_targets (kode_pekerjaan, pekerjaan, created_at, updated_at)
             SELECT DISTINCT i.kode_pekerjaan, i.pekerjaan, NOW(), NOW()
             FROM inf i
             WHERE NOT EXISTS (
                 SELECT 1 FROM sublet_job_targets t WHERE t.kode_pekerjaan = i.kode_pekerjaan
             )'
        );
    }
}
