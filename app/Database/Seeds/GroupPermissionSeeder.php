<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class GroupPermissionSeeder extends Seeder
{
    public function run()
    {
        $db = $this->db;
        
        // Check if the table exists before trying to seed it
        $tables = array_column($db->listTables(), 'Tables_in_' . $db->database);
        if (! in_array('group_permissions', $tables)) {
            echo "⚠️  group_permissions table not found, skipping seeding.\n";
            return;
        }

        $data = [
            ['group_name' => 'superadmin', 'permissions' => json_encode(['*'])],
            ['group_name' => 'admin', 'permissions' => json_encode(['users.view', 'settings.view'])],
        ];

        $this->db->table('group_permissions')->insertBatch($data);
        echo "✅ Group permissions seeded.\n";
    }
}
