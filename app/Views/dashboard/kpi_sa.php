<?php
/**
 * @var string $period
 * @var string[] $availablePeriods
 * @var array<string,array<string,float>> $bySa
 * @var array<string,float> $company
 * @var array|null $target
 * @var int $saCount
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

$saCountForTarget = ($target['jumlah_sa'] ?? 0) > 0 ? (int) $target['jumlah_sa'] : null;

// Company-level KPI cards: [key, label, group, isCurrency, targetField]
$kpiItems = [
    ['unit_entry', 'Unit Entry', 'ops', false, 'target_unit_entry'],
    ['cpus',       'CPUS',       'ops', false, 'target_cpus'],
    ['non_cpus',   'NON CPUS',   'ops', false, 'target_non_cpus'],
    ['rtj',        'RTJ',        'ops', false, 'target_rtj'],
    ['jasa',        'Jasa',         'rev', true, 'target_jasa'],
    ['genuine',     'Part Genuine', 'rev', true, 'target_genuine'],
    ['non_genuine', 'Part Non-Genuine', 'rev', true, 'target_non_genuine'],
    ['sublet',      'Sublet',       'rev', true, 'target_sublet'],
    ['revenue',     'Revenue (Total)', 'rev', true, 'target_revenue'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>KPI SA Dashboard - CRM Bengkel</title>
    <style>
        .viz-root {
            color-scheme: light;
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
        .wrap { max-width: 1180px; margin: 0 auto; padding: 32px 20px 64px; }
        h1 { font-size: 1.5rem; margin: 0 0 4px; }
        h2 { font-size: 1.1rem; margin: 28px 0 4px; }
        .subtitle, .section-sub { color: var(--text-secondary); font-size: 0.88rem; margin: 0 0 16px; }

        .topnav { display: flex; align-items: center; justify-content: space-between; padding: 10px 20px; border-bottom: 1px solid var(--border); font-size: 0.85rem; color: var(--text-secondary); }
        .topnav a { color: var(--text-secondary); margin-left: 14px; }
        .topnav .brand { color: var(--text-primary); font-weight: 700; }

        .period-form { margin-bottom: 20px; }
        .period-form select { padding: 6px 10px; font-size: 0.88rem; }
        .no-target { color: var(--text-muted); font-size: 0.82rem; margin: -8px 0 16px; }

        .tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; margin-bottom: 8px; }
        .tile { background: var(--surface); border: 1px solid var(--border); border-left: 4px solid var(--tile-role); border-radius: 8px; padding: 14px 16px; }
        .tile-label { color: var(--text-secondary); font-size: 0.76rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.02em; margin-bottom: 8px; }
        .tile-value { font-size: 1.35rem; font-weight: 700; font-variant-numeric: tabular-nums; }
        .tile-target { color: var(--text-muted); font-size: 0.78rem; font-variant-numeric: tabular-nums; margin-top: 4px; }
        .tile-pct { display: inline-block; margin-top: 6px; padding: 2px 7px; border-radius: 10px; font-size: 0.74rem; font-weight: 700; color: #fff; background: var(--tile-role); }

        table { width: 100%; border-collapse: collapse; background: var(--surface); border: 1px solid var(--border); border-radius: 8px; overflow: hidden; font-size: 0.86rem; }
        th, td { padding: 8px 12px; text-align: right; border-bottom: 1px solid var(--gridline); font-variant-numeric: tabular-nums; white-space: nowrap; }
        th:first-child, td:first-child { text-align: left; font-variant-numeric: normal; }
        thead th { color: var(--text-secondary); font-weight: 600; font-size: 0.76rem; text-transform: uppercase; letter-spacing: 0.02em; border-bottom: 1px solid var(--border); }
        tbody tr:last-child td { border-bottom: none; }
        tfoot td { font-weight: 700; border-top: 1px solid var(--border); border-bottom: none; }
        .table-wrap { overflow-x: auto; border-radius: 8px; margin-bottom: 8px; }
        .pct-badge { display: inline-block; padding: 1px 6px; border-radius: 8px; font-size: 0.72rem; font-weight: 700; color: #fff; }
        .meta { color: var(--text-muted); font-size: 0.78rem; margin-top: 28px; }
    </style>
</head>
<body>
<div class="viz-root">
    <div class="topnav">
        <span class="brand">CRM Bengkel</span>
        <span>
            <?= esc(session()->get('name')) ?> (<?= esc(session()->get('role')) ?>)
            <a href="<?= site_url('dashboard/wip-aging') ?>">WIP Aging</a>
            <a href="<?= site_url('dashboard/kpi-sa') ?>">KPI SA</a>
            <a href="<?= site_url('dashboard/kpi-mech') ?>">KPI Mekanik</a>
            <a href="<?= site_url('dashboard/nba-nbo') ?>">NBA/NBO</a>
            <a href="<?= site_url('dashboard/sublet') ?>">Sublet</a>
            <a href="<?= site_url('dashboard/parts') ?>">Parts</a>
            <?php if (session()->get('role') === 'admin'): ?>
                <a href="<?= site_url('import') ?>">Import Data</a>
                <a href="<?= site_url('users') ?>">Kelola User</a>
                <a href="<?= site_url('kpi-targets') ?>">Target KPI</a>
            <?php endif; ?>
            <a href="<?= site_url('logout') ?>">Logout</a>
        </span>
    </div>
    <div class="wrap">
        <h1>KPI SA Dashboard</h1>
        <p class="subtitle">Unit Entry, CPUS/NON CPUS, RTJ, dan breakdown Revenue per Service Advisor — <?= $saCount ?> SA aktif periode ini.</p>

        <form class="period-form" method="get" action="<?= site_url('dashboard/kpi-sa') ?>">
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

        <h2>Ringkasan (semua SA)</h2>
        <p class="section-sub">Operasional (Unit Entry) dan Revenue, aktual vs target bulan ini.</p>
        <div class="tiles">
            <?php foreach ($kpiItems as [$key, $label, $group, $isCurrency, $targetField]):
                $actual = $company[$key];
                $tgt    = $target[$targetField] ?? null;
                $tgt    = $tgt !== null ? (float) $tgt : null;
                $pct    = achievement($actual, $tgt);
                $role   = achievementRole($pct);
            ?>
                <div class="tile" style="--tile-role: var(--status-<?= $role ?>)">
                    <div class="tile-label"><?= esc($label) ?></div>
                    <div class="tile-value"><?= $isCurrency ? rupiah($actual) : angka($actual) ?></div>
                    <?php if ($tgt !== null): ?>
                        <div class="tile-target">Target: <?= $isCurrency ? rupiah($tgt) : angka($tgt) ?></div>
                        <div class="tile-pct"><?= number_format($pct, 0) ?>%</div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <h2>Unit Entry per SA</h2>
        <p class="section-sub">CPUS = SBE+GRP+LUB. NON CPUS = PDS+TWC+SBI. RTJ berdiri sendiri.</p>
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>SA</th>
                    <th>Unit Entry</th>
                    <?php if ($saCountForTarget): ?><th>Target</th><th>%</th><?php endif; ?>
                    <th>CPUS</th>
                    <th>NON CPUS</th>
                    <th>RTJ</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bySa as $saCode => $row):
                    $perSaTarget = $saCountForTarget && ($target['target_unit_entry'] ?? null) !== null
                        ? ((float) $target['target_unit_entry'] / $saCountForTarget) : null;
                    $pct  = achievement($row['unit_entry'], $perSaTarget);
                    $role = achievementRole($pct);
                ?>
                    <tr>
                        <td><?= esc($saCode) ?></td>
                        <td><?= angka($row['unit_entry']) ?></td>
                        <?php if ($saCountForTarget): ?>
                            <td><?= $perSaTarget !== null ? angka($perSaTarget) : '—' ?></td>
                            <td><?php if ($pct !== null): ?><span class="pct-badge" style="background: var(--status-<?= $role ?>)"><?= number_format($pct, 0) ?>%</span><?php else: ?>—<?php endif; ?></td>
                        <?php endif; ?>
                        <td><?= angka($row['cpus']) ?></td>
                        <td><?= angka($row['non_cpus']) ?></td>
                        <td><?= angka($row['rtj']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td>Total</td>
                    <td><?= angka($company['unit_entry']) ?></td>
                    <?php if ($saCountForTarget): ?>
                        <td><?= angka((float) ($target['target_unit_entry'] ?? 0)) ?></td>
                        <td>—</td>
                    <?php endif; ?>
                    <td><?= angka($company['cpus']) ?></td>
                    <td><?= angka($company['non_cpus']) ?></td>
                    <td><?= angka($company['rtj']) ?></td>
                </tr>
            </tfoot>
        </table>
        </div>

        <h2>Revenue per SA</h2>
        <p class="section-sub">Breakdown Jasa, Part Genuine, Part Non-Genuine (termasuk Aditif), dan Sublet.</p>
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>SA</th>
                    <th>Jasa</th>
                    <th>Genuine</th>
                    <th>Non-Genuine</th>
                    <th>Sublet</th>
                    <th>Revenue</th>
                    <?php if ($saCountForTarget): ?><th>Target</th><th>%</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bySa as $saCode => $row):
                    $perSaTarget = $saCountForTarget && ($target['target_revenue'] ?? null) !== null
                        ? ((float) $target['target_revenue'] / $saCountForTarget) : null;
                    $pct  = achievement($row['revenue'], $perSaTarget);
                    $role = achievementRole($pct);
                ?>
                    <tr>
                        <td><?= esc($saCode) ?></td>
                        <td><?= rupiah($row['jasa']) ?></td>
                        <td><?= rupiah($row['genuine']) ?></td>
                        <td><?= rupiah($row['non_genuine']) ?></td>
                        <td><?= rupiah($row['sublet']) ?></td>
                        <td><?= rupiah($row['revenue']) ?></td>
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
                    <td><?= rupiah($company['jasa']) ?></td>
                    <td><?= rupiah($company['genuine']) ?></td>
                    <td><?= rupiah($company['non_genuine']) ?></td>
                    <td><?= rupiah($company['sublet']) ?></td>
                    <td><?= rupiah($company['revenue']) ?></td>
                    <?php if ($saCountForTarget): ?>
                        <td><?= rupiah((float) ($target['target_revenue'] ?? 0)) ?></td>
                        <td>—</td>
                    <?php endif; ?>
                </tr>
            </tfoot>
        </table>
        </div>

        <p class="meta">Periode: <?= esc($period) ?></p>
    </div>
</div>
</body>
</html>
