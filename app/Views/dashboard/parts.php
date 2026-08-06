<?php
/**
 * @var string|null $period
 * @var string[] $availablePeriods
 * @var array|null $oli
 * @var array|null $battery
 * @var array|null $ban
 */
function rupiah(float $v): string
{
    return 'Rp ' . number_format($v, 0, ',', '.');
}
function angka(float $v, int $decimals = 0): string
{
    return number_format($v, $decimals, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Parts - CRM Bengkel</title>
    <style>
        .viz-root {
            color-scheme: light;
            --page: #f9f9f7; --surface: #fcfcfb; --text-primary: #0b0b0b;
            --text-secondary: #52514e; --text-muted: #898781; --gridline: #e1e0d9; --border: rgba(11,11,11,0.10);
            --status-good: #0ca30c; --status-warning: #fab219;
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
        h3 { font-size: 0.95rem; margin: 18px 0 4px; color: var(--text-secondary); }
        .subtitle, .section-sub { color: var(--text-secondary); font-size: 0.88rem; margin: 0 0 16px; }
        .topnav { display: flex; align-items: center; justify-content: space-between; padding: 10px 20px; border-bottom: 1px solid var(--border); font-size: 0.85rem; color: var(--text-secondary); }
        .topnav a { color: var(--text-secondary); margin-left: 14px; }
        .topnav .brand { color: var(--text-primary); font-weight: 700; }
        .period-form { margin-bottom: 20px; }
        .period-form select { padding: 6px 10px; font-size: 0.88rem; }

        .tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-bottom: 8px; }
        .tile { background: var(--surface); border: 1px solid var(--border); border-left: 4px solid var(--status-good); border-radius: 8px; padding: 12px 16px; }
        .tile-label { color: var(--text-secondary); font-size: 0.74rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.02em; margin-bottom: 6px; }
        .tile-value { font-size: 1.3rem; font-weight: 700; font-variant-numeric: tabular-nums; }

        table { width: 100%; border-collapse: collapse; background: var(--surface); border: 1px solid var(--border); border-radius: 8px; overflow: hidden; font-size: 0.85rem; }
        th, td { padding: 7px 11px; text-align: right; border-bottom: 1px solid var(--gridline); font-variant-numeric: tabular-nums; }
        th:first-child, td:first-child { text-align: left; font-variant-numeric: normal; }
        thead th { color: var(--text-secondary); font-weight: 600; font-size: 0.74rem; text-transform: uppercase; letter-spacing: 0.02em; border-bottom: 1px solid var(--border); }
        tbody tr:last-child td { border-bottom: none; }
        tfoot td { font-weight: 700; border-top: 1px solid var(--border); border-bottom: none; }
        .table-wrap { overflow-x: auto; border-radius: 8px; margin-bottom: 20px; }
        .empty { color: var(--text-muted); padding: 16px; text-align: center; }
        .warn-note { color: var(--status-warning); font-size: 0.8rem; margin: 4px 0 12px; }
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
        <h1>Laporan Parts</h1>
        <p class="subtitle">Penjualan Oli (dalam liter), Battery, dan Ban dari data scc.</p>

        <form class="period-form" method="get" action="<?= site_url('dashboard/parts') ?>">
            <label for="period">Periode:</label>
            <select name="period" id="period" onchange="this.form.submit()">
                <?php foreach ($availablePeriods as $p): ?>
                    <option value="<?= esc($p) ?>" <?= $p === $period ? 'selected' : '' ?>><?= esc($p) ?></option>
                <?php endforeach; ?>
            </select>
        </form>

        <?php if ($period === null): ?>
            <div class="empty">Belum ada data parts.</div>
        <?php else: ?>

            <h2>Oli</h2>
            <p class="section-sub">Total gabungan (semua cabang) dulu, breakdown per outlet di bawahnya. Volume dalam liter (Qty × Liter/Qty dari master oli).</p>
            <div class="tiles">
                <div class="tile">
                    <div class="tile-label">Total Liter</div>
                    <div class="tile-value"><?= angka($oli['totalLiter'], 1) ?> L</div>
                </div>
                <div class="tile">
                    <div class="tile-label">Total Nominal</div>
                    <div class="tile-value"><?= rupiah($oli['totalNominal']) ?></div>
                </div>
                <?php foreach ($oli['byOutlet'] as $outlet => $data): if ($data['liter'] == 0 && $data['nominal'] == 0) continue; ?>
                    <div class="tile">
                        <div class="tile-label"><?= esc($outlet) ?></div>
                        <div class="tile-value"><?= angka($data['liter'], 1) ?> L</div>
                        <div class="section-sub" style="margin:2px 0 0"><?= rupiah($data['nominal']) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (!empty($oli['unmapped'])): ?>
                <p class="warn-note">⚠ <?= count($oli['unmapped']) ?> item oli belum terdaftar di tabel master (Kode Item tidak dikenali) — tidak ikut dihitung liternya, hanya tampil di tabel terpisah di bawah.</p>
            <?php endif; ?>

            <h3>Per Item Oli</h3>
            <div class="table-wrap">
            <table>
                <thead><tr><th>Nama Barang</th><th>Tipe</th><th>Qty</th><th>Liter</th><th>Nominal</th></tr></thead>
                <tbody>
                    <?php if (empty($oli['byItem'])): ?>
                        <tr><td colspan="5" class="empty">Tidak ada data.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($oli['byItem'] as $nama => $row): ?>
                        <tr>
                            <td><?= esc($nama) ?></td>
                            <td><?= esc(ucfirst($row['tipe'])) ?></td>
                            <td><?= angka($row['qty']) ?></td>
                            <td><?= angka($row['liter'], 1) ?></td>
                            <td><?= rupiah($row['nominal']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>

            <?php if (!empty($oli['unmapped'])): ?>
                <h3>Oli Belum Terpetakan</h3>
                <div class="table-wrap">
                <table>
                    <thead><tr><th>Kode Item</th><th>Nama Barang</th><th>Qty</th><th>Nominal</th></tr></thead>
                    <tbody>
                        <?php foreach ($oli['unmapped'] as $row): ?>
                            <tr>
                                <td><?= esc($row['kode_item']) ?></td>
                                <td><?= esc($row['nama_barang']) ?></td>
                                <td><?= angka($row['qty']) ?></td>
                                <td><?= rupiah($row['nominal']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            <?php endif; ?>

            <h2>Battery</h2>
            <p class="section-sub">Total Qty: <?= angka($battery['totalQty']) ?> — Total Nominal: <?= rupiah($battery['totalNominal']) ?></p>
            <div class="table-wrap">
            <table>
                <thead><tr><th>Nama Barang</th><th>Qty</th><th>Nominal</th></tr></thead>
                <tbody>
                    <?php if (empty($battery['items'])): ?>
                        <tr><td colspan="3" class="empty">Tidak ada data.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($battery['items'] as $row): ?>
                        <tr>
                            <td><?= esc($row['nama_barang']) ?></td>
                            <td><?= angka((float) $row['qty']) ?></td>
                            <td><?= rupiah((float) $row['nominal']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>

            <h2>Ban</h2>
            <p class="section-sub">Genuine (TGP) + Non-Genuine (NGP) digabung jadi satu — Total Qty: <?= angka($ban['totalQty']) ?> — Total Nominal: <?= rupiah($ban['totalNominal']) ?></p>
            <div class="table-wrap">
            <table>
                <thead><tr><th>Nama Barang</th><th>Qty</th><th>Nominal</th></tr></thead>
                <tbody>
                    <?php if (empty($ban['items'])): ?>
                        <tr><td colspan="3" class="empty">Tidak ada data.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($ban['items'] as $row): ?>
                        <tr>
                            <td><?= esc($row['nama_barang']) ?></td>
                            <td><?= angka((float) $row['qty']) ?></td>
                            <td><?= rupiah((float) $row['nominal']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>

        <?php endif; ?>
    </div>
</div>
</body>
</html>
