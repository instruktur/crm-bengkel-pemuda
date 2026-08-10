<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

$routes->get('login', 'AuthController::loginForm');
$routes->post('login', 'AuthController::attemptLogin');
$routes->get('logout', 'AuthController::logout');

$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes) {
    $routes->get('dashboard/wip-aging', 'DashboardController::wipAging');
    $routes->get('dashboard/kpi-sa', 'DashboardController::kpiSa');
    $routes->get('dashboard/kpi-teknisi', 'DashboardController::kpiTeknisi');
    $routes->get('dashboard/kpi-journey', 'DashboardController::kpiJourney');
    $routes->get('dashboard/kpi-cabang', 'DashboardController::kpiCabang');
    $routes->get('dashboard/kpi-sublet-aditif', 'DashboardController::kpiSubletAditif');
    $routes->get('dashboard/sbe-next-visit', 'DashboardController::sbeNextVisit');
    $routes->get('dashboard/crt-vin', 'DashboardController::crtVin');
    $routes->get('dashboard/crt-vin/history', 'DashboardController::crtVinHistory');
    $routes->get('dashboard/sbe-next-visit/export', 'DashboardController::sbeNextVisitExport');
    $routes->get('dashboard/nba-nbo', 'DashboardController::nbaNbo');
    $routes->get('dashboard/nba-nbo/export', 'DashboardController::nbaNboExport');
    $routes->get('dashboard/sublet', 'DashboardController::sublet');
    $routes->get('dashboard/parts', 'DashboardController::parts');

    $routes->group('', ['filter' => 'admin'], static function (RouteCollection $routes) {
        $routes->get('import', 'ImportController::index');
        $routes->post('import/upload', 'ImportController::upload');

        $routes->get('users', 'UserManagementController::index');
        $routes->get('users/create', 'UserManagementController::createForm');
        $routes->post('users', 'UserManagementController::store');
        $routes->get('users/(:num)/edit', 'UserManagementController::editForm/$1');
        $routes->post('users/(:num)', 'UserManagementController::update/$1');
        $routes->post('users/(:num)/toggle-active', 'UserManagementController::toggleActive/$1');

        $routes->get('kpi-targets', 'KpiTargetController::index');
        $routes->get('kpi-targets/(:num)/(:num)/edit', 'KpiTargetController::editForm/$1/$2');
        $routes->post('kpi-targets/(:num)/(:num)', 'KpiTargetController::save/$1/$2');

        $routes->get('sublet-job-targets', 'SubletJobTargetController::index');
        $routes->get('sublet-job-targets/(:num)/edit', 'SubletJobTargetController::editForm/$1');
        $routes->post('sublet-job-targets/(:num)', 'SubletJobTargetController::save/$1');

        $routes->post('dashboard/rfm/calculate', 'DashboardController::rfmCalculateNow');
    });
});
