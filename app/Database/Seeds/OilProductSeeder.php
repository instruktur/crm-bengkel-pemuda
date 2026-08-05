<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Seeds the 15-product canonical oil master (per docs/DATA_MODEL.md section 2.6), for both
 * confirmed branches (C-08880-xxxxx = Induk, 1-08880-xxxxx = Satelit). liter_per_qty for the
 * two 20L-drum products is 1 (sold "ecer"/retail per liter, not per drum) -- confirmed by user.
 * grade (sintetis/full_sintetis) is left null for admin to fill in later, also confirmed by user.
 */
class OilProductSeeder extends Seeder
{
    public function run()
    {
        $products = [
            // suffix, nama_barang (Induk naming, canonical), liter_per_qty, tipe
            ['80117', 'TMO 10W-40 SN NEWF 1L', 1,   'gasoline'],
            ['80118', 'TMO 10W-40 SN NEWF 4L', 4,   'gasoline'],
            ['80119', 'TMO 10W-40 20L',        1,   'gasoline'],
            ['80199', 'TMO 15W-40 CI-4 1LTR',  1,   'diesel'],
            ['80201', 'TMO 15W-40 CI-4 4LTR',  4,   'diesel'],
            ['84044', 'TMO 5W-30 A5/B5 CF 1L', 1,   'diesel'],
            ['84045', 'TMO 5W-30 A5/B5 CF 4L', 4,   'diesel'],
            ['85365', 'TMO 0W-20 SP GF6 4L',   4,   'gasoline'],
            ['85366', 'TMO 0W-20 SP GF6 1L',   1,   'gasoline'],
            ['85475', 'TMO5W-30 GF5 NEWF 4L',  4,   'gasoline'],
            ['85476', 'TMO5W-30 GF5 NEWF 1L',  1,   'gasoline'],
            ['85666', 'TMO 0W-16 SP GF6 1L',   1,   'gasoline'],
            ['85984', 'TMO 10W-30 SN 3.5L',    3.5, 'gasoline'],
            ['85986', 'TMO 10W-30 SN 1L',      1,   'gasoline'],
            ['86503', 'TMO 15W-40 CI-4 20L',   1,   'diesel'],
        ];

        $branches = [
            ['prefix' => 'C-08880-', 'branch_code' => 'INDUK'],
            ['prefix' => '1-08880-', 'branch_code' => 'SATELIT'],
        ];

        $now  = date('Y-m-d H:i:s');
        $rows = [];
        foreach ($products as [$suffix, $nama, $literPerQty, $tipe]) {
            foreach ($branches as $branch) {
                $rows[] = [
                    'kode_item'     => $branch['prefix'] . $suffix,
                    'suffix'        => $suffix,
                    'branch_code'   => $branch['branch_code'],
                    'nama_barang'   => $nama,
                    'liter_per_qty' => $literPerQty,
                    'tipe'          => $tipe,
                    'grade'         => null,
                    'created_at'    => $now,
                ];
            }
        }

        $this->db->table('oil_products')->ignore(true)->insertBatch($rows);
    }
}
