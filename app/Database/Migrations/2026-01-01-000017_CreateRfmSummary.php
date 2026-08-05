<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateRfmSummary extends Migration
{
    public function up()
    {
        // Hasil kalkulasi RFM bulanan per (no_rangka, klp_code). Disimpan sebagai histori (bukan cuma snapshot
        // terkini) supaya tren perpindahan status pelanggan dari waktu ke waktu bisa dianalisis.
        // Filter nominal < Rp50.000 (khusus GRP) sudah diterapkan sebelum baris ini dihitung -- lihat docs/DATA_MODEL.md.
        $this->forge->addField([
            'id'                     => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'no_rangka'              => ['type' => 'VARCHAR', 'constraint' => 30],
            'klp_code'               => ['type' => 'VARCHAR', 'constraint' => 10],
            'period'                 => ['type' => 'CHAR', 'constraint' => 7], // 'YYYY-MM'
            'last_transaction_date'  => ['type' => 'DATE', 'null' => true],
            'frequency_count'        => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'monetary_total'         => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'status'                 => ['type' => 'ENUM', 'constraint' => ['Aktif', 'Pasif1', 'Pasif2', 'Pasif3']],
            'value_tier'             => ['type' => 'ENUM', 'constraint' => ['Tinggi', 'Sedang', 'Rendah']],
            'computed_at'            => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['no_rangka', 'klp_code', 'period']);
        $this->forge->addKey('period');
        $this->forge->addKey(['klp_code', 'status', 'value_tier']);
        $this->forge->createTable('rfm_summary');
    }

    public function down()
    {
        $this->forge->dropTable('rfm_summary');
    }
}
