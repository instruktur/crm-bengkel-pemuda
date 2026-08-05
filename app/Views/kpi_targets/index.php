<?php
/**
 * @var int $tahun
 * @var array $months
 */
function rupiah(?float $v): string
{
    return $v === null ? '—' : 'Rp ' . number_format($v, 0, ',', '.');
}
function angka(?float $v): string
{
    return $v === null ? '—' : number_format($v, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Target KPI - CRM Bengkel</title>
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; max-width: 900px; margin: 0 auto; padding: 0 16px 40px; }
        .topnav { display: flex; justify-content: space-between; font-size: 0.85rem; margin: 16px 0 20px; flex-wrap: wrap; }
        .topnav a { margin-left: 12px; }
        h1 { font-size: 1.4rem; }
        .subtitle { color: #666; font-size: 0.88rem; margin-top: -8px; }
        .msg { padding: 10px; margin-bottom: 16px; border-radius: 4px; font-size: 0.88rem; }
        .msg-success { background: #d4edda; color: #155724; }
        .msg-error { background: #f8d7da; color: #721c24; }
        .year-form { margin-bottom: 16px; }
        .year-form input { width: 90px; padding: 6px; }
        table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
        th, td { padding: 8px 10px; text-align: right; border-bottom: 1px solid #ddd; }
        th:first-child, td:first-child { text-align: left; }
        .badge-empty { color: #999; font-style: italic; }
    </style>
</head>
<body>
    <div class="topnav">
        <strong>CRM Bengkel</strong>
        <span>
            <?= esc(session()->get('name')) ?> (<?= esc(session()->get('role')) ?>)
            <a href="<?= site_url('dashboard/wip-aging') ?>">Dashboard</a>
            <a href="<?= site_url('import') ?>">Import Data</a>
            <a href="<?= site_url('users') ?>">Kelola User</a>
            <a href="<?= site_url('kpi-targets') ?>">Target KPI</a>
            <a href="<?= site_url('logout') ?>">Logout</a>
        </span>
    </div>

    <h1>Target KPI</h1>
    <p class="subtitle">Target bulanan untuk KPI SA dan KPI Mekanik — Jumlah SA, Hari Kerja, dan target besaran per item. Per-SA/per-mekanik dihitung otomatis (besaran ÷ jumlah SA) di dashboard.</p>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="msg msg-success"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="msg msg-error"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <form class="year-form" method="get" action="<?= site_url('kpi-targets') ?>">
        <label for="tahun">Tahun:</label>
        <input type="number" name="tahun" id="tahun" value="<?= esc($tahun) ?>" min="2020" max="2100">
        <button type="submit">Tampilkan</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>Bulan</th>
                <th>Jumlah SA</th>
                <th>Hari Kerja</th>
                <th>Target Unit Entry</th>
                <th>Target Revenue</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($months as $m): $d = $m['data']; ?>
                <tr>
                    <td><?= esc($m['nama']) ?> <?= esc($tahun) ?></td>
                    <td><?= $d ? angka((float) $d['jumlah_sa']) : '<span class="badge-empty">belum diisi</span>' ?></td>
                    <td><?= $d ? angka((float) $d['hari_kerja']) : '—' ?></td>
                    <td><?= $d ? angka((float) $d['target_unit_entry']) : '—' ?></td>
                    <td><?= $d ? rupiah((float) $d['target_revenue']) : '—' ?></td>
                    <td><a href="<?= site_url('kpi-targets/' . $tahun . '/' . $m['num'] . '/edit') ?>"><?= $d ? 'Edit' : 'Isi' ?></a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
