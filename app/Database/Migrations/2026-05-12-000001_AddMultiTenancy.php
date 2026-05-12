<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddMultiTenancy extends Migration
{
    private array $tenantTables = [
        'products',
        'companies',
        'customers',
        'pos_transactions',
        'petty_cash',
        'activity_logs',
        'user_details',
    ];

    public function up()
    {
        $this->createTenantTables();

        $tenantId = $this->ensureDefaultTenant();

        foreach ($this->tenantTables as $table) {
            if (! $this->db->tableExists($table)) {
                continue;
            }

            if (! $this->db->fieldExists('tenant_id', $table)) {
                $this->forge->addColumn($table, [
                    'tenant_id' => [
                        'type'     => 'INT',
                        'unsigned' => true,
                        'null'     => true,
                        'after'    => 'id',
                    ],
                ]);
                $this->db->query(sprintf(
                    'ALTER TABLE `%s` ADD INDEX `%s` (`tenant_id`)',
                    $table,
                    'idx_' . $table . '_tenant_id'
                ));
            }

            $this->db->table($table)
                ->groupStart()
                    ->where('tenant_id', null)
                    ->orWhere('tenant_id', 0)
                ->groupEnd()
                ->update(['tenant_id' => $tenantId]);
        }

        $this->assignExistingUsers($tenantId);
        $this->ensureTenantMenus();
    }

    public function down()
    {
        $this->removeTenantMenus();

        foreach (array_reverse($this->tenantTables) as $table) {
            if ($this->db->tableExists($table) && $this->db->fieldExists('tenant_id', $table)) {
                $this->forge->dropColumn($table, 'tenant_id');
            }
        }

        $this->forge->dropTable('user_tenants', true);
        $this->forge->dropTable('tenants', true);
    }

    private function createTenantTables(): void
    {
        if (! $this->db->tableExists('tenants')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                ],
                'slug' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                ],
                'description' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'email' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                    'null'       => true,
                ],
                'contact' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'is_active' => [
                    'type'    => 'TINYINT',
                    'default' => 1,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('slug');
            $this->forge->createTable('tenants', true);
        }

        $this->ensureTenantTableColumns();

        if (! $this->db->tableExists('user_tenants')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'user_id' => [
                    'type'     => 'INT',
                    'unsigned' => true,
                ],
                'tenant_id' => [
                    'type'     => 'INT',
                    'unsigned' => true,
                ],
                'is_owner' => [
                    'type'    => 'TINYINT',
                    'default' => 0,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['tenant_id', 'user_id']);
            $this->forge->addUniqueKey(['user_id', 'tenant_id']);
            $this->forge->createTable('user_tenants', true);
        }

        $this->ensureUserTenantTableColumns();
    }

    private function ensureTenantTableColumns(): void
    {
        if (! $this->db->fieldExists('is_active', 'tenants')) {
            $after = $this->db->fieldExists('contact', 'tenants') ? 'contact' : 'slug';
            $this->forge->addColumn('tenants', [
                'is_active' => [
                    'type'    => 'TINYINT',
                    'default' => 1,
                    'after'   => $after,
                ],
            ]);
        }

        $profileFields = [
            'description' => [
                'type'  => 'TEXT',
                'null'  => true,
                'after' => 'slug',
            ],
            'email' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
                'after'      => 'description',
            ],
            'contact' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'after'      => 'email',
            ],
        ];

        foreach ($profileFields as $field => $definition) {
            if (! $this->db->fieldExists($field, 'tenants')) {
                $this->forge->addColumn('tenants', [
                    $field => $definition,
                ]);
            }
        }

        foreach (['created_at', 'updated_at'] as $field) {
            if (! $this->db->fieldExists($field, 'tenants')) {
                $this->forge->addColumn('tenants', [
                    $field => [
                        'type' => 'DATETIME',
                        'null' => true,
                    ],
                ]);
            }
        }
    }

    private function ensureUserTenantTableColumns(): void
    {
        if (! $this->db->fieldExists('is_owner', 'user_tenants')) {
            $this->forge->addColumn('user_tenants', [
                'is_owner' => [
                    'type'    => 'TINYINT',
                    'default' => 0,
                    'after'   => 'tenant_id',
                ],
            ]);
        }

        if (! $this->db->fieldExists('created_at', 'user_tenants')) {
            $this->forge->addColumn('user_tenants', [
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
        }
    }

    private function ensureDefaultTenant(): int
    {
        $tenant = $this->db->table('tenants')
            ->where('slug', 'default')
            ->get(1)
            ->getRowArray();

        if ($tenant) {
            return (int) $tenant['id'];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('tenants')->insert([
            'name'       => 'Default Tenant',
            'slug'       => 'default',
            'is_active'  => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return (int) $this->db->insertID();
    }

    private function assignExistingUsers(int $tenantId): void
    {
        if (! $this->db->tableExists('users')) {
            return;
        }

        $users = $this->db->table('users')->select('id')->get()->getResultArray();
        $now = date('Y-m-d H:i:s');

        foreach ($users as $user) {
            $exists = $this->db->table('user_tenants')
                ->where('user_id', (int) $user['id'])
                ->where('tenant_id', $tenantId)
                ->countAllResults() > 0;

            if ($exists) {
                continue;
            }

            $this->db->table('user_tenants')->insert([
                'user_id'    => (int) $user['id'],
                'tenant_id'  => $tenantId,
                'is_owner'   => 1,
                'created_at' => $now,
            ]);
        }
    }

    private function ensureTenantMenus(): void
    {
        if (! $this->db->tableExists('menu_categories') || ! $this->db->tableExists('menus')) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $category = $this->db->table('menu_categories')
            ->where('menu_category', 'System Settings')
            ->get(1)
            ->getRowArray();

        if (! $category) {
            $this->db->table('menu_categories')->insert([
                'menu_category'   => 'System Settings',
                'permission_name' => 'settings.view',
                'position'        => 20,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
            $categoryId = (int) $this->db->insertID();
        } else {
            $categoryId = (int) $category['id'];
        }

        $settingsMenu = $this->db->table('menus')
            ->where('title', 'Settings')
            ->groupStart()
                ->where('route', '#')
                ->orWhere('route', '')
                ->orWhere('route', null)
            ->groupEnd()
            ->get(1)
            ->getRowArray();

        if (! $settingsMenu) {
            $this->db->table('menus')->insert([
                'parent_id'   => null,
                'category_id' => $categoryId,
                'title'       => 'Settings',
                'icon'        => 'fa fa-cog',
                'route'       => '#',
                'permission'  => 'settings.view',
                'position'    => 10,
                'is_active'   => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
            $settingsMenuId = (int) $this->db->insertID();
        } else {
            $settingsMenuId = (int) $settingsMenu['id'];
        }

        $children = [
            [
                'title'      => 'Tenants',
                'icon'       => 'fas fa-building',
                'route'      => 'settings/tenants',
                'permission' => 'tenants.view',
                'position'   => 30,
            ],
            [
                'title'      => 'Add Tenant',
                'icon'       => 'fas fa-plus',
                'route'      => 'settings/tenants/create',
                'permission' => 'tenants.create',
                'position'   => 40,
            ],
        ];

        foreach ($children as $child) {
            $exists = $this->db->table('menus')
                ->where('route', $child['route'])
                ->get(1)
                ->getRowArray();

            $payload = $child + [
                'parent_id'   => $settingsMenuId,
                'category_id' => $categoryId,
                'is_active'   => 1,
                'updated_at'  => $now,
            ];

            if ($exists) {
                $this->db->table('menus')
                    ->where('id', (int) $exists['id'])
                    ->update($payload);
                continue;
            }

            $payload['created_at'] = $now;
            $this->db->table('menus')->insert($payload);
        }

        if (class_exists(\App\Services\MenuService::class)) {
            (new \App\Services\MenuService())->clearSidebarCache();
        }
    }

    private function removeTenantMenus(): void
    {
        if (! $this->db->tableExists('menus')) {
            return;
        }

        $this->db->table('menus')
            ->whereIn('route', ['settings/tenants', 'settings/tenants/create'])
            ->delete();

        if (class_exists(\App\Services\MenuService::class)) {
            (new \App\Services\MenuService())->clearSidebarCache();
        }
    }
}
