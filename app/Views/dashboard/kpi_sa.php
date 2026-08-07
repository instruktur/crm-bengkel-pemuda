<?php
/**
 * @var string $period
 * @var string[] $availablePeriods
 * @var array<string,array<string,float>> $bySa
 * @var array<string,float> $company
 * @var array|null $target
 * @var int $saCount
 * @var string $tab
 * @var array|null $partsBreakdown  present only when $tab is 'ban' or 'baterai'
 * @var array|null $aditifItemMatrix  present only when $tab is 'aditif'
 */
function rupiah(float $v): string
{
    return 'Rp ' . number_format($v, 0, ',', '.');
}

function angka(float $v): string
{
    return number_format($v, 0, ',', '.');
}

/** Achievement % against a target; null if no target set for this item. */
function achievement(float $actual, ?float $target): ?float
{
    if ($target === null || $target <= 0) {
        return null;
    }

    return ($actual / $target) * 100;
}

function achievementRole(?float $pct): string
{
    if ($pct === null) {
        return 'muted';
    }
    if ($pct >= 100) {
        return 'good';
    }
    if ($pct >= 90) {
        return 'warning';
    }
    if ($pct >= 75) {
        return 'serious';
    }

    return 'critical';
}

/** GAP = shortfall from target (TGT - ACT), only shown when actual is under target. */
function gapValue(?float $actual, ?float $perSaTarget): ?float
{
    if ($perSaTarget === null || $actual === null || $actual >= $perSaTarget) {
        return null;
    }

    return $perSaTarget - $actual;
}

$saCountForTarget = ($target['jumlah_sa'] ?? 0) > 0 ? (int) $target['jumlah_sa'] : null;

// KPI Unit table columns, in the confirmed display order. targetField is null where no
// individual target exists yet in kpi_targets (PDS/SBI/TWC/LUB have no individual target field) --
// those show "--" via the existing no-target pattern.
$unitColumns = [
    ['pds',         'PDS',        null],
    ['sbi',         'SBI',        null],
    ['twc',         'TWC',        null],
    ['non_cpus',    'NON CPUS',   'target_non_cpus'],
    ['sbe',         'SBE',        'target_sbe'],
    ['grp',         'GRP',        'target_grp'],
    ['lub',         'LUB',        null],
    ['cpus',        'CPUS',       'target_cpus'],
    ['unit_entry',  'Unit Entry', 'target_unit_entry'],
];

$tabs = [
    'unit-finansial' => 'Unit & Finansial',
    'sublet'         => 'Sublet',
    'aditif'         => 'Aditif',
    'ban'            => 'Ban',
    'baterai'        => 'Baterai',
    'tmo'            => 'TMO Sales',
];

