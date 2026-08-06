<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Services\Rfm\SbeNextVisitService;

/**
 * Usage: php spark sbe-next-visit:calculate [asOfDate]
 *   asOfDate  optional, format YYYY-MM-DD, defaults to today (mainly for testing)
 */
class SbeNextVisitCalculateCommand extends BaseCommand
{
    protected $group       = 'RFM';
    protected $name        = 'sbe-next-visit:calculate';
    protected $description = 'Predict each vehicle\'s next SBE visit from its own history and attach a cross-sell suggestion.';
    protected $usage       = 'sbe-next-visit:calculate [asOfDate=YYYY-MM-DD]';

    public function run(array $params)
    {
        $asOfDate = $params[0] ?? null;

        CLI::write('Running SBE next-visit prediction' . ($asOfDate ? " as of {$asOfDate}" : '') . ' ...');
        $start = microtime(true);

        $summary = (new SbeNextVisitService())->run($asOfDate);

        $elapsed = round(microtime(true) - $start, 2);
        CLI::write("Done in {$elapsed}s: {$summary['vehicles']} kendaraan", 'green');
        foreach ($summary['statuses'] as $status => $count) {
            CLI::write("  {$status}: {$count}");
        }
    }
}
