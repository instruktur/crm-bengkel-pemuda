<?php

namespace App\Controllers;

use App\Models\SubletJobTargetModel;

class SubletJobTargetController extends BaseController
{
    public function index()
    {
        $rows = (new SubletJobTargetModel())->orderBy('pekerjaan', 'ASC')->findAll();

        return view('sublet_job_targets/index', ['rows' => $rows]);
    }

    public function editForm(int $id)
    {
        $model = new SubletJobTargetModel();
        $row   = $model->find($id);

        if ($row === null) {
            return redirect()->to('/sublet-job-targets')->with('error', 'Pekerjaan tidak ditemukan.');
        }

        return view('sublet_job_targets/form', ['row' => $row]);
    }

    public function save(int $id)
    {
        $model = new SubletJobTargetModel();
        $row   = $model->find($id);

        if ($row === null) {
            return redirect()->to('/sublet-job-targets')->with('error', 'Pekerjaan tidak ditemukan.');
        }

        $value = trim((string) $this->request->getPost('target_qty'));
        $model->update($id, ['target_qty' => $value === '' ? null : (int) $value]);

        return redirect()->to('/sublet-job-targets')->with('success', "Target \"{$row['pekerjaan']}\" berhasil disimpan.");
    }
}
