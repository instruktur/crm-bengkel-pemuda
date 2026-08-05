<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Services\Import\WipImportService;
use App\Services\Import\PdpImportService;
use App\Services\Import\UeinImportService;
use App\Services\Import\RevImportService;
use App\Services\Import\InfImportService;
use App\Services\Import\SccImportService;
use App\Services\Import\HarImportService;

/**
 * CLI helper for importing the 6L Excel exports directly from disk -- useful for testing
 * against real files and as an ops fallback if the web upload form isn't convenient.
 *
 * Usage: php spark import:file wip "data/6L wip.xlsx"
 */
class ImportFileCommand extends BaseCommand
{
    protected $group       = 'Import';
    protected $name        = 'import:file';
    protected $description = 'Import a 6L source Excel file (wip/pdp/uein/rev/inf/scc/har) from a local path.';
    protected $usage       = 'import:file <jenis> <path>';

    private const SERVICES = [
        'wip'  => WipImportService::class,
        'pdp'  => PdpImportService::class,
        'uein' => UeinImportService::class,
        'rev'  => RevImportService::class,
        'inf'  => InfImportService::class,
        'scc'  => SccImportService::class,
        'har'  => HarImportService::class,
    ];

    public function run(array $params)
    {
        $jenis = $params[0] ?? null;
        $path  = $params[1] ?? null;

        if ($jenis === null || $path === null || !isset(self::SERVICES[$jenis])) {
            CLI::error('Usage: php spark import:file <' . implode('|', array_keys(self::SERVICES)) . '> <path-to-xlsx>');
            return;
        }

        // spark runs with its CWD set to public/, so resolve relative paths against the project root.
        if (!is_file($path) && is_file(ROOTPATH . $path)) {
            $path = ROOTPATH . $path;
        }

        if (!is_file($path)) {
            CLI::error("File not found: {$path}");
            return;
        }

        CLI::write("Importing {$jenis} from {$path} ...");
        $start = microtime(true);

        $serviceClass = self::SERVICES[$jenis];
        $result       = (new $serviceClass())->import($path);

        $elapsed = round(microtime(true) - $start, 2);
        CLI::write("Done in {$elapsed}s:", 'green');
        foreach ($result as $key => $value) {
            CLI::write("  {$key}: {$value}");
        }
    }
}
