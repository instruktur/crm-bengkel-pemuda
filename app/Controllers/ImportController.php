<?php

namespace App\Controllers;

use App\Services\Import\WipImportService;
use App\Services\Import\PdpImportService;
use App\Services\Import\UeinImportService;
use App\Services\Import\RevImportService;
use App\Services\Import\InfImportService;
use App\Services\Import\SccImportService;
use App\Services\Import\HarImportService;

class ImportController extends BaseController
{
    /** @var array<string, class-string> */
    private const SERVICES = [
        'wip'  => WipImportService::class,
        'pdp'  => PdpImportService::class,
        'uein' => UeinImportService::class,
        'rev'  => RevImportService::class,
        'inf'  => InfImportService::class,
        'scc'  => SccImportService::class,
        'har'  => HarImportService::class,
    ];

    public function index()
    {
        return view('import/index', ['jenisList' => array_keys(self::SERVICES)]);
    }

    public function upload()
    {
        $jenis = $this->request->getPost('jenis');
        $file  = $this->request->getFile('file');

        if (!isset(self::SERVICES[$jenis])) {
            return redirect()->to('/import')->with('error', 'Jenis file tidak dikenali.');
        }

        if ($file === null || !$file->isValid()) {
            return redirect()->to('/import')->with('error', 'File tidak valid atau gagal diupload.');
        }

        if (strtolower($file->getClientExtension()) !== 'xlsx') {
            return redirect()->to('/import')->with('error', 'File harus berformat .xlsx.');
        }

        $tempPath = $file->getTempName();

        try {
            $serviceClass = self::SERVICES[$jenis];
            $result       = (new $serviceClass())->import($tempPath);
        } catch (\Throwable $e) {
            log_message('error', 'Import {jenis} gagal: {msg}', ['jenis' => $jenis, 'msg' => $e->getMessage()]);
            return redirect()->to('/import')->with('error', 'Import gagal: ' . $e->getMessage());
        }

        return redirect()->to('/import')->with('success', "Import {$jenis} selesai.")->with('result', $result);
    }
}
