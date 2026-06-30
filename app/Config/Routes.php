<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

$routes->get('/', 'Home::index', ['filter' => 'session']);
$routes->get('assets/(:any)', 'AssetController::serve/$1');
$routes->get('site/logo/(:segment)', 'Settings::siteLogo/$1');

$routes->get('shop/(:segment)', 'Shop::index/$1');
$routes->get('shop/(:segment)/cart', 'Shop::cart/$1');
$routes->post('shop/(:segment)/cart/add', 'Shop::addToCart/$1');
$routes->post('shop/(:segment)/cart/update', 'Shop::updateCart/$1');
$routes->post('shop/(:segment)/cart/remove', 'Shop::removeFromCart/$1');
$routes->post('shop/(:segment)/cart/clear', 'Shop::clearCart/$1');
$routes->get('shop/(:segment)/product/(:num)', 'Shop::product/$1/$2');
$routes->post('shop/(:segment)/checkout', 'Shop::checkout/$1');
$routes->get('shop/(:segment)/order/(:num)', 'Shop::orderStatus/$1/$2');
$routes->get('shop/(:segment)/img/(:segment)', 'Shop::image/$1/$2');
//$routes->get('assets/(.*)', 'AssetController::serve/$1');

$routes->group('dashboard', ['filter' => 'session'], static function ($routes) {
    // $routes->get('/', 'Dashboard::index', ['as' => 'dashboard.index']);
    $routes->get('/', 'Pos::index');
    $routes->get('widgets', 'Dashboard::widgets');
});

$routes->get('construction-pos', 'ConstructionPos::index', ['filter' => 'session']);

$routes->post('tenants/switch', 'Tenants::switch', ['filter' => 'session', 'as' => 'tenants.switch']);

$posRouteFilters = filter_var(getenv('POS_REQUIRE_AUTH') ?: 'false', FILTER_VALIDATE_BOOLEAN) ? ['filter' => 'session'] : [];

$routes->group('pos', $posRouteFilters, static function ($routes) {
    // NOTE: No session filter so API-like calls (such as direct curl) work instantly.
    // Keep this in development if you are testing with cookie auth or non-auth clients.
    $routes->get('/', 'Pos::index');
    $routes->get('refresh-permissions', 'Pos::refreshPermissions');
    $routes->get('dashboardSummary', 'Pos\DashboardController::summary');
    $routes->get('products', 'Pos\ProductsController::index');
    $routes->post('products', 'Pos\ProductsController::index');
    $routes->post('products/delete/(:num)', 'Pos\ProductsController::delete/$1');
    $routes->get('products/image/(:segment)', 'Pos\ProductsController::image/$1');

    $routes->get('companies', 'Pos\SuppliersController::index');
    $routes->post('companies', 'Pos\SuppliersController::index');
    $routes->post('companies/delete/(:num)', 'Pos\SuppliersController::delete/$1');

    $routes->get('bank-accounts', 'Pos\BankAccountsController::index');
    $routes->post('bank-accounts', 'Pos\BankAccountsController::index');
    $routes->post('bank-accounts/delete/(:num)', 'Pos\BankAccountsController::delete/$1');

    $routes->get('customers', 'Pos\CustomersController::index');
    $routes->post('customers', 'Pos\CustomersController::index');
    $routes->post('customers/delete/(:num)', 'Pos\CustomersController::delete/$1');

    $routes->get('sale', 'Pos::sale');
    $routes->get('sales', 'Pos::salesList');
    $routes->get('purchase', 'Pos::purchase');
    $routes->get('purchases', 'Pos::purchasesList');

    $routes->get('transactions', 'Pos\TransactionsController::index');
    $routes->post('transactions', 'Pos\TransactionsController::index');
    $routes->get('transactions/get/(:num)', 'Pos\TransactionsController::get/$1');
    $routes->post('transactions/update/(:num)', 'Pos\TransactionsController::update/$1');
    $routes->post('transactions/delete/(:num)', 'Pos\TransactionsController::delete/$1');
    $routes->post('transactions/complete/(:num)', 'Pos\TransactionsController::complete/$1');
    $routes->get('pending-payments', 'Pos::pendingPayments');
    $routes->get('pending-purchases', 'Pos::pendingPurchases');
    $routes->get('report/(:segment)', 'Pos\ReportsController::show/$1');
});

