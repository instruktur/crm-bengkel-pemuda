<?php

namespace App\Controllers;

use App\Models\KpiTargetModel;

class KpiTargetController extends BaseController
{
    private const BULAN_NAMA = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function index()
    {
        $tahun = (int) ($this->request->getGet('tahun') ?: date('Y'));

        $rows = (new KpiTargetModel())->where('tahun', $tahun)->findAll();
        $byBulan = [];
        foreach ($rows as $row) {
            $byBulan[(int) $row['bulan']] = $row;
        }

        $months = [];
        foreach (self::BULAN_NAMA as $num => $nama) {
            $months[] = ['num' => $num, 'nama' => $nama, 'data' => $byBulan[$num] ?? null];
        }

        return view('kpi_targets/index', ['tahun' => $tahun, 'months' => $months]);
    }

    public function editForm(int $tahun, int $bulan)
    {
        if ($bulan < 1 || $bulan > 12) {
            return redirect()->to('/kpi-targets')->with('error', 'Bulan tidak valid.');
        }

        $target = (new KpiTargetModel())->where('tahun', $tahun)->where('bulan', $bulan)->first();

        return view('kpi_targets/form', [
            'tahun'      => $tahun,
            'bulan'      => $bulan,
            'bulanNama'  => self::BULAN_NAMA[$bulan],
            'target'     => $target,
        ]);
    }

    public function save(int $tahun, int $bulan)
    {
        if ($bulan < 1 || $bulan > 12) {
            return redirect()->to('/kpi-targets')->with('error', 'Bulan tidak valid.');
        }

        $model = new KpiTargetModel();

        $fields = [
            'jumlah_sa', 'hari_kerja',
            'target_unit_entry', 'target_cpus', 'target_non_cpus', 'target_rtj',
            'target_jasa', 'target_genuine', 'target_non_genuine', 'target_sublet', 'target_revenue',
        ];

        $data = ['tahun' => $tahun, 'bulan' => $bulan];
        foreach ($fields as $field) {
            $value = $this->request->getPost($field);
            $data[$field] = $value === null || $value === '' ? 0 : (float) str_replace(',', '.', $value);
        }
        // jumlah_sa is a headcount, keep it as an int-valued float for display cleanliness
        $data['jumlah_sa'] = (int) $data['jumlah_sa'];

        $existing = $model->where('tahun', $tahun)->where('bulan', $bulan)->first();
        if ($existing !== null) {
            $model->update($existing['id'], $data);
        } else {
            $model->insert($data);
        }

        return redirect()->to("/kpi-targets?tahun={$tahun}")->with('success', "Target KPI {$this->monthName($bulan)} {$tahun} berhasil disimpan.");
    }

    private function monthName(int $bulan): string
    {
        return self::BULAN_NAMA[$bulan] ?? (string) $bulan;
    }
}
