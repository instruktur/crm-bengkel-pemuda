<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateNbaNboRules extends Migration
{
    public function up()
    {
        // Matriks 4 (status) x 3 (value_tier) x 3 (klp_code: SBE/GRP/LUB) = 36 baris.
        // Isi teks aksi/tawaran admin-editable, bukan hardcode di kode PHP.
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'klp_code'        => ['type' => 'VARCHAR', 'constraint' => 10],
            'status'          => ['type' => 'ENUM', 'constraint' => ['Aktif', 'Pasif1', 'Pasif2', 'Pasif3']],
            'value_tier'      => ['type' => 'ENUM', 'constraint' => ['Tinggi', 'Sedang', 'Rendah']],
            'nba_channel'     => ['type' => 'VARCHAR', 'constraint' => 30],
            'nba_action_text' => ['type' => 'TEXT'],
            'nbo_type'        => ['type' => 'VARCHAR', 'constraint' => 30],
            'nbo_text'        => ['type' => 'TEXT'],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['klp_code', 'status', 'value_tier']);
        $this->forge->createTable('nba_nbo_rules');

        // Seed 12 kombinasi status x value_tier untuk tiap kategori (SBE/GRP/LUB), memakai template yang sudah disepakati.
        $now = date('Y-m-d H:i:s');
        $template = [
            ['status' => 'Aktif',  'value_tier' => 'Tinggi', 'nba_channel' => 'WA Blast',   'nba_action_text' => 'Apresiasi pelanggan aktif bernilai tinggi', 'nbo_type' => 'Bundling', 'nbo_text' => 'Upsell paket bundling premium'],
            ['status' => 'Aktif',  'value_tier' => 'Sedang', 'nba_channel' => 'WA Blast',   'nba_action_text' => 'Reminder servis berikutnya', 'nbo_type' => 'Bundling', 'nbo_text' => 'Tawaran bundling ringan'],
            ['status' => 'Aktif',  'value_tier' => 'Rendah', 'nba_channel' => 'WA Blast',   'nba_action_text' => 'Reminder servis berikutnya', 'nbo_type' => 'Diskon', 'nbo_text' => 'Promo umum'],
            ['status' => 'Pasif1', 'value_tier' => 'Tinggi', 'nba_channel' => 'Call SA',    'nba_action_text' => 'Follow-up personal, jangan sampai lepas', 'nbo_type' => 'Voucher', 'nbo_text' => 'Tawaran menarik/voucher khusus'],
            ['status' => 'Pasif1', 'value_tier' => 'Sedang', 'nba_channel' => 'WA Blast',   'nba_action_text' => 'Reminder kembali servis', 'nbo_type' => 'Diskon', 'nbo_text' => 'Voucher diskon menengah'],
            ['status' => 'Pasif1', 'value_tier' => 'Rendah', 'nba_channel' => 'WA Blast',   'nba_action_text' => 'Reminder standar', 'nbo_type' => 'Diskon', 'nbo_text' => 'Reminder standar tanpa promo khusus'],
            ['status' => 'Pasif2', 'value_tier' => 'Tinggi', 'nba_channel' => 'Call SA',    'nba_action_text' => 'Follow-up prioritas tinggi', 'nbo_type' => 'Free Check', 'nbo_text' => 'Free check/inspeksi + diskon besar'],
            ['status' => 'Pasif2', 'value_tier' => 'Sedang', 'nba_channel' => 'WA Blast',   'nba_action_text' => 'Follow-up reminder', 'nbo_type' => 'Voucher', 'nbo_text' => 'Voucher/diskon menengah'],
            ['status' => 'Pasif2', 'value_tier' => 'Rendah', 'nba_channel' => 'WA Blast',   'nba_action_text' => 'Reminder promo', 'nbo_type' => 'Diskon', 'nbo_text' => 'Promo diskon'],
            ['status' => 'Pasif3', 'value_tier' => 'Tinggi', 'nba_channel' => 'Call SA',    'nba_action_text' => 'Win-back personal oleh SA/manajemen', 'nbo_type' => 'Voucher', 'nbo_text' => 'Penawaran win-back terbaik'],
            ['status' => 'Pasif3', 'value_tier' => 'Sedang', 'nba_channel' => 'WA Blast',   'nba_action_text' => 'Win-back agresif', 'nbo_type' => 'Voucher', 'nbo_text' => 'Voucher/paket besar'],
            ['status' => 'Pasif3', 'value_tier' => 'Rendah', 'nba_channel' => 'WA Blast',   'nba_action_text' => 'Win-back massal, biaya rendah', 'nbo_type' => 'Diskon', 'nbo_text' => 'Promo umum'],
        ];

        $rows = [];
        foreach (['SBE', 'GRP', 'LUB'] as $klp) {
            foreach ($template as $t) {
                $rows[] = array_merge($t, ['klp_code' => $klp, 'created_at' => $now]);
            }
        }
        $this->db->table('nba_nbo_rules')->insertBatch($rows);
    }

    public function down()
    {
        $this->forge->dropTable('nba_nbo_rules');
    }
}
