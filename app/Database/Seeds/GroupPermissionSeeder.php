<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class GroupPermissionSeeder extends Seeder
{
    public function run()
    {
        $db = $this->db;
        
        // Check if the table exists before trying to seed it
        if (! $db->tableExists('group_permissions')) {
            echo "⚠️  group_permissions table not found, skipping seeding.\n";
            return;
        }

        $data = [
            ['group_name' => 'superadmin', 'permissions' => json_encode(['*'])],
            ['group_name' => 'admin', 'permissions' => json_encode(['pos.*', 'petty-cash.*', 'users.view', 'settings.view'])],
        ];

        $this->db->table('group_permissions')->truncate(); // Clear existing to avoid duplicates
        $this->db->table('group_permissions')->insertBatch($data);
        echo "✅ Group permissions seeded.\n";
    }
}
