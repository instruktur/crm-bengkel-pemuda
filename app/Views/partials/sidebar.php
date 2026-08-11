<?php
/**
 * Shared left sidebar, included near the top of <body> on every page:
 *   <?= view('partials/sidebar', ['active' => 'kpi-sa']) ?>
 *
 * $active must match one of the data-nav-key values below to highlight the current page.
 * The host page's .viz-root rule must set `display:flex; min-height:100vh;` and .wrap must
 * set `flex:1; min-width:0;` for the side-by-side layout to work (see any dashboard view for
 * the pattern).
 *
 * @var string|null $active
 */
$active = $active ?? null;
$isAdmin = session()->get('role') === 'admin';

/*
 * Report menu visibility is per-user (see user_menu_permissions / MenuRegistry) -- admin always
 * sees every report menu; viewer only sees menu_keys explicitly granted to them. This is
 * sidebar-only (UI convenience, an explicit product decision -- not a server-side access
 * control): a viewer who knows/guesses a report URL directly can still open it even if its menu
 * item is hidden here.
 */
$allowedKeys = null;
if (!$isAdmin) {
    $allowedKeys = (new \App\Models\UserMenuPermissionModel())->allowedKeysFor((int) session()->get('userId'));
}

$navGroups = [];
foreach (\App\Libraries\MenuRegistry::REPORT_MENUS as $groupLabel => $items) {
    $visibleItems = [];
    foreach ($items as [$key, $label, $path]) {
        if ($allowedKeys !== null && !in_array($key, $allowedKeys, true)) {
            continue;
        }
        $visibleItems[] = [$key, $label, site_url($path)];
    }
    if ($visibleItems !== []) {
        $navGroups[$groupLabel] = $visibleItems;
    }
}

$adminGroup = [
    'Setting' => [
        ['import',      'Upload Data', site_url('import')],
        ['users',       'Kelola User', site_url('users')],
        ['kpi-targets', 'Target KPI',  site_url('kpi-targets')],
        ['sublet-job-targets', 'Target Pekerjaan Sublet', site_url('sublet-job-targets')],
    ],
];
?>
<style>
    /*
     * Fallback values (2nd arg to var()) apply only when no ancestor .viz-root defines these
     * custom properties -- e.g. the simpler admin/CRUD pages that don't carry the full theme
     * block. Themed dashboard pages are unaffected since their .viz-root value always wins.
     */
    .app-sidebar {
        width: 232px; flex-shrink: 0; box-sizing: border-box;
        border-right: 1px solid var(--border, rgba(11,11,11,0.10)); background: var(--surface, #fcfcfb);
        overflow-x: hidden; overflow-y: auto; height: 100vh; position: sticky; top: 0;
        transition: width 0.15s ease;
    }
    .app-sidebar.collapsed { width: 0; border-right: none; }
    .app-sidebar.collapsed .sidebar-inner { display: none; }
    .sidebar-inner { width: 232px; padding: 14px 0 20px; }
    .sidebar-head { display: flex; align-items: center; justify-content: space-between; padding: 0 14px 14px; }
    .sidebar-head .brand { font-weight: 700; font-size: 0.95rem; color: var(--text-primary, #0b0b0b); }
    .sidebar-toggle, .sidebar-reopen {
        width: 28px; height: 28px; border-radius: 6px; border: 1px solid var(--border, rgba(11,11,11,0.10));
        background: var(--page, #f9f9f7); color: var(--text-secondary, #52514e); cursor: pointer; font-size: 0.85rem; line-height: 1;
    }
    .sidebar-reopen { display: none; position: fixed; top: 14px; left: 14px; z-index: 50; }
    .sidebar-reopen.show { display: block; }
    .sidebar-user { padding: 0 14px 14px; font-size: 0.78rem; color: var(--text-secondary, #52514e); border-bottom: 1px solid var(--border, rgba(11,11,11,0.10)); margin-bottom: 10px; }
    .sidebar-user .role { display: block; color: var(--text-muted, #898781); text-transform: capitalize; }
    .nav-group { padding: 0 10px; margin-bottom: 14px; }
    .nav-group-label { padding: 0 4px; margin-bottom: 4px; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--text-muted, #898781); }
    .nav-empty { padding: 7px 10px; font-size: 0.8rem; color: var(--text-muted, #898781); }
    .nav-link {
        display: block; padding: 7px 10px; border-radius: 6px; font-size: 0.86rem;
        color: var(--text-secondary, #52514e); text-decoration: none;
    }
    .nav-link:hover { background: var(--page, #f9f9f7); color: var(--text-primary, #0b0b0b); }
    .nav-link.active { background: var(--page, #f9f9f7); color: var(--text-primary, #0b0b0b); font-weight: 600; }
    .sidebar-foot { padding: 10px 10px 0; border-top: 1px solid var(--border, rgba(11,11,11,0.10)); margin: 6px 10px 0; }
</style>
<button type="button" class="sidebar-reopen" id="sidebarExpandBtn" aria-label="Buka menu">&raquo;</button>
<aside class="app-sidebar" id="appSidebar">
    <div class="sidebar-inner">
        <div class="sidebar-head">
            <span class="brand">CRM Bengkel</span>
            <button type="button" class="sidebar-toggle" id="sidebarCollapseBtn" aria-label="Ciutkan menu">&laquo;</button>
        </div>
        <div class="sidebar-user">
            <?= esc(session()->get('name')) ?>
            <span class="role"><?= esc(session()->get('role')) ?></span>
        </div>
        <nav>
            <?php if ($navGroups === [] && !$isAdmin): ?>
                <div class="nav-group">
                    <div class="nav-empty">Belum ada menu yang bisa diakses. Hubungi admin.</div>
                </div>
            <?php endif; ?>
            <?php foreach ($navGroups as $groupLabel => $items): ?>
                <div class="nav-group">
                    <div class="nav-group-label"><?= esc($groupLabel) ?></div>
                    <?php foreach ($items as [$key, $label, $url]): ?>
                        <a href="<?= $url ?>" class="nav-link<?= $active === $key ? ' active' : '' ?>"><?= esc($label) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
            <?php if ($isAdmin): foreach ($adminGroup as $groupLabel => $items): ?>
                <div class="nav-group">
                    <div class="nav-group-label"><?= esc($groupLabel) ?></div>
                    <?php foreach ($items as [$key, $label, $url]): ?>
                        <a href="<?= $url ?>" class="nav-link<?= $active === $key ? ' active' : '' ?>"><?= esc($label) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; endif; ?>
        </nav>
        <div class="sidebar-foot">
            <a href="<?= site_url('logout') ?>" class="nav-link">Logout</a>
        </div>
    </div>
</aside>
<script>
(function () {
    var sidebar = document.getElementById('appSidebar');
    var collapseBtn = document.getElementById('sidebarCollapseBtn');
    var expandBtn = document.getElementById('sidebarExpandBtn');

    function setCollapsed(collapsed) {
        sidebar.classList.toggle('collapsed', collapsed);
        if (expandBtn) expandBtn.classList.toggle('show', collapsed);
        try { localStorage.setItem('sidebarCollapsed', collapsed ? '1' : '0'); } catch (e) {}
    }

    if (collapseBtn) collapseBtn.addEventListener('click', function () { setCollapsed(true); });
    if (expandBtn) expandBtn.addEventListener('click', function () { setCollapsed(false); });

    try {
        if (localStorage.getItem('sidebarCollapsed') === '1') setCollapsed(true);
    } catch (e) {}
})();
</script>
