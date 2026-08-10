<?php
/**
 * @var array $rows
 * @var int $total
 * @var int $page
 * @var int $perPage
 * @var int $totalPages
 * @var string[] $availablePeriods
 * @var array<string,int> $summary
 * @var array $filters
 */
use App\Services\Report\NbaNboListingService;

function qs(array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);
    $params = array_filter($params, static fn ($v) => $v !== null && $v !== '');

    return http_build_query($params);
}

$statusRole = [
    'Aktif' => 'good', 'Pasif1' => 'warning', 'Pasif2' => 'serious', 'Pasif3' => 'critical',
];
$tierRole = [
    'Tinggi' => 'good', 'Sedang' => 'warning', 'Rendah' => 'muted',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>NBA/NBO Listing - CRM Bengkel</title>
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
        .wrap { flex: 1; min-width: 0; max-width: 1240px; margin: 0 auto; padding: 32px 20px 64px; }
        h1 { font-size: 1.5rem; margin: 0 0 4px; }
        h2 { font-size: 1.1rem; margin: 24px 0 4px; }
        .subtitle, .section-sub { color: var(--text-secondary); font-size: 0.88rem; margin: 0 0 16px; }

        .filter-form { display: flex; flex-wrap: wrap; gap: 10px; align-items: end; margin-bottom: 20px; background: var(--surface); border: 1px solid var(--border); border-radius: 8px; padding: 14px 16px; }
        .filter-form .field { display: flex; flex-direction: column; gap: 3px; }
        .filter-form label { font-size: 0.74rem; color: var(--text-secondary); font-weight: 600; text-transform: uppercase; }
        .filter-form select, .filter-form input[type=text] { padding: 6px 8px; font-size: 0.85rem; }
        .filter-form button { padding: 7px 16px; font-size: 0.85rem; }
        .export-link { font-size: 0.85rem; align-self: end; padding: 7px 12px; border: 1px solid var(--border); border-radius: 6px; text-decoration: none; color: var(--text-primary); }
        .calc-form { display: inline; }
        .calc-button { font-size: 0.85rem; align-self: end; padding: 7px 12px; border: 1px solid var(--border); border-radius: 6px; background: var(--surface); color: var(--text-primary); cursor: pointer; }
        .calc-button:hover { border-color: var(--text-secondary); }
        .msg { padding: 10px 14px; margin-bottom: 16px; border-radius: 6px; font-size: 0.86rem; color: #fff; }
        .msg-success { background: var(--status-good); }
        .msg-error { background: var(--status-critical); }

        .tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 12px; margin-bottom: 24px; }
        .tile { background: var(--surface); border: 1px solid var(--border); border-left: 4px solid var(--status-good); border-radius: 8px; padding: 12px 16px; }
        .tile-label { color: var(--text-secondary); font-size: 0.74rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.02em; margin-bottom: 6px; }
        .tile-value { font-size: 1.3rem; font-weight: 700; font-variant-numeric: tabular-nums; }

        table { width: 100%; border-collapse: collapse; background: var(--surface); border: 1px solid var(--border); border-radius: 8px; overflow: hidden; font-size: 0.85rem; }
        th, td { padding: 8px 11px; text-align: left; border-bottom: 1px solid var(--gridline); vertical-align: top; }
        thead th { color: var(--text-secondary); font-weight: 600; font-size: 0.74rem; text-transform: uppercase; letter-spacing: 0.02em; border-bottom: 1px solid var(--border); }
        tbody tr:last-child td { border-bottom: none; }
        .table-wrap { overflow-x: auto; border-radius: 8px; }
        .badge { display: inline-block; padding: 1px 7px; border-radius: 8px; font-size: 0.72rem; font-weight: 700; color: #fff; }
        .cust-sub { color: var(--text-muted); font-size: 0.78rem; }
        .action-text { max-width: 220px; white-space: normal; }

        .pagination { display: flex; gap: 6px; margin-top: 16px; font-size: 0.85rem; flex-wrap: wrap; }
        .pagination a, .pagination span { padding: 5px 10px; border: 1px solid var(--border); border-radius: 5px; text-decoration: none; color: var(--text-primary); }
        .pagination .current { background: var(--status-good); color: #fff; border-color: var(--status-good); }
        .meta { color: var(--text-muted); font-size: 0.78rem; margin-top: 12px; }
        .empty { color: var(--text-muted); padding: 24px; text-align: center; }
    </style>
</head>
<body>
<div class="viz-root">
    <?= view('partials/sidebar', ['active' => 'nba-nbo']) ?>
    <div class="wrap">
        <h1>NBA/NBO — Daftar Target Marketing</h1>
        <p class="subtitle">Daftar kendaraan/pelanggan beserta aksi (NBA) dan tawaran (NBO) yang direkomendasikan, hasil kalkulasi RFM bulanan. Tidak ada nomor telepon di data sumber — gunakan No Polisi/Nama untuk cari kontak di sistem lain.</p>

        <?php if (session()->getFlashdata('success')): ?>
            <div class="msg msg-success"><?= esc(session()->getFlashdata('success')) ?></div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?>
            <div class="msg msg-error"><?= esc(session()->getFlashdata('error')) ?></div>
        <?php endif; ?>

        <div class="filter-form">
        <form method="get" action="<?= site_url('dashboard/nba-nbo') ?>" style="display: contents">
            <div class="field">
                <label for="period">Periode</label>
                <select name="period" id="period">
                    <?php foreach ($availablePeriods as $p): ?>
                        <option value="<?= esc($p) ?>" <?= $p === $filters['period'] ? 'selected' : '' ?>><?= esc($p) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="klp_code">Kategori</label>
                <select name="klp_code" id="klp_code">
                    <option value="">Semua</option>
                    <?php foreach (NbaNboListingService::KLP_OPTIONS as $opt): ?>
                        <option value="<?= esc($opt) ?>" <?= $opt === $filters['klp_code'] ? 'selected' : '' ?>><?= esc($opt) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select name="status" id="status">
                    <option value="">Semua</option>
                    <?php foreach (NbaNboListingService::STATUS_OPTIONS as $opt): ?>
                        <option value="<?= esc($opt) ?>" <?= $opt === $filters['status'] ? 'selected' : '' ?>><?= esc($opt) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="value_tier">Nilai (M)</label>
                <select name="value_tier" id="value_tier">
                    <option value="">Semua</option>
                    <?php foreach (NbaNboListingService::VALUE_TIER_OPTIONS as $opt): ?>
                        <option value="<?= esc($opt) ?>" <?= $opt === $filters['value_tier'] ? 'selected' : '' ?>><?= esc($opt) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="search">Cari (Plat/Nama/Rangka)</label>
                <input type="text" name="search" id="search" value="<?= esc($filters['search'] ?? '') ?>" placeholder="mis. H-1234-AB">
            </div>
            <button type="submit">Filter</button>
        </form>
            <?php if (session()->get('role') === 'admin'): ?>
                <form class="calc-form" method="post" action="<?= site_url('dashboard/rfm/calculate') ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="calc-button" onclick="return confirm('Jalankan kalkulasi ulang RFM + Next SBE Visit sekarang? Proses ini bisa memakan waktu beberapa detik.')">Calculate Now</button>
                </form>
            <?php endif; ?>
            <a class="export-link" href="<?= site_url('dashboard/nba-nbo/export') ?>?<?= qs() ?>">Export CSV</a>
        </div>

        <?php if ($summary): ?>
            <div class="tiles">
                <?php foreach ($summary as $channel => $count): ?>
                    <div class="tile">
                        <div class="tile-label"><?= esc($channel) ?></div>
                        <div class="tile-value"><?= number_format($count, 0, ',', '.') ?> target</div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($rows)): ?>
            <div class="empty">Tidak ada data untuk filter ini.</div>
        <?php else: ?>
            <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kendaraan</th>
                        <th>Kategori</th>
                        <th>Status</th>
                        <th>Nilai</th>
                        <th>Channel</th>
                        <th>Aksi (NBA)</th>
                        <th>Tawaran (NBO)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td>
                                <strong><?= esc($row['no_polisi'] ?: $row['no_rangka']) ?></strong>
                                <div class="cust-sub"><?= esc($row['customer'] ?: '—') ?></div>
                                <div class="cust-sub"><?= esc($row['model_kendaraan'] ?: '') ?></div>
                            </td>
                            <td><?= esc($row['klp_code']) ?></td>
                            <td><span class="badge" style="background: var(--status-<?= $statusRole[$row['status']] ?? 'muted' ?>)"><?= esc($row['status']) ?></span></td>
                            <td><span class="badge" style="background: var(--status-<?= $tierRole[$row['value_tier']] ?? 'muted' ?>)"><?= esc($row['value_tier']) ?></span></td>
                            <td><?= esc($row['nba_channel']) ?></td>
                            <td class="action-text"><?= esc($row['nba_action_text']) ?></td>
                            <td class="action-text"><strong><?= esc($row['nbo_type']) ?></strong><br><?= esc($row['nbo_text']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>

            <div class="pagination">
                <?php if ($page > 1): ?><a href="?<?= qs(['page' => $page - 1]) ?>">&laquo; Sebelumnya</a><?php endif; ?>
                <?php
                $start = max(1, $page - 3);
                $end   = min($totalPages, $page + 3);
                for ($i = $start; $i <= $end; $i++):
                ?>
                    <?php if ($i === $page): ?>
                        <span class="current"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?<?= qs(['page' => $i]) ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?><a href="?<?= qs(['page' => $page + 1]) ?>">Berikutnya &raquo;</a><?php endif; ?>
            </div>

            <p class="meta">Menampilkan <?= count($rows) ?> dari <?= number_format($total, 0, ',', '.') ?> baris — halaman <?= $page ?> dari <?= max(1, $totalPages) ?>.</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
