<?php

namespace App\Controllers;

use App\Models\TenantModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class Tenants extends BaseController
{
    private TenantModel $tenants;

    public function __construct()
    {
        $this->tenants = new TenantModel();
    }

    public function index(): string
    {
        $tenantContext = service('tenantContext');
        $rows = $tenantContext->availableTenants();

        $db = db_connect();
        foreach ($rows as &$row) {
            $row['users_count'] = $db->table('user_tenants')
                ->where('tenant_id', (int) $row['id'])
                ->countAllResults();
        }
        unset($row);

        return view('pages/tenants/index', [
            'title'   => 'Tenants',
            'tenants' => $rows,
        ]);
    }

    public function create(): string
    {
        return view('pages/tenants/create', [
            'title' => 'Add Tenant',
        ]);
    }

    public function edit(int $id): string|RedirectResponse
    {
        $tenant = $this->findAccessibleTenant($id);

        if (! $tenant) {
            return redirect()->to(site_url('settings/tenants'))->with('notif_error', 'Tenant not found.');
        }

        return view('pages/tenants/edit', [
            'title'  => 'Edit Tenant',
            'tenant' => $tenant,
        ]);
    }

    public function store(): RedirectResponse
    {
        $name = trim((string) $this->request->getPost('name'));
        $slug = trim((string) $this->request->getPost('slug'));
        $description = trim((string) $this->request->getPost('description'));
        $email = trim((string) $this->request->getPost('email'));
        $contact = trim((string) $this->request->getPost('contact'));
        $isActive = $this->request->getPost('is_active') === '1';
        $assignCurrentUser = $this->request->getPost('assign_current_user') === '1';

        if ($name === '') {
            return redirect()->back()->withInput()->with('notif_error', 'Tenant name is required.');
        }

        $slug = $slug !== '' ? $this->normalizeSlug($slug) : $this->normalizeSlug($name);

        if ($slug === '') {
            return redirect()->back()->withInput()->with('notif_error', 'Tenant slug is required.');
        }

        if ($this->tenants->where('slug', $slug)->first()) {
            return redirect()->back()->withInput()->with('notif_error', 'Tenant slug already exists.');
        }

        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->withInput()->with('notif_error', 'Tenant email is not valid.');
        }

        $tenantId = $this->tenants->insert([
            'name'        => $name,
            'slug'        => $slug,
            'description' => $description !== '' ? $description : null,
            'email'       => $email !== '' ? $email : null,
            'contact'     => $contact !== '' ? $contact : null,
            'is_active'   => $isActive ? 1 : 0,
        ]);

        if (! $tenantId) {
            return redirect()->back()->withInput()->with('notif_error', 'Unable to create tenant.');
        }

        if ($assignCurrentUser) {
            $this->assignCurrentUser((int) $tenantId);
        }

        service('activityLogService')->log('tenant_created', sprintf('Tenant "%s" was created', $name));

        return redirect()->to(site_url('settings/tenants'))->with('notif_success', 'Tenant created.');
    }

    public function update(int $id): RedirectResponse
    {
        $tenant = $this->findAccessibleTenant($id);

        if (! $tenant) {
            return redirect()->to(site_url('settings/tenants'))->with('notif_error', 'Tenant not found.');
        }

        $name = trim((string) $this->request->getPost('name'));
        $slug = trim((string) $this->request->getPost('slug'));
        $description = trim((string) $this->request->getPost('description'));
        $email = trim((string) $this->request->getPost('email'));
        $contact = trim((string) $this->request->getPost('contact'));
        $isActive = $this->request->getPost('is_active') === '1';

        if ($name === '') {
            return redirect()->back()->withInput()->with('notif_error', 'Tenant name is required.');
        }

        $slug = $slug !== '' ? $this->normalizeSlug($slug) : $this->normalizeSlug($name);

        if ($slug === '') {
            return redirect()->back()->withInput()->with('notif_error', 'Tenant slug is required.');
        }

        $existingSlug = $this->tenants->where('slug', $slug)->first();
        if ($existingSlug && (int) $existingSlug['id'] !== $id) {
            return redirect()->back()->withInput()->with('notif_error', 'Tenant slug already exists.');
        }

        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->withInput()->with('notif_error', 'Tenant email is not valid.');
        }

        if (($tenant['slug'] ?? '') === 'default') {
            $slug = 'default';
            $isActive = true;
        }

        $this->tenants->update($id, [
            'name'        => $name,
            'slug'        => $slug,
            'description' => $description !== '' ? $description : null,
            'email'       => $email !== '' ? $email : null,
            'contact'     => $contact !== '' ? $contact : null,
            'is_active'   => $isActive ? 1 : 0,
        ]);

        service('activityLogService')->log('tenant_updated', sprintf('Tenant "%s" was updated', $name));

        return redirect()->to(site_url('settings/tenants'))->with('notif_success', 'Tenant updated.');
    }

    public function switch(): RedirectResponse
    {
        $tenantId = (int) $this->request->getPost('tenant_id');
        $returnUrl = $this->request->getPost('return_url') ?? '';
        $tenantContext = service('tenantContext');

        if (! $tenantContext->canSwitchTenants()) {
            return redirect()->to($returnUrl ?: '/')->with('notif_error', 'Tenant switching is not available for this account.');
        }

        foreach ($tenantContext->availableTenants() as $tenant) {
            if ((int) $tenant['id'] === $tenantId) {
                $tenantContext->setCurrent($tenantId);
                // Stay on the same page — use returned URL, avoid asset files
                $safeUrl = $returnUrl;
                if (str_contains($safeUrl, '/assets/') || preg_match('/\\.(css|js|png|jpg|jpeg|svg|ico|webp|mp3|mp4)$/', $safeUrl)) {
                    $safeUrl = '/';
                }
                return redirect()->to($safeUrl)->with('notif_success', 'Tenant switched.');
            }
        }

        // Fallback: redirect to current tenant's shop if no match found
        $currentTenant = $tenantContext->tenant();
        if ($currentTenant && isset($currentTenant['slug'])) {
            return redirect()->to('/shop/' . rawurlencode((string) $currentTenant['slug']))
                ->with('notif_error', 'You do not have access to that tenant.');
        }

        return redirect()->to('/')->with('notif_error', 'You do not have access to that tenant.');
    }

    public function toggleStatus(int $id): RedirectResponse
    {
        $tenant = $this->findAccessibleTenant($id);

        if (! $tenant) {
            return redirect()->back()->with('notif_error', 'Tenant not found.');
        }

        if (($tenant['slug'] ?? '') === 'default' && (int) ($tenant['is_active'] ?? 1) === 1) {
            return redirect()->back()->with('notif_error', 'The default tenant cannot be disabled.');
        }

        $this->tenants->update($id, [
            'is_active' => (int) ($tenant['is_active'] ?? 1) === 1 ? 0 : 1,
        ]);

        service('activityLogService')->log('tenant_status_updated', sprintf('Tenant "%s" status was updated', $tenant['name'] ?? ('Tenant #' . $id)));

        return redirect()->back()->with('notif_success', 'Tenant status updated.');
    }

    public function users(int $id): ResponseInterface
    {
        $tenant = $this->findAccessibleTenant($id);

        if (! $tenant) {
            return $this->jsonError('Tenant not found.', 404);
        }

        return $this->response->setJSON([
            'success' => true,
            'tenant'  => [
                'id'   => (int) $tenant['id'],
                'name' => (string) ($tenant['name'] ?? ''),
            ],
            'users'   => $this->tenantUsers($id),
            'available_users' => $this->availableUsersForTenant($id),
        ]);
    }

    public function addUser(int $id): ResponseInterface
    {
        $tenant = $this->findAccessibleTenant($id);

        if (! $tenant) {
            return $this->jsonError('Tenant not found.', 404);
        }

        $userId = (int) $this->request->getPost('user_id');
        if ($userId <= 0) {
            return $this->jsonError('Please select a user.', 422);
        }

        if (! $this->userExists($userId)) {
            return $this->jsonError('User not found.', 404);
        }

        $db = db_connect();
        $exists = $db->table('user_tenants')
            ->where('tenant_id', $id)
            ->where('user_id', $userId)
            ->countAllResults() > 0;

        if (! $exists) {
            $db->table('user_tenants')->insert([
                'user_id'    => $userId,
                'tenant_id'  => $id,
                'is_owner'   => $this->request->getPost('is_owner') === '1' ? 1 : 0,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            service('activityLogService')->log(
                'tenant_user_added',
                sprintf('User #%d was added to tenant "%s"', $userId, (string) ($tenant['name'] ?? ('Tenant #' . $id)))
            );
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => $exists ? 'User is already assigned to this tenant.' : 'User added to tenant.',
            'users'   => $this->tenantUsers($id),
            'available_users' => $this->availableUsersForTenant($id),
            'users_count' => $this->tenantUserCount($id),
        ]);
    }

    public function removeUser(int $id, int $userId): ResponseInterface
    {
        $tenant = $this->findAccessibleTenant($id);

        if (! $tenant) {
            return $this->jsonError('Tenant not found.', 404);
        }

        $db = db_connect();
        $assignedCount = $db->table('user_tenants')
            ->where('tenant_id', $id)
            ->countAllResults();

        if ($assignedCount <= 1) {
            return $this->jsonError('A tenant must have at least one assigned user.', 422);
        }

        $db->table('user_tenants')
            ->where('tenant_id', $id)
            ->where('user_id', $userId)
            ->delete();

        service('activityLogService')->log(
            'tenant_user_removed',
            sprintf('User #%d was removed from tenant "%s"', $userId, (string) ($tenant['name'] ?? ('Tenant #' . $id)))
        );

        return $this->response->setJSON([
            'success' => true,
            'message' => 'User removed from tenant.',
            'users'   => $this->tenantUsers($id),
            'available_users' => $this->availableUsersForTenant($id),
            'users_count' => $this->tenantUserCount($id),
        ]);
    }

    private function findAccessibleTenant(int $id): ?array
    {
        foreach (service('tenantContext')->availableTenants() as $tenant) {
            if ((int) $tenant['id'] === $id) {
                return $tenant;
            }
        }

        return null;
    }

    private function tenantUsers(int $tenantId): array
    {
        return db_connect()->table('user_tenants')
            ->select('users.id, users.username, users.active, auth_identities.secret AS email, user_tenants.is_owner, user_tenants.created_at')
            ->join('users', 'users.id = user_tenants.user_id')
            ->join('auth_identities', "auth_identities.user_id = users.id AND auth_identities.type = 'email_password'", 'left')
            ->where('user_tenants.tenant_id', $tenantId)
            ->orderBy('user_tenants.is_owner', 'DESC')
            ->orderBy('users.username', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function availableUsersForTenant(int $tenantId): array
    {
        return db_connect()->table('users')
            ->select('users.id, users.username, users.active, auth_identities.secret AS email')
            ->join('auth_identities', "auth_identities.user_id = users.id AND auth_identities.type = 'email_password'", 'left')
            ->where('users.deleted_at', null)
            ->whereNotIn('users.id', static function ($builder) use ($tenantId) {
                return $builder->select('user_id')
                    ->from('user_tenants')
                    ->where('tenant_id', $tenantId);
            })
            ->orderBy('users.username', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function tenantUserCount(int $tenantId): int
    {
        return db_connect()->table('user_tenants')
            ->where('tenant_id', $tenantId)
            ->countAllResults();
    }

    private function userExists(int $userId): bool
    {
        return db_connect()->table('users')
            ->where('id', $userId)
            ->where('deleted_at', null)
            ->countAllResults() > 0;
    }

    private function jsonError(string $message, int $statusCode): ResponseInterface
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setJSON(['success' => false, 'message' => $message]);
    }

    private function normalizeSlug(string $value): string
    {
        $slug = strtolower(trim($value));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';

        return trim($slug, '-');
    }

    private function assignCurrentUser(int $tenantId): void
    {
        $userId = auth()->user()?->id;

        if (! $userId) {
            return;
        }

        $db = db_connect();
        $exists = $db->table('user_tenants')
            ->where('user_id', (int) $userId)
            ->where('tenant_id', $tenantId)
            ->countAllResults() > 0;

        if ($exists) {
            return;
        }

        $db->table('user_tenants')->insert([
            'user_id'    => (int) $userId,
            'tenant_id'  => $tenantId,
            'is_owner'   => 1,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
