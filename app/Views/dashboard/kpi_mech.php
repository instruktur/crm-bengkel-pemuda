<?php
/**
 * @var string $period
 * @var string[] $availablePeriods
 * @var array<string,array<string,float>> $byMech
 * @var array<string,float> $company
 * @var float $companyRevenue
 * @var float|null $hariKerja
 * @var float|null $jamTersedia
 * @var int $mechCount
 */
function rupiah(float $v): string
{
    return 'Rp ' . number_format($v, 0, ',', '.');
}

function angka(float $v, int $decimals = 0): string
{
    return number_format($v, $decimals, ',', '.');
}

function pctOrDash(?float $v): string
{
    return $v === null ? '—' : number_format($v, 1) . '%';
}

function pctRole(?float $v): string
{
    if ($v === null) {
        return 'muted';
    }
    if ($v >= 100) {
        return 'good';
    }
    if ($v >= 90) {
        return 'warning';
    }
    if ($v >= 75) {
        return 'serious';
    }

    return 'critical';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>KPI Mekanik Dashboard - CRM Bengkel</title>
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
        .wrap { max-width: 1240px; margin: 0 auto; padding: 32px 20px 64px; }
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
        .tile-sub { color: var(--text-muted); font-size: 0.78rem; font-variant-numeric: tabular-nums; margin-top: 4px; }

        table { width: 100%; border-collapse: collapse; background: var(--surface); border: 1px solid var(--border); border-radius: 8px; overflow: hidden; font-size: 0.85rem; }
        th, td { padding: 8px 11px; text-align: right; border-bottom: 1px solid var(--gridline); font-variant-numeric: tabular-nums; white-space: nowrap; }
        th:first-child, td:first-child { text-align: left; font-variant-numeric: normal; }
        thead th { color: var(--text-secondary); font-weight: 600; font-size: 0.74rem; text-transform: uppercase; letter-spacing: 0.02em; border-bottom: 1px solid var(--border); }
        tbody tr:last-child td { border-bottom: none; }
        tfoot td { font-weight: 700; border-top: 1px solid var(--border); border-bottom: none; }
        .table-wrap { overflow-x: auto; border-radius: 8px; margin-bottom: 28px; }
        .sub { color: var(--text-muted); font-size: 0.76rem; }
        .pct-badge { display: inline-block; padding: 1px 6px; border-radius: 8px; font-size: 0.72rem; font-weight: 700; color: #fff; }
        .meta { color: var(--text-muted); font-size: 0.78rem; margin-top: 8px; }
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
            <a href="<?= site_url('dashboard/kpi-journey') ?>">Journey KPI</a>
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
        <h1>KPI Mekanik Dashboard</h1>
        <p class="subtitle">Job, jam kerja, dan produktivitas per mekanik — <?= $mechCount ?> mekanik aktif periode ini.</p>

        <form class="period-form" method="get" action="<?= site_url('dashboard/kpi-mech') ?>">
            <label for="period">Periode:</label>
            <select name="period" id="period" onchange="this.form.submit()">
                <?php foreach ($availablePeriods as $p): ?>
                    <option value="<?= esc($p) ?>" <?= $p === $period ? 'selected' : '' ?>><?= esc($p) ?></option>
                <?php endforeach; ?>
            </select>
        </form>

        <?php if ($jamTersedia === null): ?>
            <p class="no-target">Belum ada Hari Kerja di tabel Target KPI untuk periode <?= esc($period) ?> — Utilisasi &amp; Produktivitas belum bisa dihitung (Efisiensi tetap tampil, tidak butuh Jam Tersedia).</p>
        <?php else: ?>
            <p class="no-target">Jam Tersedia = <?= angka($hariKerja) ?> hari kerja × 7,25 jam = <?= angka($jamTersedia, 2) ?> jam/mekanik.</p>
        <?php endif; ?>

        <h2>Ringkasan (semua mekanik)</h2>
        <p class="section-sub">Total jam kerja dan revenue bengkel periode ini.</p>
        <div class="tiles">
            <div class="tile" style="--tile-role: var(--status-good)">
                <div class="tile-label">Rate (Jam Terjual)</div>
                <div class="tile-value"><?= angka($company['rate'], 1) ?> jam</div>
            </div>
            <div class="tile" style="--tile-role: var(--status-good)">
                <div class="tile-label">ARate (Jam Aktual)</div>
                <div class="tile-value"><?= angka($company['arate'], 1) ?> jam</div>
            </div>
            <div class="tile" style="--tile-role: var(--status-<?= pctRole($company['efisiensi']) ?>)">
                <div class="tile-label">Efisiensi</div>
                <div class="tile-value"><?= pctOrDash($company['efisiensi']) ?></div>
                <div class="tile-sub">Rate ÷ ARate</div>
            </div>
            <div class="tile" style="--tile-role: var(--status-good)">
                <div class="tile-label">Revenue (Total)</div>
                <div class="tile-value"><?= rupiah($companyRevenue) ?></div>
            </div>
        </div>

        <h2>Job &amp; Jam Kerja per Mekanik</h2>
        <p class="section-sub">Jumlah job per kategori (SBI tidak dihitung; RTJ berdiri sendiri), dan produktivitas jam kerja.</p>
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Mekanik</th>
                    <th>SBE</th>
                    <th>GRP</th>
                    <th>TWC</th>
                    <th>PDS</th>
                    <th>LUB</th>
                    <th>RTJ</th>
                    <th>Rate</th>
                    <th>ARate</th>
                    <th>Efisiensi</th>
                    <th>Utilisasi</th>
                    <th>Produktivitas</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($byMech as $mechCode => $row): ?>
                    <tr>
                        <td><?= esc($mechCode) ?></td>
                        <td><?= angka($row['cnt_sbe']) ?></td>
                        <td><?= angka($row['cnt_grp']) ?></td>
                        <td><?= angka($row['cnt_twc']) ?></td>
                        <td><?= angka($row['cnt_pds']) ?></td>
                        <td><?= angka($row['cnt_lub']) ?></td>
                        <td><?= angka($row['cnt_rtj']) ?></td>
                        <td><?= angka($row['rate'], 1) ?></td>
                        <td><?= angka($row['arate'], 1) ?></td>
                        <td><span class="pct-badge" style="background: var(--status-<?= pctRole($row['efisiensi']) ?>)"><?= pctOrDash($row['efisiensi']) ?></span></td>
                        <td><?php if ($row['utilisasi'] !== null): ?><span class="pct-badge" style="background: var(--status-<?= pctRole($row['utilisasi']) ?>)"><?= pctOrDash($row['utilisasi']) ?></span><?php else: ?>—<?php endif; ?></td>
                        <td><?php if ($row['produktivitas'] !== null): ?><span class="pct-badge" style="background: var(--status-<?= pctRole($row['produktivitas']) ?>)"><?= pctOrDash($row['produktivitas']) ?></span><?php else: ?>—<?php endif; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td>Total</td>
                    <td><?= angka($company['cnt_sbe']) ?></td>
                    <td><?= angka($company['cnt_grp']) ?></td>
                    <td><?= angka($company['cnt_twc']) ?></td>
                    <td><?= angka($company['cnt_pds']) ?></td>
                    <td><?= angka($company['cnt_lub']) ?></td>
                    <td><?= angka($company['cnt_rtj']) ?></td>
                    <td><?= angka($company['rate'], 1) ?></td>
                    <td><?= angka($company['arate'], 1) ?></td>
                    <td><?= pctOrDash($company['efisiensi']) ?></td>
                    <td>—</td>
                    <td>—</td>
                </tr>
            </tfoot>
        </table>
        </div>

        <h2>Nominal &amp; Revenue per Mekanik</h2>
        <p class="section-sub">Nominal per kategori + Jasa/Part (dari rev). Persentase dihitung terhadap Revenue total keseluruhan bengkel (<?= rupiah($companyRevenue) ?>), bukan terhadap total mekanik itu sendiri.</p>
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Mekanik</th>
                    <th>SBE</th>
                    <th>GRP</th>
                    <th>TWC</th>
                    <th>PDS</th>
                    <th>LUB</th>
                    <th>Jasa</th>
                    <th>Part</th>
                    <th>Revenue</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($byMech as $mechCode => $row): ?>
                    <tr>
                        <td><?= esc($mechCode) ?></td>
                        <td><?= rupiah($row['nominal_sbe']) ?><div class="sub"><?= pctOrDash($row['pct_sbe']) ?></div></td>
                        <td><?= rupiah($row['nominal_grp']) ?><div class="sub"><?= pctOrDash($row['pct_grp']) ?></div></td>
                        <td><?= rupiah($row['nominal_twc']) ?><div class="sub"><?= pctOrDash($row['pct_twc']) ?></div></td>
                        <td><?= rupiah($row['nominal_pds']) ?><div class="sub"><?= pctOrDash($row['pct_pds']) ?></div></td>
                        <td><?= rupiah($row['nominal_lub']) ?><div class="sub"><?= pctOrDash($row['pct_lub']) ?></div></td>
                        <td><?= rupiah($row['jasa']) ?><div class="sub"><?= pctOrDash($row['pct_jasa']) ?></div></td>
                        <td><?= rupiah($row['part']) ?><div class="sub"><?= pctOrDash($row['pct_part']) ?></div></td>
                        <td><?= rupiah($row['revenue']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td>Total</td>
                    <td><?= rupiah($company['nominal_sbe']) ?></td>
                    <td><?= rupiah($company['nominal_grp']) ?></td>
                    <td><?= rupiah($company['nominal_twc']) ?></td>
                    <td><?= rupiah($company['nominal_pds']) ?></td>
                    <td><?= rupiah($company['nominal_lub']) ?></td>
                    <td><?= rupiah($company['jasa']) ?></td>
                    <td><?= rupiah($company['part']) ?></td>
                    <td><?= rupiah($companyRevenue) ?></td>
                </tr>
            </tfoot>
        </table>
        </div>

        <p class="meta">Periode: <?= esc($period) ?></p>
    </div>
</div>
</body>
</html>
