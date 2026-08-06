<?php
/**
 * @var string|null $period
 * @var string[] $availablePeriods
 * @var array $byItem
 * @var array $byVendor
 * @var array $totalItem
 * @var array $totalVendor
 */
function rupiah(float $v): string
{
    return 'Rp ' . number_format($v, 0, ',', '.');
}
function angka(float $v): string
{
    return number_format($v, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Sublet - CRM Bengkel</title>
    <style>
        .viz-root {
            color-scheme: light;
            --page: #f9f9f7; --surface: #fcfcfb; --text-primary: #0b0b0b;
            --text-secondary: #52514e; --text-muted: #898781; --gridline: #e1e0d9; --border: rgba(11,11,11,0.10);
            --status-good: #0ca30c;
        }
        @media (prefers-color-scheme: dark) {
            :root:where(:not([data-theme="light"])) .viz-root {
                color-scheme: dark; --page: #0d0d0d; --surface: #1a1a19; --text-primary: #ffffff;
                --text-secondary: #c3c2b7; --text-muted: #898781; --gridline: #2c2c2a; --border: rgba(255,255,255,0.10);
            }
        }
        :root[data-theme="dark"] .viz-root {
            color-scheme: dark; --page: #0d0d0d; --surface: #1a1a19; --text-primary: #ffffff;
            --text-secondary: #c3c2b7; --text-muted: #898781; --gridline: #2c2c2a; --border: rgba(255,255,255,0.10);
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: var(--page); color: var(--text-primary); }
        .wrap { max-width: 1080px; margin: 0 auto; padding: 32px 20px 64px; }
        h1 { font-size: 1.5rem; margin: 0 0 4px; }
        h2 { font-size: 1.1rem; margin: 28px 0 4px; }
        .subtitle, .section-sub { color: var(--text-secondary); font-size: 0.88rem; margin: 0 0 16px; }
        .topnav { display: flex; align-items: center; justify-content: space-between; padding: 10px 20px; border-bottom: 1px solid var(--border); font-size: 0.85rem; color: var(--text-secondary); }
        .topnav a { color: var(--text-secondary); margin-left: 14px; }
        .topnav .brand { color: var(--text-primary); font-weight: 700; }
        .period-form { margin-bottom: 20px; }
        .period-form select { padding: 6px 10px; font-size: 0.88rem; }
        table { width: 100%; border-collapse: collapse; background: var(--surface); border: 1px solid var(--border); border-radius: 8px; overflow: hidden; font-size: 0.86rem; }
        th, td { padding: 8px 12px; text-align: right; border-bottom: 1px solid var(--gridline); font-variant-numeric: tabular-nums; }
        th:first-child, td:first-child { text-align: left; font-variant-numeric: normal; }
        thead th { color: var(--text-secondary); font-weight: 600; font-size: 0.76rem; text-transform: uppercase; letter-spacing: 0.02em; border-bottom: 1px solid var(--border); }
        tbody tr:last-child td { border-bottom: none; }
        tfoot td { font-weight: 700; border-top: 1px solid var(--border); border-bottom: none; }
        .table-wrap { overflow-x: auto; border-radius: 8px; margin-bottom: 24px; }
        .empty { color: var(--text-muted); padding: 20px; text-align: center; }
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
            <a href="<?= site_url('dashboard/kpi-teknisi') ?>">KPI Teknisi</a>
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
        <h1>Laporan Sublet</h1>
        <p class="subtitle">Penjualan pekerjaan sublet (outsourced) dari data inf — laporan item dan vendor.</p>

        <form class="period-form" method="get" action="<?= site_url('dashboard/sublet') ?>">
            <label for="period">Periode:</label>
            <select name="period" id="period" onchange="this.form.submit()">
                <?php foreach ($availablePeriods as $p): ?>
                    <option value="<?= esc($p) ?>" <?= $p === $period ? 'selected' : '' ?>><?= esc($p) ?></option>
                <?php endforeach; ?>
            </select>
        </form>

        <?php if ($period === null): ?>
            <div class="empty">Belum ada data sublet.</div>
        <?php else: ?>
            <h2>Laporan Item</h2>
            <p class="section-sub">Penjualan sublet per jenis pekerjaan.</p>
            <div class="table-wrap">
            <table>
                <thead><tr><th>Pekerjaan</th><th>Qty</th><th>Harga Jual</th></tr></thead>
                <tbody>
                    <?php if (empty($byItem)): ?>
                        <tr><td colspan="3" class="empty">Tidak ada data.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($byItem as $row): ?>
                        <tr>
                            <td><?= esc($row['pekerjaan']) ?></td>
                            <td><?= angka((float) $row['jumlah']) ?></td>
                            <td><?= rupiah((float) $row['harga_jual']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr><td>Total</td><td><?= angka((float) $totalItem['jumlah']) ?></td><td><?= rupiah($totalItem['harga_jual']) ?></td></tr>
                </tfoot>
            </table>
            </div>

            <h2>Laporan Vendor</h2>
            <p class="section-sub">Penjualan sublet per vendor, termasuk margin (Harga Jual − HPP).</p>
            <div class="table-wrap">
            <table>
                <thead><tr><th>Vendor</th><th>Qty</th><th>HPP</th><th>Harga Jual</th><th>Margin</th></tr></thead>
                <tbody>
                    <?php if (empty($byVendor)): ?>
                        <tr><td colspan="5" class="empty">Tidak ada data.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($byVendor as $row): ?>
                        <tr>
                            <td><?= esc($row['nama_supplier']) ?></td>
                            <td><?= angka((float) $row['jumlah']) ?></td>
                            <td><?= rupiah((float) $row['hpp']) ?></td>
                            <td><?= rupiah((float) $row['harga_jual']) ?></td>
                            <td><?= rupiah((float) $row['margin']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td>Total</td>
                        <td><?= angka((float) $totalVendor['jumlah']) ?></td>
                        <td><?= rupiah($totalVendor['hpp']) ?></td>
                        <td><?= rupiah($totalVendor['harga_jual']) ?></td>
                        <td><?= rupiah($totalVendor['margin']) ?></td>
                    </tr>
                </tfoot>
            </table>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
