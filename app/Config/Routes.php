<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

$routes->get('/', 'Home::index', ['filter' => 'session']);
$routes->get('assets/(:any)', 'AssetController::serve/$1');
$routes->get('site/logo/(:segment)', 'Settings::siteLogo/$1');
//$routes->get('assets/(.*)', 'AssetController::serve/$1');

$routes->group('dashboard', ['filter' => 'session'], static function ($routes) {
    $routes->get('/', 'Dashboard::index', ['as' => 'dashboard.index']);
    $routes->get('widgets', 'Dashboard::widgets');
});

$routes->get('construction-pos', 'ConstructionPos::index', ['filter' => 'session']);

$routes->post('tenants/switch', 'Tenants::switch', ['filter' => 'session', 'as' => 'tenants.switch']);

$routes->group('pos', [], static function ($routes) {
    // NOTE: No session filter so API-like calls (such as direct curl) work instantly.
    // Keep this in development if you are testing with cookie auth or non-auth clients.
    $routes->get('/', 'Pos::index');
    $routes->get('dashboardSummary', 'Pos::dashboardSummary');
    $routes->get('products', 'Pos::products');
    $routes->post('products', 'Pos::products');
    $routes->post('products/delete/(:num)', 'Pos::productDelete/$1');
    $routes->get('products/image/(:segment)', 'Pos::productImage/$1');

    $routes->get('companies', 'Pos::companies');
    $routes->post('companies', 'Pos::companies');
    $routes->post('companies/delete/(:num)', 'Pos::companyDelete/$1');

    $routes->get('customers', 'Pos::customers');
    $routes->post('customers', 'Pos::customers');
    $routes->post('customers/delete/(:num)', 'Pos::customerDelete/$1');

    $routes->get('sale', 'Pos::sale');
    $routes->get('purchase', 'Pos::purchase');

    $routes->get('transactions', 'Pos::transactions');
    $routes->post('transactions', 'Pos::transactions');
    $routes->post('transactions/delete/(:num)', 'Pos::transactionDelete/$1');
    $routes->get('pending-payments', 'Pos::pendingPayments');
    $routes->get('pending-purchases', 'Pos::pendingPurchases');
    $routes->get('report/(:segment)', 'Pos::report/$1');
});

// Public API for easy cURL testing (no session required). ONLY for local/dev.
$routes->group('api/pos', [], static function ($routes) {
    $routes->get('seed', 'Pos::seedAsmashahData');
    $routes->get('dashboardSummary', 'Pos::dashboardSummary');
    $routes->get('products', 'Pos::products');
    $routes->post('products', 'Pos::products');
    $routes->post('products/delete/(:num)', 'Pos::productDelete/$1');
    $routes->get('products/image/(:segment)', 'Pos::productImage/$1');

    $routes->get('companies', 'Pos::companies');
    $routes->post('companies', 'Pos::companies');
    $routes->post('companies/delete/(:num)', 'Pos::companyDelete/$1');

    $routes->get('customers', 'Pos::customers');
    $routes->post('customers', 'Pos::customers');
    $routes->post('customers/delete/(:num)', 'Pos::customerDelete/$1');

    $routes->get('transactions', 'Pos::transactions');
    $routes->post('transactions', 'Pos::transactions');
    $routes->post('transactions/delete/(:num)', 'Pos::transactionDelete/$1');
    $routes->get('pending-payments', 'Pos::pendingPayments');
    $routes->get('pending-purchases', 'Pos::pendingPurchases');
    $routes->get('report/(:segment)', 'Pos::report/$1');
});

$routes->group('category', ['filter' => 'session'], static function ($routes) {
    $routes->get('/', 'MenuManagement::index');
    $routes->post('create', 'MenuManagement::createCategory');
    $routes->get('list', 'MenuManagement::listCategories');
    $routes->get('get/(:num)', 'MenuManagement::getCategory/$1');
    $routes->post('update', 'MenuManagement::updateCategory');
    $routes->post('delete', 'MenuManagement::deleteCategory');
    $routes->post('reorder', 'MenuManagement::reorderCategory');
});

$routes->group('menu-management', ['filter' => 'accessguard:menu-management.view'], static function ($routes) {
    $routes->get('/', 'MenuManagement::index');
    $routes->get('view', 'MenuManagement::view');
    $routes->post('create', 'MenuManagement::create', ['filter' => 'accessguard:menu-management.create']);
    $routes->post('update', 'MenuManagement::update', ['filter' => 'accessguard:menu-management.update']);
    $routes->post('delete', 'MenuManagement::delete', ['filter' => 'accessguard:menu-management.delete']);
    $routes->get('debug', 'MenuManagement::debug');
    $routes->post('reorder', 'MenuManagement::reorder');
    $routes->get('tree', 'MenuManagement::tree');
    $routes->get('get/(:num)', 'MenuManagement::get/$1');
});

