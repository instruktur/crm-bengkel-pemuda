<?php
/**
 * @var string $period
 * @var string[] $availablePeriods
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

// Company-level KPI cards: [key, label, isCurrency, targetField], in the confirmed order.
$kpiItems = [
    ['unit_entry',  'Unit Entry',       false, 'target_unit_entry'],
    ['non_cpus',    'NON CPUS',         false, 'target_non_cpus'],
    ['cpus',        'CPUS',             false, 'target_cpus'],
    ['sbe',         'SBE',              false, 'target_sbe'],
    ['grp',         'GRP',              false, 'target_grp'],
    ['jasa',        'Jasa',             true,  'target_jasa'],
    ['genuine',     'Part Sales',       true,  'target_genuine'],
    ['non_genuine', 'Aditif',           true,  'target_non_genuine'],
    ['sublet',      'Sublet',           true,  'target_sublet'],
    ['revenue',     'Revenue (Total)',  true,  'target_revenue'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>KPI Cabang - CRM Bengkel</title>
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

        .tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; margin-bottom: 8px; }
        .tile { background: var(--surface); border: 1px solid var(--border); border-left: 4px solid var(--tile-role); border-radius: 8px; padding: 14px 16px; }
        .tile-label { color: var(--text-secondary); font-size: 0.76rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.02em; margin-bottom: 8px; }
        .tile-value { font-size: 1.35rem; font-weight: 700; font-variant-numeric: tabular-nums; }
        .tile-target { color: var(--text-muted); font-size: 0.78rem; font-variant-numeric: tabular-nums; margin-top: 4px; }
        .tile-pct { display: inline-block; margin-top: 6px; padding: 2px 7px; border-radius: 10px; font-size: 0.74rem; font-weight: 700; color: #fff; background: var(--tile-role); }
        .meta { color: var(--text-muted); font-size: 0.78rem; margin-top: 28px; }
    </style>
</head>
<body>
<div class="viz-root">
    <?= view('partials/sidebar', ['active' => 'kpi-cabang']) ?>
    <div class="wrap">
        <h1>KPI Cabang</h1>
        <p class="subtitle">Ringkasan aktual vs target, semua SA digabung.</p>

        <form class="period-form" method="get" action="<?= site_url('dashboard/kpi-cabang') ?>">
            <label for="period">Periode:</label>
            <select name="period" id="period" onchange="this.form.submit()">
                <?php foreach ($availablePeriods as $p): ?>
                    <option value="<?= esc($p) ?>" <?= $p === $period ? 'selected' : '' ?>><?= esc($p) ?></option>
                <?php endforeach; ?>
            </select>
        </form>

        <?php if ($target === null): ?>
            <p class="no-target">Belum ada target KPI untuk periode <?= esc($period) ?> — hanya menampilkan angka aktual.</p>
        <?php endif; ?>

        <div class="tiles">
            <?php foreach ($kpiItems as [$key, $label, $isCurrency, $targetField]):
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

        <p class="meta">Periode: <?= esc($period) ?> — <?= $saCount ?> SA aktif.</p>
    </div>
</div>
</body>
</html>
