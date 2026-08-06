<?php
/**
 * @var int $tahun
 * @var int[] $availableYears
 * @var array<int, array{bulan:int, actual: array<string,float>, target: array|null}> $months
 */
function angka(float $v): string
{
    return number_format($v, 0, ',', '.');
}

function rupiah(float $v): string
{
    return 'Rp ' . number_format($v, 0, ',', '.');
}

function axisLabel(float $v, bool $isCurrency): string
{
    if ($isCurrency) {
        return number_format($v / 1000000, 1, ',', '.') . ' jt';
    }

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

const BULAN_SINGKAT = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

/**
 * Renders one KPI's Jan-Des actual-vs-target chart as inline SVG. Actual = bars (colored
 * per month's achievement role), target = dashed line + markers (only where a target exists).
 * Pure server-side SVG (no JS) so it degrades gracefully and needs no client-side chart lib.
 */
function renderJourneyChart(array $months, string $key, ?string $targetField, bool $isCurrency): string
{
    $actuals = [];
    $targets = [];
    foreach ($months as $m) {
        $actuals[] = (float) ($m['actual'][$key] ?? 0);
        $tgt = $targetField !== null ? ($m['target'][$targetField] ?? null) : null;
        $targets[] = $tgt !== null ? (float) $tgt : null;
    }

    $maxVal = max(array_merge($actuals, array_filter($targets, static fn ($v) => $v !== null)) ?: [0]);
    $maxVal = $maxVal > 0 ? $maxVal * 1.15 : 1;

    $w = 600; $h = 230;
    $left = 58; $right = 12; $top = 14; $bottom = 30;
    $chartW = $w - $left - $right;
    $chartH = $h - $top - $bottom;
    $slot = $chartW / 12;
    $barW = $slot * 0.5;

    $svg = '<svg viewBox="0 0 ' . $w . ' ' . $h . '" class="journey-svg" role="img" aria-label="Grafik bulanan">';

    // Gridlines + y-axis labels (4 bands).
    for ($g = 0; $g <= 3; $g++) {
        $gy = $top + $chartH - ($g / 3) * $chartH;
        $gv = ($g / 3) * $maxVal;
        $svg .= '<line x1="' . $left . '" y1="' . $gy . '" x2="' . ($w - $right) . '" y2="' . $gy . '" class="grid-line" />';
        $svg .= '<text x="' . ($left - 6) . '" y="' . ($gy + 3) . '" class="axis-label" text-anchor="end">' . esc(axisLabel($gv, $isCurrency)) . '</text>';
    }

    // Bars (actual).
    $points = [];
    foreach ($actuals as $i => $val) {
        $x0 = $left + $i * $slot;
        $barX = $x0 + ($slot - $barW) / 2;
        $barH = $maxVal > 0 ? ($val / $maxVal) * $chartH : 0;
        $barY = $top + $chartH - $barH;

        $tgtVal = $targets[$i];
        $pct = achievement($val, $tgtVal);
        $role = achievementRole($pct);
        $tooltip = BULAN_SINGKAT[$i + 1] . ': Aktual ' . ($isCurrency ? rupiah($val) : angka($val))
            . ($tgtVal !== null ? ' | Target ' . ($isCurrency ? rupiah($tgtVal) : angka($tgtVal)) . ' | ' . number_format($pct, 0) . '%' : ' | Target belum diisi');

        $svg .= '<rect x="' . $barX . '" y="' . $barY . '" width="' . $barW . '" height="' . max($barH, 0) . '" rx="2" fill="var(--status-' . $role . ')"><title>' . esc($tooltip) . '</title></rect>';

        if ($tgtVal !== null) {
            $ty = $top + $chartH - ($maxVal > 0 ? ($tgtVal / $maxVal) * $chartH : 0);
            $points[] = [$x0 + $slot / 2, $ty];
        }

        $svg .= '<text x="' . ($x0 + $slot / 2) . '" y="' . ($h - 8) . '" class="axis-label" text-anchor="middle">' . BULAN_SINGKAT[$i + 1] . '</text>';
    }

    // Target line.
    if (count($points) >= 1) {
        $poly = implode(' ', array_map(static fn ($p) => $p[0] . ',' . $p[1], $points));
        $svg .= '<polyline points="' . $poly . '" class="target-line" />';
        foreach ($points as $p) {
            $svg .= '<circle cx="' . $p[0] . '" cy="' . $p[1] . '" r="3" class="target-dot" />';
        }
    }

    $svg .= '</svg>';

    return $svg;
}

// Same KPI set as the KPI Cabang tiles on the KPI SA dashboard, so the two pages read consistently.
$journeyItems = [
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
    <title>Journey KPI Tahunan - CRM Bengkel</title>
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
        h2 { font-size: 1.05rem; margin: 0; }
        .subtitle { color: var(--text-secondary); font-size: 0.88rem; margin: 0 0 16px; }

        .topnav { display: flex; align-items: center; justify-content: space-between; padding: 10px 20px; border-bottom: 1px solid var(--border); font-size: 0.85rem; color: var(--text-secondary); }
        .topnav a { color: var(--text-secondary); margin-left: 14px; }
        .topnav .brand { color: var(--text-primary); font-weight: 700; }

        .period-form { margin-bottom: 22px; }
        .period-form select { padding: 6px 10px; font-size: 0.88rem; }

        .legend { display: flex; gap: 18px; align-items: center; font-size: 0.78rem; color: var(--text-secondary); margin-bottom: 18px; }
        .legend-swatch { display: inline-block; width: 12px; height: 12px; border-radius: 3px; margin-right: 5px; vertical-align: -1px; }
        .legend-line { display: inline-block; width: 16px; height: 0; border-top: 2px dashed var(--text-primary); margin-right: 5px; vertical-align: 4px; }

        .journey-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(430px, 1fr)); gap: 14px; }
        .journey-card { background: var(--surface); border: 1px solid var(--border); border-radius: 8px; padding: 14px 16px 8px; }
        .journey-card-head { display: flex; align-items: baseline; justify-content: space-between; margin-bottom: 4px; }
        .journey-badge { font-size: 0.72rem; font-weight: 700; padding: 2px 8px; border-radius: 10px; color: #fff; }
        .journey-note { color: var(--text-muted); font-size: 0.74rem; margin: -2px 0 4px; }

        .journey-svg { width: 100%; height: auto; display: block; }
        .grid-line { stroke: var(--gridline); stroke-width: 1; }
        .axis-label { font-size: 9px; fill: var(--text-muted); font-family: system-ui, sans-serif; }
        .target-line { fill: none; stroke: var(--text-primary); stroke-width: 1.6; stroke-dasharray: 4 3; opacity: 0.75; }
        .target-dot { fill: var(--text-primary); opacity: 0.85; }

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
        <h1>Journey KPI Tahunan</h1>
        <p class="subtitle">Pencapaian tiap KPI per bulan sepanjang <?= esc($tahun) ?> — aktual vs target.</p>

        <form class="period-form" method="get" action="<?= site_url('dashboard/kpi-journey') ?>">
            <label for="tahun">Tahun:</label>
            <select name="tahun" id="tahun" onchange="this.form.submit()">
                <?php foreach ($availableYears as $y): ?>
                    <option value="<?= esc($y) ?>" <?= $y === $tahun ? 'selected' : '' ?>><?= esc($y) ?></option>
                <?php endforeach; ?>
            </select>
        </form>

        <div class="legend">
            <span><span class="legend-swatch" style="background: var(--status-good)"></span>Batang = aktual (warna mengikuti pencapaian bulan itu)</span>
            <span><span class="legend-line"></span>Garis putus-putus = target</span>
            <span>Arahkan kursor ke batang untuk lihat angka persis</span>
        </div>

        <div class="journey-grid">
            <?php foreach ($journeyItems as [$key, $label, $isCurrency, $targetField]):
                $pcts = [];
                foreach ($months as $m) {
                    $tgt = $m['target'][$targetField] ?? null;
                    $pct = achievement((float) ($m['actual'][$key] ?? 0), $tgt !== null ? (float) $tgt : null);
                    if ($pct !== null) {
                        $pcts[] = $pct;
                    }
                }
                $avgPct = $pcts !== [] ? array_sum($pcts) / count($pcts) : null;
                $avgRole = achievementRole($avgPct);
            ?>
                <div class="journey-card">
                    <div class="journey-card-head">
                        <h2><?= esc($label) ?></h2>
                        <?php if ($avgPct !== null): ?>
                            <span class="journey-badge" style="background: var(--status-<?= $avgRole ?>)">Rata-rata <?= number_format($avgPct, 0) ?>%</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($pcts === []): ?>
                        <p class="journey-note">Belum ada target untuk KPI ini di <?= esc($tahun) ?> — hanya menampilkan aktual.</p>
                    <?php endif; ?>
                    <?= renderJourneyChart($months, $key, $targetField, $isCurrency) ?>
                </div>
            <?php endforeach; ?>
        </div>

        <p class="meta">Tahun: <?= esc($tahun) ?></p>
    </div>
</div>
</body>
</html>