$routes->group('settings', ['filter' => 'session'], static function ($routes) {
    $routes->get('/', 'Settings::index');
    $routes->get('tenants', 'Tenants::index', ['filter' => 'accessguard:tenants.view', 'as' => 'tenants.index']);
    $routes->get('tenants/create', 'Tenants::create', ['filter' => 'accessguard:tenants.create', 'as' => 'tenants.create']);
    $routes->get('tenants/edit/(:num)', 'Tenants::edit/$1', ['filter' => 'accessguard:tenants.edit', 'as' => 'tenants.edit']);
    $routes->post('tenants', 'Tenants::store', ['filter' => 'accessguard:tenants.create', 'as' => 'tenants.store']);
    $routes->post('tenants/update/(:num)', 'Tenants::update/$1', ['filter' => 'accessguard:tenants.edit', 'as' => 'tenants.update']);
    $routes->post('tenants/toggle/(:num)', 'Tenants::toggleStatus/$1', ['filter' => 'accessguard:tenants.edit', 'as' => 'tenants.toggle']);
    $routes->post('save-general', 'Settings::saveGeneral');
    $routes->post('save-company', 'Settings::saveCompany');
    $routes->get('php-info', 'Settings::phpInfo');
    $routes->post('forget', 'Settings::forget'); // optional reset button per key
});

$routes->group('auth-permissions', ['filter' => 'session'], static function ($routes) {
    $routes->get('/', 'Permissions::index');
    $routes->get('table/(:num)', 'Permissions::table/$1');
    $routes->post('chgPerm', 'Permissions::chgPerm');
});

$routes->group('users', ['filter' => 'session'], static function ($routes) {
    $routes->get('/',                'Users::index', ['as' => 'users.index']);

    // AJAX – Users
    $routes->get('list',             'Users::listUsers');
    $routes->post('create',          'Users::createUser');
    $routes->post('update',          'Users::updateUser');
    $routes->post('delete',          'Users::deleteUser');

    // AJAX – Groups (from config)
    $routes->get('groups/list',      'Users::listConfigGroups');

    // AJAX – User↔Groups assignment
    $routes->get('user-groups',      'Users::getUserGroups');     // ?id=USER_ID
    $routes->post('user-groups/set', 'Users::setUserGroups');     // id, groups[]=alias
});

$routes->group('auth-groups', ['filter' => 'accessguard:admin.settings'], static function($routes) {
    $routes->get('/', 'GroupPermissions::index');           // page
    $routes->get('groups', 'GroupPermissions::groups');     // list config groups + merged perms
    $routes->get('permissions', 'GroupPermissions::perms'); // list all defined permissions (grouped)
    $routes->post('save', 'GroupPermissions::save');        // save overrides for a group
});

$routes->group('activity-log', ['filter' => 'accessguard:activity-log.view'], static function ($routes) {
    $routes->get('/', 'ActivityLog::index', ['as' => 'activity-log.index']);
    $routes->get('data', 'ActivityLog::data', ['as' => 'activity-log.data']);
});

$routes->group('profile', ['filter' => 'session'], static function ($routes) {
    $routes->get('/', 'ProfileController::index', ['as' => 'profile']);
    $routes->post('update', 'ProfileController::updateProfile');
    $routes->post('change-password', 'ProfileController::changePassword');
});

$routes->group('messages', ['filter' => 'session'], static function($routes) {
    $routes->get('/',           'Messages::index',   ['as' => 'messages.index']);
    $routes->get('inbox',       'Messages::inbox',   ['as' => 'messages.inbox']);
    $routes->get('outbox',      'Messages::outbox',  ['as' => 'messages.outbox']);
    $routes->get('compose',     'Messages::compose', ['as' => 'messages.compose']);
    $routes->post('send',       'Messages::send',    ['as' => 'messages.send']);
    $routes->get('show/(:num)', 'Messages::show/$1', ['as' => 'messages.show']);
    $routes->post('delete/(:num)', 'Messages::delete/$1', ['as' => 'messages.delete']);
    $routes->get('unread-count', 'Messages::unreadCount', ['as' => 'messages.unreadCount']);
    $routes->get('inbox-preview', 'Messages::inboxPreview', ['as' => 'messages.inboxPreview']);

});

$routes->group('petty-cash', ['filter' => 'session'], static function ($routes) {
    $routes->get('/', 'PettyCash::index');
    $routes->get('list', 'PettyCash::list');
    $routes->post('store', 'PettyCash::store');
});

$routes->group('bolt', ['filter' => 'accessguard:bolt.manage'], static function ($routes) {
    $routes->get('/', 'Bolt::index', ['filter' => 'accessguard:bolt.manage'], ['as' => 'bolt.index']);
    $routes->post('encrypt/(:segment)', 'Bolt::encrypt/$1', ['as' => 'bolt.encrypt']);
});

$routes->group('oauth', ['namespace' => 'App\Controllers\Auth'], static function ($routes) {
    $routes->get('(:alpha)/redirect', 'SocialAuthController::redirect/$1');
    $routes->get('(:alpha)/callback', 'SocialAuthController::callback/$1');
});

// Idle Timer
$routes->group('auth', ['filter' => 'session'], static function ($routes) {
    $routes->get('ping', 'Auth\IdleController::ping');
    $routes->get('force-logout', 'Auth\IdleController::forceLogout');
});

service('auth')->routes($routes);
