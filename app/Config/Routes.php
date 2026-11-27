<?php

namespace Config;

use CodeIgniter\Config\Services;

$routes = Services::routes();

if (file_exists(SYSTEMPATH . 'Config/Routes.php')) {
    require SYSTEMPATH . 'Config/Routes.php';
}

$routes->setDefaultNamespace('App\Controllers');
$routes->setDefaultController('ReportController');
$routes->setDefaultMethod('index');
$routes->setTranslateURIDashes(false);
$routes->set404Override();
$routes->setAutoRoute(false);

$routes->get('/', 'ReportController::index', ['filter' => 'authenticatedReports']);
$routes->get('reports', 'ReportController::index', ['filter' => 'authenticatedReports']);
$routes->get('admin/access', 'AdminController::access');
$routes->get('auth/login', 'AuthController::login');
$routes->post('auth/login', 'AuthController::authenticate', ['filter' => 'csrf']);
$routes->post('auth/logout', 'AuthController::logout', ['filter' => 'csrf']);
$routes->get('admin/login', 'AdminController::login');
$routes->post('admin/login', 'AdminController::authenticate', ['filter' => 'csrf']);
$routes->get('admin/users', 'AdminController::users');
$routes->post('admin/users', 'AdminController::createUser', ['filter' => 'csrf']);
$routes->post('admin/users/(:num)', 'AdminController::updateUser/$1', ['filter' => 'csrf']);
$routes->post('admin/settings/authenticated-reports', 'AdminController::updateAuthenticatedReports', ['filter' => 'csrf']);
$routes->post('admin/settings/active-directory', 'AdminController::updateActiveDirectory', ['filter' => 'csrf']);
$routes->post('admin/settings/missing-host-alert/test', 'AdminController::testMissingHostAlert', ['filter' => ['role:admin', 'csrf']]);
$routes->post('admin/settings/missing-host-alert', 'AdminController::updateMissingHostAlert', ['filter' => ['role:admin', 'csrf']]);
$routes->post('admin/settings/smtp', 'AdminController::updateSmtp', ['filter' => 'csrf']);
$routes->post('admin/settings/smtp/test', 'AdminController::testSmtp', ['filter' => 'csrf']);
$routes->get('admin/profile', 'AdminController::profile');
$routes->post('admin/profile', 'AdminController::updateProfile', ['filter' => 'csrf']);
$routes->post('admin/profile/password', 'AdminController::updatePassword', ['filter' => 'csrf']);
$routes->post('admin/logout', 'AdminController::logout', ['filter' => 'csrf']);
$routes->group('admin/catalogs', ['filter' => 'role:admin'], static function ($routes) {
    $routes->get('', 'CatalogController::index');
    $routes->post('management-units', 'CatalogController::saveManagementUnit', ['filter' => 'csrf']);
    $routes->post('management-units/(:num)', 'CatalogController::saveManagementUnit/$1', ['filter' => 'csrf']);
    $routes->post('management-units/(:num)/delete', 'CatalogController::deleteManagementUnit/$1', ['filter' => 'csrf']);
    $routes->post('technical-responsibles', 'CatalogController::saveTechnicalResponsible', ['filter' => 'csrf']);
    $routes->post('technical-responsibles/(:num)', 'CatalogController::saveTechnicalResponsible/$1', ['filter' => 'csrf']);
});
$routes->group('admin/host-responsible-assignment', ['filter' => 'role:admin'], static function ($routes) {
    $routes->get('', 'BatchHostManagementController::legacyResponsible');
    $routes->post('', 'BatchHostManagementController::legacyResponsible', ['filter' => 'csrf']);
});
$routes->group('admin/host-management-migration', ['filter' => 'role:admin'], static function ($routes) {
    $routes->get('', 'BatchHostManagementController::index');
    $routes->post('', 'BatchHostManagementController::migrate', ['filter' => 'csrf']);
});
$routes->group('admin/operating-systems', ['filter' => 'role:admin'], static function ($routes) {
    $routes->get('', 'OperatingSystemPolicyController::index');
    $routes->post('', 'OperatingSystemPolicyController::update', ['filter' => 'csrf']);
});
$routes->group('reports', ['filter' => 'authenticatedReports'], static function ($routes) {
    $routes->get('buscar', 'VmSearchController::index');
    $routes->get('personalizado', 'CustomReportController::index');
    $routes->get('personalizado/detail', 'CustomReportController::detail');
    $routes->post('host-info', 'ReportController::saveHostInfo', ['filter' => 'csrf']);
    $routes->get('vm/day/(:segment)', 'ReportController::vmDay/$1');
    $routes->get('vm', 'ReportController::vmTodos');
    $routes->get('vm-migraveis', 'ReportController::vmMigraveis');
    $routes->get('vm-migraveis/detail', 'ReportController::vmMigraveisDetail');
    $routes->post('vm-migraveis/detail', 'ReportController::vmMigraveisDetail', ['filter' => 'csrf']);
    $routes->get('vm-por-gerencia', 'ReportController::vmPorGerencia');
    $routes->get('vm-por-gerencia/detail', 'ReportController::vmPorGerenciaDetail');
    $routes->post('vm-por-gerencia/detail', 'ReportController::vmPorGerenciaDetail', ['filter' => 'csrf']);
    $routes->get('appliances/todos', 'ReportController::appliancesTodos');
    $routes->get('appliances', 'ReportController::appliances');
    $routes->get('appliances/detail', 'ReportController::appliancesDetail');
    $routes->post('appliances/detail', 'ReportController::appliancesDetail', ['filter' => 'csrf']);
    $routes->get('detail', 'ReportController::detail');
    $routes->post('detail', 'ReportController::detail', ['filter' => 'csrf']);
});
$routes->group('tools/email-test', ['filter' => 'role:user,editor,admin'], static function ($routes) {
    $routes->get('', 'EmailTestController::index');
    $routes->post('', 'EmailTestController::send', ['filter' => 'csrf']);
});
$routes->group('admin/email-test', ['filter' => 'role:admin'], static function ($routes) {
    $routes->get('', 'EmailTestController::settings');
    $routes->post('', 'EmailTestController::saveSettings', ['filter' => 'csrf']);
});
$routes->get('graficos', 'ChartController::index', ['filter' => 'authenticatedReports']);
$routes->group('erratas', ['filter' => 'authenticatedReports'], static function ($routes) {
    $routes->get('por-dia', 'ErrataController::daily');
    $routes->get('com-host', 'ErrataController::hosts');
});
$routes->group('admin/erratas', ['filter' => 'role:admin'], static function ($routes) {
    $routes->get('', 'ErrataController::sources');
    $routes->post('', 'ErrataController::import', ['filter' => 'csrf']);
});
$routes->post('api/erratas/por-dia', 'ErrataController::collect', ['filter' => 'importToken:erratas']);
$routes->post('api/erratas/com-host', 'ErrataController::collectHosts', ['filter' => 'importToken:erratas']);
$routes->group('import', ['filter' => 'role:editor,admin'], static function ($routes) {
    $routes->get('', 'ImportController::form');
    $routes->post('', 'ImportController::index', ['filter' => 'csrf']);
});
$routes->group('admin/coletas/seguranca', ['filter' => 'role:admin'], static function ($routes) {
    $routes->get('', 'HostSecurityController::settings');
    $routes->post('', 'HostSecurityController::saveSettings', ['filter' => 'csrf']);
});
$routes->get('reports/seguranca-hosts', 'HostSecurityController::index', ['filter' => 'authenticatedReports']);
$routes->post('api/coletas/seguranca', 'HostSecurityController::collect', ['filter' => 'importToken:hostSecurity']);
$routes->post('api/import', 'ImportController::api', ['filter' => 'importToken']);

if (file_exists(APPPATH . 'Config/' . ENVIRONMENT . '/Routes.php')) {
    require APPPATH . 'Config/' . ENVIRONMENT . '/Routes.php';
}
