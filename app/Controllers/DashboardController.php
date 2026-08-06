<?php

namespace App\Controllers;

use App\Services\Report\WipAgingReportService;
use App\Services\Report\KpiSaReportService;
use App\Services\Report\KpiMechReportService;
use App\Services\Report\KpiJourneyReportService;
use App\Services\Report\NbaNboListingService;
use App\Services\Report\SubletReportService;
use App\Services\Report\PartsReportService;

class DashboardController extends BaseController
{
    public function wipAging()
    {
        $data = (new WipAgingReportService())->generate();

        return view('dashboard/wip_aging', $data);
    }

    public function kpiSa()
    {
        $period = $this->request->getGet('period');
        $data   = (new KpiSaReportService())->generate($period ?: null);

        return view('dashboard/kpi_sa', $data);
    }

    public function kpiMech()
    {
        $period = $this->request->getGet('period');
        $data   = (new KpiMechReportService())->generate($period ?: null);

        return view('dashboard/kpi_mech', $data);
    }

    public function kpiJourney()
    {
        $tahun = $this->request->getGet('tahun');
        $data  = (new KpiJourneyReportService())->generate($tahun !== null && $tahun !== '' ? (int) $tahun : null);

        return view('dashboard/kpi_journey', $data);
    }

    public function nbaNbo()
    {
        $filters = $this->nbaNboFilters();
        $page    = max(1, (int) $this->request->getGet('page'));

        $data = (new NbaNboListingService())->generate($filters, $page);

        return view('dashboard/nba_nbo', $data);
    }

    public function nbaNboExport()
    {
        $filters = $this->nbaNboFilters();
        $rows    = (new NbaNboListingService())->fetchAllForExport($filters);

        $filename = 'nba-nbo-' . ($filters['period'] ?? 'export') . '.csv';

        $this->response->setHeader('Content-Type', 'text/csv');
        $this->response->setHeader('Content-Disposition', "attachment; filename=\"{$filename}\"");

        $out = fopen('php://temp', 'w+');
        fputcsv($out, ['No Rangka', 'No Polisi', 'Customer', 'Model Kendaraan', 'Kategori', 'Status', 'Nilai', 'Channel', 'Aksi (NBA)', 'Jenis Tawaran', 'Tawaran (NBO)']);
        foreach ($rows as $row) {
            fputcsv($out, [
                $row['no_rangka'], $row['no_polisi'], $row['customer'], $row['model_kendaraan'],
                $row['klp_code'], $row['status'], $row['value_tier'],
                $row['nba_channel'], $row['nba_action_text'], $row['nbo_type'], $row['nbo_text'],
            ]);
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return $this->response->setBody($csv);
    }

    public function sublet()
    {
        $period = $this->request->getGet('period');
        $data   = (new SubletReportService())->generate($period ?: null);

        return view('dashboard/sublet', $data);
    }

    public function parts()
    {
        $period = $this->request->getGet('period');
        $data   = (new PartsReportService())->generate($period ?: null);

        return view('dashboard/parts', $data);
    }

    private function nbaNboFilters(): array
    {
        return [
            'period'      => $this->request->getGet('period'),
            'klp_code'    => $this->request->getGet('klp_code'),
            'status'      => $this->request->getGet('status'),
            'value_tier'  => $this->request->getGet('value_tier'),
            'nba_channel' => $this->request->getGet('nba_channel'),
            'search'      => $this->request->getGet('search'),
        ];
    }
}
