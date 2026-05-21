<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Services\ActivityLogService;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\HTTP\ResponseInterface;

class Permissions extends BaseController
{
    protected UserModel $userModel;
    protected ActivityLogService $activityLogs;

    public function __construct()
    {
        helper(['auth', 'permissions']);
        $this->userModel = model(UserModel::class);
        $this->activityLogs = service('activityLogService') ?? new ActivityLogService();
    }

    public function index(): string
    {
        $userEntities = $this->userModel
            ->select('id, username')
            ->orderBy('username', 'ASC')
            ->findAll();

        $users = array_map(static function ($user): array {
            if ($user instanceof User) {
                return [
                    'id' => $user->id,
                    'username' => $user->username ?? '',
                ];
            }

            return [
                'id' => $user['id'] ?? null,
                'username' => $user['username'] ?? '',
            ];
        }, $userEntities);

        return view('pages/permissions', [
            'title' => 'Permissions Manager',
            'users' => $users,
        ]);
    }

    /**
     * Returns a rendered permission table partial for the given user.
     */
    public function table(int $userId): string
    {
        helper('permissions');
        return buildPermissionsTable($userId);
    }

    /**
     * AJAX endpoint for toggling a permission for a user.
     */
    public function chgPerm(): ResponseInterface
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid request.']);
        }

        // Require "users.manage-admins" or another admin permission
        if (! has_permission('users.manage-admins')) {
            return $this->response->setJSON(['success' => false, 'message' => lang('App.invalid_permission')]);
        }

        $userId   = (int) $this->request->getPost('user_id');
        $module   = trim((string) $this->request->getPost('module'));
        $operation= trim((string) $this->request->getPost('operation'));
        $active   = $this->request->getPost('active');

        $user = $this->userModel->find($userId);
        if (! $user instanceof User) {
            return $this->response->setJSON(['success' => false, 'message' => 'User not found.']);
        }

        $permKey = strtolower("$module.$operation");

        // validate permission exists in AuthGroups
        $configPerms = setting('AuthGroups.permissions');
        if (! array_key_exists($permKey, $configPerms)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid permission key.']);
        }

        if ($active === '1') {
            $user->addPermission($permKey);
            $ok = in_array($permKey, $user->getPermissions() ?? [], true);
        } else {
            $user->removePermission($permKey);
            $ok = ! in_array($permKey, $user->getPermissions() ?? [], true);
        }

        if ($ok) {
            $this->activityLogs->log(
                $active === '1' ? 'user_permission_granted' : 'user_permission_revoked',
                sprintf(
                    'Permission "%s" was %s for user "%s"',
                    $permKey,
                    $active === '1' ? 'granted' : 'revoked',
                    $user->username ?? ('User #' . $userId)
                )
            );
            
            // Clear menu cache so updated permissions take effect immediately
            service('menuService')->clearSidebarCache();
            cache()->delete('sidebar_tree');
        }

        return $this->response->setJSON([
            'success' => $ok,
            'message' => $ok ? 'Permission updated' : 'Failed to update permission',
        ]);
    }
}
