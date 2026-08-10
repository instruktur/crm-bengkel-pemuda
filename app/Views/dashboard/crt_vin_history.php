<?php
/**
 * @var string $search
 * @var array|null $vehicle
 * @var bool $notFound
 * @var array $rows
 * @var array $totals
 * @var int $visitCount
 */
function rupiah($v): string
{
    return 'Rp ' . number_format((float) $v, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>History Service - CRM Bengkel</title>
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
        .subtitle { color: var(--text-secondary); font-size: 0.88rem; margin: 0 0 16px; }

        .filter-form { display: flex; flex-wrap: wrap; gap: 10px; align-items: end; margin-bottom: 20px; background: var(--surface); border: 1px solid var(--border); border-radius: 8px; padding: 14px 16px; }
        .filter-form .field { display: flex; flex-direction: column; gap: 3px; }
        .filter-form label { font-size: 0.74rem; color: var(--text-secondary); font-weight: 600; text-transform: uppercase; }
        .filter-form input[type=text] { padding: 6px 8px; font-size: 0.85rem; min-width: 260px; }
        .filter-form button { padding: 7px 16px; font-size: 0.85rem; }

        .vehicle-card { background: var(--surface); border: 1px solid var(--border); border-radius: 8px; padding: 14px 16px; margin-bottom: 20px; display: flex; flex-wrap: wrap; gap: 24px; }
        .vehicle-card .field-label { color: var(--text-secondary); font-size: 0.72rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.02em; margin-bottom: 2px; }
        .vehicle-card .field-value { font-size: 0.95rem; font-weight: 600; }

        .tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 12px; margin-bottom: 24px; }
        .tile { background: var(--surface); border: 1px solid var(--border); border-left: 4px solid var(--status-good); border-radius: 8px; padding: 12px 16px; }
        .tile-label { color: var(--text-secondary); font-size: 0.74rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.02em; margin-bottom: 6px; }
        .tile-value { font-size: 1.15rem; font-weight: 700; font-variant-numeric: tabular-nums; }

        table { width: 100%; border-collapse: collapse; background: var(--surface); border: 1px solid var(--border); border-radius: 8px; overflow: hidden; font-size: 0.85rem; }
        th, td { padding: 8px 11px; text-align: left; border-bottom: 1px solid var(--gridline); vertical-align: top; }
        thead th { color: var(--text-secondary); font-weight: 600; font-size: 0.74rem; text-transform: uppercase; letter-spacing: 0.02em; border-bottom: 1px solid var(--border); }
        tbody tr:last-child td { border-bottom: none; }
        .table-wrap { overflow-x: auto; border-radius: 8px; }
        .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .badge { display: inline-block; padding: 1px 7px; border-radius: 8px; font-size: 0.72rem; font-weight: 700; color: #fff; background: var(--status-muted); }
        .job-sub { color: var(--text-muted); font-size: 0.78rem; margin-top: 2px; }

        .empty { color: var(--text-muted); padding: 24px; text-align: center; }
        .meta { color: var(--text-muted); font-size: 0.78rem; margin-top: 12px; }
    </style>
</head>
<body>
<div class="viz-root">
    <?= view('partials/sidebar', ['active' => 'crt-vin-history']) ?>
    <div class="wrap">
        <h1>History Service</h1>
        <p class="subtitle">Cari kendaraan berdasarkan No Polisi atau No Rangka untuk melihat riwayat servisnya: tanggal, KLP, SA, teknisi, nominal jasa, sublet, part, aditif, dan revenue per kunjungan.</p>

        <div class="filter-form">
            <form method="get" action="<?= site_url('dashboard/crt-vin/history') ?>" style="display: contents">
                <div class="field">
                    <label for="search">No Polisi / No Rangka</label>
                    <input type="text" name="search" id="search" value="<?= esc($search) ?>" placeholder="cth. B 1234 XYZ atau MHF...">
                </div>
                <button type="submit">Cari</button>
            </form>
        </div>

        <?php if ($search === ''): ?>
            <div class="empty">Masukkan No Polisi atau No Rangka untuk melihat histori servis.</div>
        <?php elseif ($notFound): ?>
            <div class="empty">Kendaraan dengan No Polisi/No Rangka "<?= esc($search) ?>" tidak ditemukan.</div>
        <?php else: ?>
            <div class="vehicle-card">
                <div>
                    <div class="field-label">No Polisi</div>
                    <div class="field-value"><?= esc($vehicle['no_polisi'] ?: '—') ?></div>
                </div>
                <div>
                    <div class="field-label">No Rangka</div>
                    <div class="field-value"><?= esc($vehicle['no_rangka']) ?></div>
                </div>
                <div>
                    <div class="field-label">Pelanggan</div>
                    <div class="field-value"><?= esc($vehicle['customer'] ?: '—') ?></div>
                </div>
                <div>
                    <div class="field-label">Model</div>
                    <div class="field-value"><?= esc($vehicle['model_kendaraan'] ?: '—') ?></div>
                </div>
            </div>

            <div class="tiles">
                <div class="tile">
                    <div class="tile-label">Total Kunjungan</div>
                    <div class="tile-value"><?= number_format($visitCount, 0, ',', '.') ?></div>
                </div>
                <div class="tile">
                    <div class="tile-label">Total Jasa</div>
                    <div class="tile-value"><?= rupiah($totals['jasa']) ?></div>
                </div>
                <div class="tile">
                    <div class="tile-label">Total Sublet</div>
                    <div class="tile-value"><?= rupiah($totals['sublet']) ?></div>
                </div>
                <div class="tile">
                    <div class="tile-label">Total Part</div>
                    <div class="tile-value"><?= rupiah($totals['part']) ?></div>
                </div>
                <div class="tile">
                    <div class="tile-label">Total Aditif</div>
                    <div class="tile-value"><?= rupiah($totals['aditif']) ?></div>
                </div>
                <div class="tile">
                    <div class="tile-label">Total Revenue</div>
                    <div class="tile-value"><?= rupiah($totals['revenue']) ?></div>
                </div>
            </div>

            <?php if (empty($rows)): ?>
                <div class="empty">Belum ada riwayat servis untuk kendaraan ini.</div>
            <?php else: ?>
                <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>KLP</th>
                            <th>SA</th>
                            <th>Teknisi</th>
                            <th class="num">Jasa</th>
                            <th class="num">Sublet</th>
                            <th class="num">Part</th>
                            <th class="num">Aditif</th>
                            <th class="num">Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td>
                                    <?= esc($row['tanggal']) ?>
                                    <div class="job-sub"><?= esc($row['no_wo']) ?> — <?= esc($row['pekerjaan'] ?: '—') ?></div>
                                </td>
                                <td><span class="badge"><?= esc($row['klp_code']) ?></span></td>
                                <td><?= esc($row['sa_code'] ?: '—') ?></td>
                                <td><?= esc($row['mech_code'] ?: '—') ?></td>
                                <td class="num"><?= rupiah($row['jasa']) ?></td>
                                <td class="num"><?= rupiah($row['sublet']) ?></td>
                                <td class="num"><?= rupiah($row['part']) ?></td>
                                <td class="num"><?= rupiah($row['aditif']) ?></td>
                                <td class="num"><?= rupiah($row['revenue']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <p class="meta">Menampilkan <?= number_format($visitCount, 0, ',', '.') ?> kunjungan servis.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