// Public API for easy cURL testing (no session required). ONLY for local/dev.
$apiPosFilters = filter_var(getenv('POS_REQUIRE_AUTH') ?: 'false', FILTER_VALIDATE_BOOLEAN) ? ['filter' => 'session'] : [];

$routes->group('api/pos', $apiPosFilters, static function ($routes) {
    if (ENVIRONMENT !== 'production') {
        $routes->get('seed', 'Pos\SeedController::asmashah');
    }
    $routes->get('dashboardSummary', 'Pos\DashboardController::summary');
    $routes->get('products', 'Pos\ProductsController::index');
    $routes->post('products', 'Pos\ProductsController::index');
    $routes->post('products/delete/(:num)', 'Pos\ProductsController::delete/$1');
    $routes->get('products/image/(:segment)', 'Pos\ProductsController::image/$1');

    $routes->get('companies', 'Pos\SuppliersController::index');
    $routes->post('companies', 'Pos\SuppliersController::index');
    $routes->post('companies/delete/(:num)', 'Pos\SuppliersController::delete/$1');

    $routes->get('bank-accounts', 'Pos\BankAccountsController::index');
    $routes->post('bank-accounts', 'Pos\BankAccountsController::index');
    $routes->post('bank-accounts/delete/(:num)', 'Pos\BankAccountsController::delete/$1');

    $routes->get('customers', 'Pos\CustomersController::index');
    $routes->post('customers', 'Pos\CustomersController::index');
    $routes->post('customers/delete/(:num)', 'Pos\CustomersController::delete/$1');

    $routes->get('transactions', 'Pos\TransactionsController::index');
    $routes->post('transactions', 'Pos\TransactionsController::index');
    $routes->post('transactions/delete/(:num)', 'Pos\TransactionsController::delete/$1');
    $routes->post('transactions/complete/(:num)', 'Pos\TransactionsController::complete/$1');
    $routes->get('pending-payments', 'Pos::pendingPayments');
    $routes->get('pending-purchases', 'Pos::pendingPurchases');
    $routes->get('report/(:segment)', 'Pos\ReportsController::show/$1');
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
    $routes->get('tenants/(:num)/users', 'Tenants::users/$1', ['filter' => 'accessguard:tenants.edit', 'as' => 'tenants.users']);
    $routes->post('tenants/(:num)/users', 'Tenants::addUser/$1', ['filter' => 'accessguard:tenants.edit', 'as' => 'tenants.users.add']);
    $routes->post('tenants/(:num)/users/remove/(:num)', 'Tenants::removeUser/$1/$2', ['filter' => 'accessguard:tenants.edit', 'as' => 'tenants.users.remove']);
    $routes->post('save-general', 'Settings::saveGeneral');
    $routes->post('save-company', 'Settings::saveCompany');
    $routes->get('tenant/notifications', 'TenantSettings::getNotifications');
    $routes->post('tenant/notifications', 'TenantSettings::saveNotifications');
    $routes->post('tenant/notifications/test', 'TenantSettings::testNotification');
    $routes->get('tenant/notifications/outbox', 'TenantSettings::getOutbox');
    $routes->get('tenant/storefront', 'TenantSettings::getStorefront');
    $routes->post('tenant/storefront', 'TenantSettings::saveStorefront');
    $routes->get('tenant/integrations', 'TenantSettings::getIntegrations');
    $routes->post('tenant/integrations', 'TenantSettings::saveIntegrations');
    $routes->get('tenant/license', 'TenantSettings::getLicense');
    $routes->post('tenant/license', 'TenantSettings::saveLicense');
    $routes->get('platform/integrations', 'Settings::getPlatformIntegrations');
    $routes->post('platform/integrations', 'Settings::savePlatformIntegrations');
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