function tabUrl(string $tab, string $period): string
{
    return site_url('dashboard/kpi-sa') . '?period=' . urlencode($period) . '&tab=' . urlencode($tab);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>KPI SA - CRM Bengkel</title>
    <style>
        .viz-root {
            color-scheme: light;
            display: flex; min-height: 100vh;
            --page:           #f9f9f7;
            --surface:        #fcfcfb;
            --text-primary:   #0b0b0b;
            --text-secondary: #52514e;
            --text-muted:     #898781;
            --gridline:       #e1e0d9;
            --border:         rgba(11,11,11,0.10);
            --status-good:     #0ca30c;
            --status-warning:  #fab219;
            --status-serious:  #ec835a;
            --status-critical: #d03b3b;
            --status-muted:    #898781;
        }
        @media (prefers-color-scheme: dark) {
            :root:where(:not([data-theme="light"])) .viz-root {
                color-scheme: dark;
                --page: #0d0d0d; --surface: #1a1a19; --text-primary: #ffffff;
                --text-secondary: #c3c2b7; --text-muted: #898781;
                --gridline: #2c2c2a; --border: rgba(255,255,255,0.10);
            }
        }
        :root[data-theme="dark"] .viz-root {
            color-scheme: dark;
            --page: #0d0d0d; --surface: #1a1a19; --text-primary: #ffffff;
            --text-secondary: #c3c2b7; --text-muted: #898781;
            --gridline: #2c2c2a; --border: rgba(255,255,255,0.10);
        }

        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: var(--page); color: var(--text-primary); }
        .wrap { flex: 1; min-width: 0; max-width: 1180px; margin: 0 auto; padding: 32px 20px 64px; }
        h1 { font-size: 1.5rem; margin: 0 0 4px; }
        h2 { font-size: 1.1rem; margin: 28px 0 4px; }
        .subtitle, .section-sub { color: var(--text-secondary); font-size: 0.88rem; margin: 0 0 16px; }

        .period-form { margin-bottom: 20px; }
        .period-form select { padding: 6px 10px; font-size: 0.88rem; }
        .no-target { color: var(--text-muted); font-size: 0.82rem; margin: -8px 0 16px; }

        table { width: 100%; border-collapse: collapse; background: var(--surface); border: 1px solid var(--border); border-radius: 8px; overflow: hidden; font-size: 0.86rem; }
        th, td { padding: 8px 12px; text-align: right; border-bottom: 1px solid var(--gridline); font-variant-numeric: tabular-nums; white-space: nowrap; }
        th:first-child, td:first-child { text-align: left; font-variant-numeric: normal; }
        thead th { color: var(--text-secondary); font-weight: 600; font-size: 0.76rem; text-transform: uppercase; letter-spacing: 0.02em; border-bottom: 1px solid var(--border); }
        tbody tr:last-child td { border-bottom: none; }
        tfoot td { font-weight: 700; border-top: 1px solid var(--border); border-bottom: none; }
        .table-wrap { overflow-x: auto; border-radius: 8px; margin-bottom: 8px; }
        .pct-badge { display: inline-block; padding: 1px 6px; border-radius: 8px; font-size: 0.72rem; font-weight: 700; color: #fff; }
        .meta { color: var(--text-muted); font-size: 0.78rem; margin-top: 28px; }

        table.sortable thead th { cursor: pointer; user-select: none; }
        table.sortable thead th:hover { color: var(--text-primary); }
        table.sortable thead th .sort-arrow { display: inline-block; width: 0.9em; opacity: 0.4; }
        table.sortable thead th.sort-asc .sort-arrow, table.sortable thead th.sort-desc .sort-arrow { opacity: 1; }
        table.sortable thead th.sort-asc .sort-arrow::after { content: '▲'; }
        table.sortable thead th.sort-desc .sort-arrow::after { content: '▼'; }

        .tabs { display: flex; gap: 4px; border-bottom: 1px solid var(--border); margin: 4px 0 20px; flex-wrap: wrap; }
        .tab-link { padding: 8px 14px; font-size: 0.86rem; color: var(--text-secondary); text-decoration: none; border-bottom: 2px solid transparent; }
        .tab-link:hover { color: var(--text-primary); }
        .tab-link.active { color: var(--text-primary); font-weight: 600; border-bottom-color: var(--text-primary); }
        .unmapped-note { color: var(--text-muted); font-size: 0.78rem; margin-top: 8px; }
    </style>
</head>
<body>
<div class="viz-root">
    <?= view('partials/sidebar', ['active' => 'kpi-sa']) ?>
    <div class="wrap">
        <h1>KPI SA</h1>
        <p class="subtitle">KPI per Service Advisor — <?= $saCount ?> SA aktif periode ini.</p>

        <form class="period-form" method="get" action="<?= site_url('dashboard/kpi-sa') ?>">
            <input type="hidden" name="tab" value="<?= esc($tab) ?>">
            <label for="period">Periode:</label>
            <select name="period" id="period" onchange="this.form.submit()">
                <?php foreach ($availablePeriods as $p): ?>
                    <option value="<?= esc($p) ?>" <?= $p === $period ? 'selected' : '' ?>><?= esc($p) ?></option>
                <?php endforeach; ?>
            </select>
        </form>

        <?php if ($target === null): ?>
            <p class="no-target">Belum ada target KPI untuk periode <?= esc($period) ?> — hanya menampilkan angka aktual.</p>
        <?php else: ?>
            <p class="no-target">Target besaran dibagi rata ke <?= (int) $target['jumlah_sa'] ?> SA (dari tabel Target KPI bulan ini).</p>
        <?php endif; ?>

        <div class="tabs">
            <?php foreach ($tabs as $key => $label): ?>
                <a href="<?= tabUrl($key, $period) ?>" class="tab-link<?= $tab === $key ? ' active' : '' ?>"><?= esc($label) ?></a>
            <?php endforeach; ?>
        </div>

        <?php if ($tab === 'unit-finansial'): ?>
            <h2>KPI Unit</h2>
            <p class="section-sub">CPUS = SBE+GRP+LUB. NON CPUS = PDS+SBI+TWC. Kategori dengan target ditampilkan TGT/ACT/ACH/GAP. Klik judul kolom untuk urutkan.</p>
            <div class="table-wrap">
            <table class="sortable" id="table-kpi-unit">
                <thead>
                    <tr>
                        <th rowspan="2">SA<span class="sort-arrow"></span></th>
                        <?php foreach ($unitColumns as [$key, $label, $targetField]):
                            $hasTarget = $targetField !== null && $saCountForTarget;
                        ?>
                            <?php if ($hasTarget): ?>
                                <th colspan="4"><?= esc($label) ?></th>
                            <?php else: ?>
                                <th rowspan="2"><?= esc($label) ?><span class="sort-arrow"></span></th>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <?php foreach ($unitColumns as [$key, $label, $targetField]):
                            $hasTarget = $targetField !== null && $saCountForTarget;
                        ?>
                            <?php if ($hasTarget): ?>
                                <th>TGT<span class="sort-arrow"></span></th>
                                <th>ACT<span class="sort-arrow"></span></th>
                                <th>ACH<span class="sort-arrow"></span></th>
                                <th>GAP<span class="sort-arrow"></span></th>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bySa as $saCode => $row): ?>
                        <tr>
                            <td><?= esc($saCode) ?></td>
                            <?php foreach ($unitColumns as [$key, $label, $targetField]):
                                $actual    = $row[$key];
                                $hasTarget = $targetField !== null && $saCountForTarget;
                            ?>
                                <?php if (!$hasTarget): ?>
                                    <td data-sort="<?= $actual ?>"><?= angka($actual) ?></td>
                                <?php else:
                                    $tgtBesaran  = $target[$targetField] ?? null;
                                    $perSaTarget = $tgtBesaran !== null ? ((float) $tgtBesaran / $saCountForTarget) : null;
                                    $pct         = achievement($actual, $perSaTarget);
                                    $role        = achievementRole($pct);
                                    $gap         = gapValue($actual, $perSaTarget);
                                ?>
                                    <td data-sort="<?= $perSaTarget ?? -1 ?>"><?= $perSaTarget !== null ? angka($perSaTarget) : '—' ?></td>
                                    <td data-sort="<?= $actual ?>"><?= angka($actual) ?></td>
                                    <td data-sort="<?= $pct ?? -1 ?>"><?php if ($pct !== null): ?><span class="pct-badge" style="background: var(--status-<?= $role ?>)"><?= number_format($pct, 1) ?>%</span><?php else: ?>—<?php endif; ?></td>
                                    <td data-sort="<?= $gap ?? 0 ?>"><?= $gap !== null ? angka($gap) : '—' ?></td>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td>CABANG</td>
                        <?php foreach ($unitColumns as [$key, $label, $targetField]):
                            $companyActual = $company[$key];
                            $hasTarget     = $targetField !== null && $saCountForTarget;
                        ?>
                            <?php if (!$hasTarget): ?>
                                <td><?= angka($companyActual) ?></td>
                            <?php else:
                                $companyTgt = $target[$targetField] ?? null;
                                $companyTgt = $companyTgt !== null ? (float) $companyTgt : null;
                                $pct        = achievement($companyActual, $companyTgt);
                                $role       = achievementRole($pct);
                                $gap        = gapValue($companyActual, $companyTgt);
                            ?>
                                <td><?= $companyTgt !== null ? angka($companyTgt) : '—' ?></td>
                                <td><?= angka($companyActual) ?></td>
                                <td><?php if ($pct !== null): ?><span class="pct-badge" style="background: var(--status-<?= $role ?>)"><?= number_format($pct, 0) ?>%</span><?php else: ?>—<?php endif; ?></td>
                                <td><?= $gap !== null ? angka($gap) : '—' ?></td>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tr>
                </tfoot>
            </table>
            </div>

            <?php
            // KPI Finansial columns -- Jasa/Genuine/Non-Genuine/Sublet/Revenue all have a
            // kpi_targets field, so (per the same grouped TGT/ACT/ACH/GAP treatment as KPI Unit
            // above) each gets the full group, not just Revenue as before.
            $financeColumns = [
                ['jasa',        'Labor Sales (Jasa)', 'target_jasa'],
                ['genuine',     'Part Sales',          'target_genuine'],
                ['non_genuine', 'Aditif',              'target_non_genuine'],
                ['sublet',      'Sublet',              'target_sublet'],
                ['revenue',     'Revenue',             'target_revenue'],
            ];
            ?>
            <h2>KPI Finansial</h2>
            <p class="section-sub">Breakdown Labor Sales (Jasa), Part Sales (Genuine), Aditif (Non-Genuine), Sublet, dan Revenue. Klik judul kolom untuk urutkan.</p>
            <div class="table-wrap">
            <table class="sortable" id="table-kpi-finansial">
                <thead>
                    <tr>
                        <th rowspan="2">SA<span class="sort-arrow"></span></th>
                        <?php foreach ($financeColumns as [$key, $label, $targetField]): ?>
                            <?php if ($saCountForTarget): ?>
                                <th colspan="4"><?= esc($label) ?></th>
                            <?php else: ?>
                                <th rowspan="2"><?= esc($label) ?><span class="sort-arrow"></span></th>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <?php foreach ($financeColumns as [$key, $label, $targetField]): ?>
                            <?php if ($saCountForTarget): ?>
                                <th>TGT<span class="sort-arrow"></span></th>
                                <th>ACT<span class="sort-arrow"></span></th>
                                <th>ACH<span class="sort-arrow"></span></th>
                                <th>GAP<span class="sort-arrow"></span></th>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bySa as $saCode => $row): ?>
                        <tr>
                            <td><?= esc($saCode) ?></td>
                            <?php foreach ($financeColumns as [$key, $label, $targetField]):
                                $actual = $row[$key];
                            ?>
                                <?php if (!$saCountForTarget): ?>
                                    <td data-sort="<?= $actual ?>"><?= rupiah($actual) ?></td>
                                <?php else:
                                    $tgtBesaran  = $target[$targetField] ?? null;
                                    $perSaTarget = $tgtBesaran !== null ? ((float) $tgtBesaran / $saCountForTarget) : null;
                                    $pct         = achievement($actual, $perSaTarget);
                                    $role        = achievementRole($pct);
                                    $gap         = gapValue($actual, $perSaTarget);
                                ?>
                                    <td data-sort="<?= $perSaTarget ?? -1 ?>"><?= $perSaTarget !== null ? rupiah($perSaTarget) : '—' ?></td>
                                    <td data-sort="<?= $actual ?>"><?= rupiah($actual) ?></td>
                                    <td data-sort="<?= $pct ?? -1 ?>"><?php if ($pct !== null): ?><span class="pct-badge" style="background: var(--status-<?= $role ?>)"><?= number_format($pct, 1) ?>%</span><?php else: ?>—<?php endif; ?></td>
                                    <td data-sort="<?= $gap ?? 0 ?>"><?= $gap !== null ? rupiah($gap) : '—' ?></td>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td>CABANG</td>
                        <?php foreach ($financeColumns as [$key, $label, $targetField]):
                            $companyActual = $company[$key];
                        ?>
                            <?php if (!$saCountForTarget): ?>
                                <td><?= rupiah($companyActual) ?></td>
                            <?php else:
                                $companyTgt = $target[$targetField] ?? null;
                                $companyTgt = $companyTgt !== null ? (float) $companyTgt : null;
                                $pct        = achievement($companyActual, $companyTgt);
                                $role       = achievementRole($pct);
                                $gap        = gapValue($companyActual, $companyTgt);
                            ?>
                                <td><?= $companyTgt !== null ? rupiah($companyTgt) : '—' ?></td>
                                <td><?= rupiah($companyActual) ?></td>
                                <td><?php if ($pct !== null): ?><span class="pct-badge" style="background: var(--status-<?= $role ?>)"><?= number_format($pct, 0) ?>%</span><?php else: ?>—<?php endif; ?></td>
                                <td><?= $gap !== null ? rupiah($gap) : '—' ?></td>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tr>
                </tfoot>
            </table>
            </div>

        <?php elseif ($tab === 'sublet' || $tab === 'aditif'):
            $key         = $tab === 'sublet' ? 'sublet' : 'non_genuine';
            $targetField = $tab === 'sublet' ? 'target_sublet' : 'target_non_genuine';
            $label       = $tab === 'sublet' ? 'Sublet' : 'Aditif (Non-Genuine)';
        ?>
            <h2><?= esc($label) ?> per SA</h2>
            <p class="section-sub">Diambil dari total revenue <?= esc($label) ?> per SA (tabel <code>har</code>).</p>
            <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>SA</th>
                        <th><?= esc($label) ?></th>
                        <?php if ($saCountForTarget): ?><th>Target</th><th>%</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bySa as $saCode => $row):
                        $actual      = $row[$key];
                        $perSaTarget = $saCountForTarget && ($target[$targetField] ?? null) !== null
                            ? ((float) $target[$targetField] / $saCountForTarget) : null;
                        $pct  = achievement($actual, $perSaTarget);
                        $role = achievementRole($pct);
                    ?>
                        <tr>
                            <td><?= esc($saCode) ?></td>
                            <td><?= rupiah($actual) ?></td>
                            <?php if ($saCountForTarget): ?>
                                <td><?= $perSaTarget !== null ? rupiah($perSaTarget) : '—' ?></td>
                                <td><?php if ($pct !== null): ?><span class="pct-badge" style="background: var(--status-<?= $role ?>)"><?= number_format($pct, 0) ?>%</span><?php else: ?>—<?php endif; ?></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td>Total</td>
                        <td><?= rupiah($company[$key]) ?></td>
                        <?php if ($saCountForTarget): ?><td>—</td><td>—</td><?php endif; ?>
                    </tr>
                </tfoot>
            </table>
            </div>

            <?php if ($tab === 'aditif' && $aditifItemMatrix['period'] !== null): ?>
                <h2>Chemical Monitoring</h2>
                <p class="section-sub">Qty item Aditif per SA, diatribusikan lewat nomor WO (scc → uein) — periode <?= esc($aditifItemMatrix['period']) ?>.</p>
                <div class="table-wrap">
                <table class="sortable" id="table-chemical-monitoring">
                    <thead>
                        <tr>
                            <th>No<span class="sort-arrow"></span></th>
                            <th>Kode<span class="sort-arrow"></span></th>
                            <th>Nama<span class="sort-arrow"></span></th>
                            <?php foreach ($aditifItemMatrix['saCodes'] as $saCode): ?>
                                <th><?= esc($saCode) ?><span class="sort-arrow"></span></th>
                            <?php endforeach; ?>
                            <th>SUM<span class="sort-arrow"></span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach ($aditifItemMatrix['items'] as $kode => $item): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= esc($kode) ?></td>
                                <td><?= esc($item['nama']) ?></td>
                                <?php foreach ($aditifItemMatrix['saCodes'] as $saCode):
                                    $qty = $item['bySa'][$saCode] ?? 0;
                                ?>
                                    <td data-sort="<?= $qty ?>"><?= $qty > 0 ? angka($qty) : '' ?></td>
                                <?php endforeach; ?>
                                <td data-sort="<?= $item['total'] ?>"><?= angka($item['total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3">Total</td>
                            <?php foreach ($aditifItemMatrix['saCodes'] as $saCode): ?>
                                <td><?= angka($aditifItemMatrix['saTotals'][$saCode] ?? 0) ?></td>
                            <?php endforeach; ?>
                            <td><?= angka($aditifItemMatrix['grandTotal']) ?></td>
                        </tr>
                    </tfoot>
                </table>
                </div>
                <?php if ($aditifItemMatrix['unmapped'] > 0): ?>
                    <p class="unmapped-note">Tidak teratribusi ke SA manapun (WO tidak ditemukan di data uein): <?= angka($aditifItemMatrix['unmapped']) ?> qty.</p>
                <?php endif; ?>
            <?php endif; ?>

        <?php elseif ($tab === 'ban' || $tab === 'baterai'):
            $label = $tab === 'ban' ? 'Ban' : 'Baterai';
        ?>
            <h2><?= esc($label) ?> per SA</h2>
            <p class="section-sub">Diatribusikan ke SA lewat nomor WO (scc → uein). Baris tanpa WO yang cocok masuk "Tidak Teratribusi" di bawah.</p>
            <?php if ($partsBreakdown['period'] === null): ?>
                <p class="no-target">Belum ada data <?= esc($label) ?>.</p>
            <?php else: ?>
                <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>SA</th>
                            <th>Qty</th>
                            <th>Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($partsBreakdown['bySa'] as $saCode => $row): ?>
                            <tr>
                                <td><?= esc($saCode) ?></td>
                                <td><?= angka($row['qty']) ?></td>
                                <td><?= rupiah($row['nominal']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <?php if ($partsBreakdown['unmapped']['qty'] > 0): ?>
                    <p class="unmapped-note">Tidak teratribusi ke SA manapun (WO tidak ditemukan di data uein): <?= angka($partsBreakdown['unmapped']['qty']) ?> qty, <?= rupiah($partsBreakdown['unmapped']['nominal']) ?>.</p>
                <?php endif; ?>
            <?php endif; ?>

        <?php elseif ($tab === 'tmo'): ?>
            <h2>TMO Sales per SA</h2>
            <p class="section-sub">Liter TMO (Oli) per SA, diatribusikan lewat nomor WO (scc → uein). Baris tanpa WO yang cocok masuk "Tidak Teratribusi" di bawah.</p>
            <?php if ($tmoBySa['period'] === null): ?>
                <p class="no-target">Belum ada data TMO.</p>
            <?php else:
                $tmoCompanyTotal = array_sum($tmoBySa['bySa']);
                $tmoCompanyTgt   = ($target['target_tmo'] ?? null) !== null ? (float) $target['target_tmo'] : null;
            ?>
                <div class="table-wrap">
                <table class="sortable" id="table-tmo">
                    <thead>
                        <tr>
                            <th>SA<span class="sort-arrow"></span></th>
                            <?php if ($saCountForTarget): ?>
                                <th>TGT (L)<span class="sort-arrow"></span></th>
                            <?php endif; ?>
                            <th>ACT (L)<span class="sort-arrow"></span></th>
                            <?php if ($saCountForTarget): ?>
                                <th>ACH<span class="sort-arrow"></span></th>
                                <th>GAP (L)<span class="sort-arrow"></span></th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tmoBySa['bySa'] as $saCode => $liter):
                            $perSaTarget = $saCountForTarget && $tmoCompanyTgt !== null ? ($tmoCompanyTgt / $saCountForTarget) : null;
                            $pct         = achievement($liter, $perSaTarget);
                            $role        = achievementRole($pct);
                            $gap         = gapValue($liter, $perSaTarget);
                        ?>
                            <tr>
                                <td><?= esc($saCode) ?></td>
                                <?php if ($saCountForTarget): ?>
                                    <td data-sort="<?= $perSaTarget ?? -1 ?>"><?= $perSaTarget !== null ? angka($perSaTarget) : '—' ?></td>
                                <?php endif; ?>
                                <td data-sort="<?= $liter ?>"><?= angka($liter) ?></td>
                                <?php if ($saCountForTarget): ?>
                                    <td data-sort="<?= $pct ?? -1 ?>"><?php if ($pct !== null): ?><span class="pct-badge" style="background: var(--status-<?= $role ?>)"><?= number_format($pct, 1) ?>%</span><?php else: ?>—<?php endif; ?></td>
                                    <td data-sort="<?= $gap ?? 0 ?>"><?= $gap !== null ? angka($gap) : '—' ?></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <?php
                        $pctCabang  = achievement($tmoCompanyTotal, $tmoCompanyTgt);
                        $roleCabang = achievementRole($pctCabang);
                        $gapCabang  = gapValue($tmoCompanyTotal, $tmoCompanyTgt);
                        ?>
                        <tr>
                            <td>CABANG</td>
                            <?php if ($saCountForTarget): ?>
                                <td><?= $tmoCompanyTgt !== null ? angka($tmoCompanyTgt) : '—' ?></td>
                            <?php endif; ?>
                            <td><?= angka($tmoCompanyTotal) ?></td>
                            <?php if ($saCountForTarget): ?>
                                <td><?php if ($pctCabang !== null): ?><span class="pct-badge" style="background: var(--status-<?= $roleCabang ?>)"><?= number_format($pctCabang, 0) ?>%</span><?php else: ?>—<?php endif; ?></td>
                                <td><?= $gapCabang !== null ? angka($gapCabang) : '—' ?></td>
                            <?php endif; ?>
                        </tr>
                    </tfoot>
                </table>
                </div>
                <?php if ($tmoBySa['unmappedQty'] > 0 || $tmoBySa['unmappedLiter'] > 0): ?>
                    <p class="unmapped-note">Tidak teratribusi ke SA manapun (WO tidak ditemukan di data uein): <?= angka($tmoBySa['unmappedLiter']) ?> liter. Item belum terpetakan ke master oli (tanpa konversi liter): <?= angka($tmoBySa['unmappedQty']) ?> qty.</p>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>

        <p class="meta">Periode: <?= esc($period) ?></p>
    </div>
</div>
<script>
(function () {
    function cellValue(cell) {
        if (cell.dataset.sort !== undefined) {
            return { num: parseFloat(cell.dataset.sort), text: null };
        }
        return { num: null, text: cell.textContent.trim().toLowerCase() };
    }

    function sortTable(table, colIdx, th) {
        var tbody = table.querySelector('tbody');
        var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));
        var dir = th.classList.contains('sort-asc') ? 'desc' : 'asc';

        table.querySelectorAll('thead th').forEach(function (h) {
            h.classList.remove('sort-asc', 'sort-desc');
        });
        th.classList.add(dir === 'asc' ? 'sort-asc' : 'sort-desc');

        rows.sort(function (a, b) {
            var va = cellValue(a.children[colIdx]);
            var vb = cellValue(b.children[colIdx]);
            var cmp;
            if (va.num !== null && vb.num !== null) {
                cmp = va.num - vb.num;
            } else {
                cmp = String(va.text).localeCompare(String(vb.text));
            }
            return dir === 'asc' ? cmp : -cmp;
        });

        rows.forEach(function (r) { tbody.appendChild(r); });
    }

    document.querySelectorAll('table.sortable').forEach(function (table) {
        table.querySelectorAll('thead th').forEach(function (th, idx) {
            th.addEventListener('click', function () { sortTable(table, idx, th); });
        });
    });
})();
</script>
</body>
</html>
