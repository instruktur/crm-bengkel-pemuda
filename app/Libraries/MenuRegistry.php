<?php

namespace App\Libraries;

/**
 * Single source of truth for the report menus that are subject to per-user visibility
 * (see user_menu_permissions, UserMenuPermissionModel, partials/sidebar.php). Both the sidebar
 * and the user create/edit form (checkbox grid) read from this list, so adding a new report page
 * here is the only place needed to make it show up in both.
 *
 * Deliberately excludes the admin-only "Setting" group (Upload Data, Kelola User, Target KPI,
 * Target Pekerjaan Sublet) -- that stays gated by role=admin as before, not per-user permissions.
 *
 * Each item is [menu_key, label, route path (no leading slash, passed to site_url())].
 */
class MenuRegistry
{
    public const REPORT_MENUS = [
        'Dashboard' => [
            ['wip-aging', 'WIP Aging', 'dashboard/wip-aging'],
            ['kpi-journey', 'KPI Journey', 'dashboard/kpi-journey'],
        ],
        'KPI' => [
            ['kpi-cabang', 'KPI Cabang', 'dashboard/kpi-cabang'],
            ['kpi-sa', 'KPI SA', 'dashboard/kpi-sa'],
            ['kpi-teknisi', 'KPI Teknisi', 'dashboard/kpi-teknisi'],
            ['kpi-sublet-aditif', 'KPI Sublet & Aditif', 'dashboard/kpi-sublet-aditif'],
        ],
        'NBA & NBO' => [
            ['sbe-next-visit', 'Next SBE', 'dashboard/sbe-next-visit'],
            ['nba-nbo', 'Isian NBA & NBO', 'dashboard/nba-nbo'],
        ],
        'CRT-VIN' => [
            ['crt-vin', 'CRT-VIN', 'dashboard/crt-vin'],
            ['crt-vin-history', 'History Service', 'dashboard/crt-vin/history'],
        ],
    ];

    public static function allKeys(): array
    {
        $keys = [];
        foreach (self::REPORT_MENUS as $items) {
            foreach ($items as [$key, , ]) {
                $keys[] = $key;
            }
        }

        return $keys;
    }
}
