<?php
/**
 * Placeholder scaffold -- content to be built later.
 * @var string $tab
 */
$tabs = [
    'sublet' => 'Sublet',
    'aditif' => 'Aditif',
];

function tabUrl(string $tab): string
{
    return site_url('dashboard/kpi-sublet-aditif') . '?tab=' . urlencode($tab);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>KPI Sublet & Aditif - CRM Bengkel</title>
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
        .subtitle { color: var(--text-secondary); font-size: 0.88rem; margin: 0 0 16px; }

        .tabs { display: flex; gap: 4px; border-bottom: 1px solid var(--border); margin: 4px 0 20px; flex-wrap: wrap; }
        .tab-link { padding: 8px 14px; font-size: 0.86rem; color: var(--text-secondary); text-decoration: none; border-bottom: 2px solid transparent; }
        .tab-link:hover { color: var(--text-primary); }
        .tab-link.active { color: var(--text-primary); font-weight: 600; border-bottom-color: var(--text-primary); }

        .placeholder { background: var(--surface); border: 1px dashed var(--border); border-radius: 8px; padding: 40px 20px; text-align: center; color: var(--text-muted); font-size: 0.9rem; }
    </style>
</head>
<body>
<div class="viz-root">
    <?= view('partials/sidebar', ['active' => 'kpi-sublet-aditif']) ?>
    <div class="wrap">
        <h1>KPI Sublet &amp; Aditif</h1>
        <p class="subtitle">Halaman ini masih placeholder — kontennya akan dibangun menyusul.</p>

        <div class="tabs">
            <?php foreach ($tabs as $key => $label): ?>
                <a href="<?= tabUrl($key) ?>" class="tab-link<?= $tab === $key ? ' active' : '' ?>"><?= esc($label) ?></a>
            <?php endforeach; ?>
        </div>

        <div class="placeholder">Konten <?= esc($tabs[$tab]) ?> belum dibangun.</div>
    </div>
</div>
</body>
</html>
