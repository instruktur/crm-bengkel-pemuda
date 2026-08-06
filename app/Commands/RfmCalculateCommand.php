<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Services\Rfm\RfmCalculationService;
use App\Services\Rfm\SbeNextVisitService;

/**
 * Usage: php spark rfm:calculate [period] [asOfDate]
 *   period    optional, format YYYY-MM, defaults to current month
 *   asOfDate  optional, format YYYY-MM-DD, defaults to today (mainly for testing past periods)
 */
class RfmCalculateCommand extends BaseCommand
{
    protected $group       = 'RFM';
    protected $name        = 'rfm:calculate';
    protected $description = 'Calculate monthly RFM status/value-tier per no_rangka and generate NBA/NBO output.';
    protected $usage       = 'rfm:calculate [period=YYYY-MM] [asOfDate=YYYY-MM-DD]';

    public function run(array $params)
    {
        $period   = $params[0] ?? null;
        $asOfDate = $params[1] ?? null;

        CLI::write('Running RFM calculation' . ($period ? " for period {$period}" : ' for current month') . ' ...');
        $start = microtime(true);

        $summary = (new RfmCalculationService())->run($period, $asOfDate);

        $elapsed = round(microtime(true) - $start, 2);
        CLI::write("Done in {$elapsed}s:", 'green');

        foreach ($summary as $klpCode => $data) {
            CLI::write("  {$klpCode}: {$data['vehicles']} kendaraan");
            foreach ($data['statuses'] as $status => $count) {
                CLI::write("    {$status}: {$count}");
            }
        }

        CLI::write('Running SBE next-visit prediction ...');
        $nextVisitStart   = microtime(true);
        $nextVisitSummary = (new SbeNextVisitService())->run($asOfDate);
        $nextVisitElapsed = round(microtime(true) - $nextVisitStart, 2);

        CLI::write("Done in {$nextVisitElapsed}s: {$nextVisitSummary['vehicles']} kendaraan", 'green');
        foreach ($nextVisitSummary['statuses'] as $status => $count) {
            CLI::write("  {$status}: {$count}");
        }
    }
}
