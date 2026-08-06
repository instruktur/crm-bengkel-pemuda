<?php
/**
 * @var array<string,array{count:int,omset:float}> $macro
 * @var array{count:int,omset:float} $macroTotal
 * @var array<string,array<string,array{count:int,omset:float}>> $bySa
 * @var array<string,int> $avgAgeBySa
 * @var string[] $buckets
 * @var int $totalOrders
 * @var string $generatedAt
 */
function rupiah(float $v): string
{
    return 'Rp ' . number_format($v, 0, ',', '.');
}

function angkaOrDash(float $v): string
{
    return $v <= 0 ? '—' : number_format($v, 0, ',', '.');
}

$bucketMeta = [
    '1-30'  => ['label' => '1–30 hari', 'role' => 'good'],
    '31-60' => ['label' => '31–60 hari', 'role' => 'warning'],
    '61-90' => ['label' => '61–90 hari', 'role' => 'serious'],
    '>90'   => ['label' => '> 90 hari', 'role' => 'critical'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>WIP Aging Dashboard - CRM Bengkel</title>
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
        }
        @media (prefers-color-scheme: dark) {
            :root:where(:not([data-theme="light"])) .viz-root {
                color-scheme: dark;
                --page:           #0d0d0d;
                --surface:        #1a1a19;
                --text-primary:   #ffffff;
                --text-secondary: #c3c2b7;
                --text-muted:     #898781;
                --gridline:       #2c2c2a;
                --border:         rgba(255,255,255,0.10);
            }
        }
        :root[data-theme="dark"] .viz-root {
            color-scheme: dark;
            --page:           #0d0d0d;
            --surface:        #1a1a19;
            --text-primary:   #ffffff;
            --text-secondary: #c3c2b7;
            --text-muted:     #898781;
            --gridline:       #2c2c2a;
            --border:         rgba(255,255,255,0.10);
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
            background: var(--page);
            color: var(--text-primary);
        }
        .wrap { flex: 1; min-width: 0; max-width: 1080px; margin: 0 auto; padding: 32px 20px 64px; }
        h1 { font-size: 1.5rem; margin: 0 0 4px; }
        .subtitle { color: var(--text-secondary); font-size: 0.9rem; margin: 0 0 28px; }

        .tiles {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 12px;
            margin-bottom: 32px;
        }
        .tile {
            background: var(--surface);
            border: 1px solid var(--border);
            border-left: 4px solid var(--tile-role);
            border-radius: 8px;
            padding: 16px 18px;
        }
        .tile-label {
            display: flex;
            align-items: center;
            gap: 6px;
            color: var(--text-secondary);
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.02em;
            margin-bottom: 10px;
        }
        .tile-dot {
            width: 8px; height: 8px; border-radius: 50%;
            background: var(--tile-role);
            flex: none;
        }
        .tile-value {
            font-size: 1.6rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            margin-bottom: 2px;
        }
        .tile-sub {
            color: var(--text-muted);
            font-size: 0.82rem;
            font-variant-numeric: tabular-nums;
        }

        h2 { font-size: 1.1rem; margin: 0 0 4px; }
        .section-sub { color: var(--text-secondary); font-size: 0.85rem; margin: 0 0 14px; }

        table {
            width: 100%;
            border-collapse: collapse;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 8px;
            overflow: hidden;
            font-size: 0.88rem;
        }
        caption { text-align: left; caption-side: top; }
        th, td {
            padding: 9px 12px;
            text-align: right;
            border-bottom: 1px solid var(--gridline);
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        th:first-child, td:first-child { text-align: left; font-variant-numeric: normal; }
        thead th {
            color: var(--text-secondary);
            font-weight: 600;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.02em;
            border-bottom: 1px solid var(--border);
        }
        thead th .bucket-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        thead th .bucket-badge::before {
            content: '';
            width: 7px; height: 7px; border-radius: 50%;
            background: var(--badge-role);
        }
        tbody tr:last-child td { border-bottom: none; }
        tfoot td {
            font-weight: 700;
            border-top: 1px solid var(--border);
            border-bottom: none;
        }
        .count-cell { color: var(--text-muted); font-size: 0.8rem; }
        .table-wrap { overflow-x: auto; border-radius: 8px; }

        .meta { color: var(--text-muted); font-size: 0.78rem; margin-top: 28px; }
    </style>
</head>
<body>
<div class="viz-root">
    <?= view('partials/sidebar', ['active' => 'wip-aging']) ?>
    <div class="wrap">
        <h1>WIP Aging Dashboard</h1>
        <p class="subtitle">Monitoring usia order terbuka (WIP) berdasarkan potensi revenue (pdp) — <?= $totalOrders ?> order aktif.</p>

        <h2>Rekap WIP dan PDP</h2>
        <p class="section-sub">Jumlah order, rata-rata umur WO, dan nilai PDP per SA — s/d <?= esc(date('d-m-Y')) ?>.</p>
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="text-align:left">No</th>
                    <th style="text-align:left">SA</th>
                    <th>Jumlah</th>
                    <th>Avg Umur WO</th>
                    <th>&lt; 30 hari</th>
                    <th>&lt; 60 hari</th>
                    <th>&lt; 90 hari</th>
                    <th>&gt; 90 hari</th>
                    <th>Nilai PDP</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($bySa as $saCode => $bucketsForSa):
                    $jumlah = 0; $rowOmset = 0.0;
                    foreach ($buckets as $bucket) { $jumlah += $bucketsForSa[$bucket]['count']; $rowOmset += $bucketsForSa[$bucket]['omset']; }
                ?>
                    <tr>
                        <td style="text-align:left"><?= $no++ ?></td>
                        <td style="text-align:left"><?= esc($saCode) ?></td>
                        <td><?= $jumlah ?></td>
                        <td><?= $avgAgeBySa[$saCode] ?></td>
                        <td><?= $bucketsForSa['1-30']['count'] ?></td>
                        <td><?= $bucketsForSa['31-60']['count'] ?></td>
                        <td><?= $bucketsForSa['61-90']['count'] ?></td>
                        <td><?= $bucketsForSa['>90']['count'] ?></td>
                        <td><?= angkaOrDash($rowOmset) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td style="text-align:left" colspan="2">Total</td>
                    <td><?= $macroTotal['count'] ?></td>
                    <td>—</td>
                    <td><?= $macro['1-30']['count'] ?></td>
                    <td><?= $macro['31-60']['count'] ?></td>
                    <td><?= $macro['61-90']['count'] ?></td>
                    <td><?= $macro['>90']['count'] ?></td>
                    <td><?= angkaOrDash($macroTotal['omset']) ?></td>
                </tr>
            </tfoot>
        </table>
        </div>

        <h2>Ringkasan (semua cabang)</h2>
        <p class="section-sub">Jumlah order dan potensi revenue per rentang usia.</p>
        <div class="tiles">
            <?php foreach ($buckets as $bucket): $meta = $bucketMeta[$bucket]; ?>
                <div class="tile" style="--tile-role: var(--status-<?= $meta['role'] ?>)">
                    <div class="tile-label"><span class="tile-dot"></span><?= esc($meta['label']) ?></div>
                    <div class="tile-value"><?= $macro[$bucket]['count'] ?> order</div>
                    <div class="tile-sub"><?= rupiah($macro[$bucket]['omset']) ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <h2>Breakdown per Service Advisor</h2>
        <p class="section-sub">Order per SA per rentang usia — dorong closing untuk order yang sudah menua.</p>
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>SA</th>
                    <?php foreach ($buckets as $bucket): $meta = $bucketMeta[$bucket]; ?>
                        <th style="--badge-role: var(--status-<?= $meta['role'] ?>)">
                            <span class="bucket-badge"><?= esc($meta['label']) ?></span>
                        </th>
                    <?php endforeach; ?>
                    <th>Total Omset</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bySa as $saCode => $bucketsForSa): ?>
                    <tr>
                        <td><?= esc($saCode) ?></td>
                        <?php $rowOmset = 0.0; foreach ($buckets as $bucket): $cell = $bucketsForSa[$bucket]; $rowOmset += $cell['omset']; ?>
                            <td>
                                <?= rupiah($cell['omset']) ?>
                                <div class="count-cell"><?= $cell['count'] ?> order</div>
                            </td>
                        <?php endforeach; ?>
                        <td><?= rupiah($rowOmset) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td>Total</td>
                    <?php foreach ($buckets as $bucket): ?>
                        <td>
                            <?= rupiah($macro[$bucket]['omset']) ?>
                            <div class="count-cell"><?= $macro[$bucket]['count'] ?> order</div>
                        </td>
                    <?php endforeach; ?>
                    <td><?= rupiah($macroTotal['omset']) ?></td>
                </tr>
            </tfoot>
        </table>
        </div>

        <p class="meta">Diperbarui: <?= esc($generatedAt) ?></p>
    </div>
</div>
</body>
</html>
