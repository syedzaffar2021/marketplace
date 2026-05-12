<?php

declare(strict_types=1);

/**
 * This file is part of CodeIgniter Shield.
 *
 * (c) CodeIgniter Foundation <admin@codeigniter.com>
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace Config;

use CodeIgniter\Shield\Config\AuthGroups as ShieldAuthGroups;

class AuthGroups extends ShieldAuthGroups
{
    /**
     * --------------------------------------------------------------------
     * Default Group
     * --------------------------------------------------------------------
     * The group that a newly registered user is added to.
     */
    public string $defaultGroup = 'user';

    /**
     * --------------------------------------------------------------------
     * Groups
     * --------------------------------------------------------------------
     * An associative array of the available groups in the system, where the keys
     * are the group names and the values are arrays of the group info.
     *
     * Whatever value you assign as the key will be used to refer to the group
     * when using functions such as:
     *      $user->addGroup('superadmin');
     *
     * @var array<string, array<string, string>>
     *
     * @see https://codeigniter4.github.io/shield/quick_start_guide/using_authorization/#change-available-groups for more info
     */
    public array $groups = [
        'superadmin' => [
            'title'       => 'Super Admin',
            'description' => 'Complete control of the site.',
        ],
        'admin' => [
            'title'       => 'Admin',
            'description' => 'Day to day administrators of the site.',
        ],
        'developer' => [
            'title'       => 'Developer',
            'description' => 'Site programmers.',
        ],
        'user' => [
            'title'       => 'User',
            'description' => 'General users of the site. Often customers.',
        ],
        'beta' => [
            'title'       => 'Beta User',
            'description' => 'Has access to beta-level features.',
        ],
    ];

    /**
     * --------------------------------------------------------------------
     * Permissions
     * --------------------------------------------------------------------
     * The available permissions in the system.
     *
     * If a permission is not listed here it cannot be used.
     */
    public array $permissions = [
        'dashboard.view'        => 'Can see Company Dashboard',

        'users.manage-admins'   => 'Can manage other admins',
        'users.view'            => 'Can view users',
        'users.create'          => 'Can create new non-admin users',
        'users.edit'            => 'Can edit existing non-admin users',
        'users.delete'          => 'Can delete existing non-admin users',

        'groups.view'           => 'Can view groups',
        'groups.create'         => 'Can create new groups',
        'groups.edit'           => 'Can edit existing groups',
        'groups.delete'         => 'Can delete existing groups',

        'settings.view'         => 'Can view users',
        'settings.create'       => 'Can create new non-admin users',
        'settings.edit'         => 'Can edit existing non-admin users',
        'settings.delete'       => 'Can delete existing non-admin users',

        'tenants.view'          => 'Can view tenants',
        'tenants.create'        => 'Can create tenants',
        'tenants.edit'          => 'Can edit tenants',

        'menu-management.view'  => 'Can manage menus',
        'menu-management.create'=> 'Can create new non-admin users',
        'menu-management.edit'  => 'Can edit existing non-admin users',
        'menu-management.delete'=> 'Can delete existing non-admin users',

        'activity-log.view'     => 'Can view activity logs',

        'messages.view'         => 'Can view messages',
        'messages.create'       => 'Can create new messages',
        'messages.edit'         => 'Can edit existing messages',
        'messages.delete'       => 'Can delete existing messages',

        'bolt.manage'           => 'Can Encrypt Files',

        'pos.view'                  => 'Can access POS module',
        'pos.dashboard.view'        => 'Can see POS Dashboard',
        
        'pos.products.view'         => 'Can view product details',
        'pos.products.list'         => 'Can list products',
        'pos.products.create'       => 'Can add products',
        'pos.products.edit'         => 'Can edit products',
        'pos.products.delete'       => 'Can delete products',

        'pos.suppliers.view'        => 'Can view supplier details',
        'pos.suppliers.list'        => 'Can list suppliers',
        'pos.suppliers.create'      => 'Can add suppliers',
        'pos.suppliers.edit'        => 'Can edit suppliers',
        'pos.suppliers.delete'      => 'Can delete suppliers',

        'pos.customers.view'        => 'Can view customer details',
        'pos.customers.list'        => 'Can list customers',
        'pos.customers.create'      => 'Can add customers',
        'pos.customers.edit'        => 'Can edit customers',
        'pos.customers.delete'      => 'Can delete customers',

        'pos.bank-accounts.view'    => 'Can view bank account details',
        'pos.bank-accounts.list'    => 'Can list bank accounts',
        'pos.bank-accounts.create'  => 'Can add bank accounts',
        'pos.bank-accounts.edit'    => 'Can edit bank accounts',
        'pos.bank-accounts.delete'  => 'Can delete bank accounts',

        'pos.sale.view'             => 'Can view sale details',
        'pos.sale.list'             => 'Can list sales',
        'pos.sale.create'           => 'Can create new sales',
        'pos.sale.edit'             => 'Can edit sales',
        'pos.sale.delete'           => 'Can delete/void sales',

        'pos.sales.view'            => 'Can view sale details',
        'pos.sales.list'            => 'Can list sales',
        'pos.sales.create'          => 'Can create new sales',
        'pos.sales.edit'            => 'Can edit sales',
        'pos.sales.delete'          => 'Can delete/void sales',

        'pos.purchase.view'         => 'Can view purchase details',
        'pos.purchase.list'         => 'Can list purchases',
        'pos.purchase.create'       => 'Can create new purchases',
        'pos.purchase.edit'         => 'Can edit purchases',
        'pos.purchase.delete'       => 'Can delete/void purchases',

        'pos.purchases.view'        => 'Can view purchase details',
        'pos.purchases.list'        => 'Can list purchases',
        'pos.purchases.create'      => 'Can create new purchases',
        'pos.purchases.edit'        => 'Can edit purchases',
        'pos.purchases.delete'      => 'Can delete/void purchases',

        'pos.transactions.view'     => 'Can view transaction details',
        'pos.transactions.list'     => 'Can list all transactions',
        'pos.transactions.delete'   => 'Can delete transactions',

        'pos.reports.view'          => 'Can view POS reports',

        'petty-cash.view'           => 'Can view petty cash details',
        'petty-cash.list'           => 'Can list petty cash vouchers',
        'petty-cash.create'         => 'Can add petty cash vouchers',
        'petty-cash.edit'           => 'Can edit petty cash vouchers',
        'petty-cash.delete'         => 'Can delete petty cash vouchers',
    ];

    /**
     * --------------------------------------------------------------------
     * Permissions Matrix
     * --------------------------------------------------------------------
     * Maps permissions to groups.
     *
     * This defines group-level permissions.
     */
    public array $matrix = [
        'superadmin' => [
            'admin.*',
            'groups.*',
            'users.*',
            'settings.*',
            'tenants.*',
            'menu-management.*',
            'activity-log.view',
            'messages.*',
            'bolt.*',
            'pos.*',
            'petty-cash.*',
        ],
        'admin' => [
            'admin.access',
            'tenants.*',
            'users.create',
            'users.edit',
            'users.delete',
            'activity-log.view',
            'beta.access',
            'pos.*',
            'petty-cash.*',
        ],
        'developer' => [
            'admin.access',
            'admin.settings',
            'users.create',
            'users.edit',
            'activity-log.view',
            'beta.access',
        ],
        'user' => [],
        'beta' => [
            'beta.access',
        ],
    ];
}
