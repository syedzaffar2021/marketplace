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

    protected function getRuntimeMatrix(): array
    {
        $matrix = setting('AuthGroups.matrix');

        return is_array($matrix) ? $matrix : ($this->authConfig->matrix ?? []);
    }

    protected function normalizePermissions(array $permissions): array
    {
        $permissions = array_filter(array_map(static fn ($permission) => strtolower(trim((string) $permission)), $permissions));

        sort($permissions);

        return array_values(array_unique($permissions));
    }

    protected function expandWildcards(array $permissions): array
    {
        $allPermissions = array_keys($this->getAllPermissions());
        $expanded = [];

        foreach ($permissions as $permission) {
            if (str_ends_with($permission, '.*')) {
                $prefix = substr($permission, 0, -1);
                foreach ($allPermissions as $definedPermission) {
                    if (str_starts_with($definedPermission, $prefix)) {
                        $expanded[] = $definedPermission;
                    }
                }

                continue;
            }

            $expanded[] = $permission;
        }

        return $this->normalizePermissions($expanded);
    }

    protected function hiddenStaticPermissions(string $group, array $selectedPermissions): array
    {
        $visible = array_keys($this->getAllPermissions());
        $visibleLookup = array_flip($visible);
        $staticPermissions = $this->authConfig->matrix[$group] ?? [];
        $hidden = [];

        foreach ($staticPermissions as $permission) {
            if (isset($visibleLookup[$permission])) {
                continue;
            }

            if (str_ends_with($permission, '.*')) {
                $prefix = substr($permission, 0, -1);
                $controlsVisiblePermissions = (bool) array_filter(
                    $visible,
                    static fn ($visiblePermission) => str_starts_with($visiblePermission, $prefix)
                );

                if ($controlsVisiblePermissions) {
                    continue;
                }
            }

            if (in_array($permission, $selectedPermissions, true)) {
                continue;
            }

            $hidden[] = $permission;
        }

        return $hidden;
    }

    /**
     * Get all groups with their combined (static + DB) permissions.
     */
    public function getAllGroupsWithPermissions(): array
    {
        $groups = $this->authConfig->groups;
        $matrix = $this->getRuntimeMatrix();
        $hasTable = $this->hasGroupPermissionsTable();

        foreach ($groups as $alias => &$group) {
            $dbRow = $hasTable ? $this->groupPermModel->getByGroup($alias) : null;
            $dbPerms = $dbRow['permissions'] ?? [];

            $merged = array_values(array_unique(array_merge(
                $matrix[$alias] ?? [],
                $dbPerms
            )));

            $group['permissions'] = $this->expandWildcards($merged);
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
        $matrix = $this->getRuntimeMatrix();
        $base = $matrix[$group] ?? [];
        $db   = $this->hasGroupPermissionsTable() ? $this->groupPermModel->getByGroup($group) : null;
        $extra = $db['permissions'] ?? [];

        return $this->expandWildcards(array_merge($base, $extra));
    }

    /**
     * Save or update a group's permissions.
     */
    public function setGroupPermissions(string $group, array $permissions): bool
    {
        if (! $this->hasGroupPermissionsTable()) {
            throw new \RuntimeException('The group_permissions table is missing. Please run the latest migrations first.');
        }

        $permissions = $this->normalizePermissions($permissions);
        $runtimePermissions = $this->normalizePermissions(array_merge(
            $permissions,
            $this->hiddenStaticPermissions($group, $permissions)
        ));
        $matrix = $this->getRuntimeMatrix();
        $matrix[$group] = $runtimePermissions;

        $existing = $this->groupPermModel->getByGroup($group);
        $data = [
            'group_name'  => $group,
            'permissions' => $permissions,
        ];

        $saved = $existing
            ? $this->groupPermModel->update($existing['id'], $data)
            : $this->groupPermModel->insert($data) !== false;

        if (! $saved) {
            return false;
        }

        setting('AuthGroups.matrix', $matrix);

        return true;
    }
}
