<?php

namespace App\Services;

use App\Models\GroupPermissionModel;
use Config\AuthGroups;

class PermissionService
{
    protected GroupPermissionModel $groupPermModel;
    protected AuthGroups $authConfig;

    public function __construct(?GroupPermissionModel $model = null, ?AuthGroups $config = null)
    {
        $this->groupPermModel = $model ?? new GroupPermissionModel();
        $this->authConfig     = $config ?? config(AuthGroups::class);
    }

    protected function hasGroupPermissionsTable(): bool
    {
        return in_array('group_permissions', $this->groupPermModel->db->listTables(), true);
    }

    /**
     * Get all groups with their combined (static + DB) permissions.
     */
    public function getAllGroupsWithPermissions(): array
    {
        $groups = $this->authConfig->groups;
        $matrix = $this->authConfig->matrix ?? [];
        $hasTable = $this->hasGroupPermissionsTable();

        foreach ($groups as $alias => &$group) {
            $dbRow = $hasTable ? $this->groupPermModel->getByGroup($alias) : null;
            $dbPerms = $dbRow['permissions'] ?? [];

            $merged = array_values(array_unique(array_merge(
                $matrix[$alias] ?? [],
                $dbPerms
            )));

            $group['permissions'] = $merged;
        }

        return $groups;
    }

    /**
     * Get all permissions (from config or DB)
     */
    public function getAllPermissions(): array
    {
        $db = \Config\Database::connect();
        if ($db->tableExists('auth_permissions')) {
            $perms = $db->table('auth_permissions')->get()->getResultArray();
            $data = [];
            foreach ($perms as $p) {
                $data[$p['permission']] = $p['description'];
            }
            return $data;
        }

        return $this->authConfig->permissions;
    }

    /**
     * Get a group's effective permissions.
     */
    public function getGroupPermissions(string $group): array
    {
        $base = $this->authConfig->matrix[$group] ?? [];
        $db   = $this->hasGroupPermissionsTable() ? $this->groupPermModel->getByGroup($group) : null;
        $extra = $db['permissions'] ?? [];

        return array_values(array_unique(array_merge($base, $extra)));
    }

    /**
     * Save or update a group's permissions.
     */
    public function setGroupPermissions(string $group, array $permissions): bool
    {
        if (! $this->hasGroupPermissionsTable()) {
            throw new \RuntimeException('The group_permissions table is missing. Please run the latest migrations first.');
        }

        $existing = $this->groupPermModel->getByGroup($group);
        $data = [
            'group_name'  => $group,
            'permissions' => array_values(array_unique($permissions)),
        ];

        return $existing
            ? $this->groupPermModel->update($existing['id'], $data)
            : $this->groupPermModel->insert($data) !== false;
    }
}
