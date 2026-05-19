<?= $this->extend('layouts/main') ?>

<?= $this->section('pageTitle') ?>Tenants<?= $this->endSection() ?>
<?= $this->section('pageSubtitle') ?>Manage tenant workspaces and onboarding status.<?= $this->endSection() ?>
<?= $this->section('pageActions') ?>
    <a href="<?= site_url('settings/tenants/create') ?>" class="btn btn-sm btn-primary">
        <i class="fas fa-plus me-1"></i> Add Tenant
    </a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?= $this->include('components/alerts') ?>

<div class="card shadow-sm">
    <div class="card-header d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center">
            <i class="fas fa-building me-2"></i>
            <h5 class="mb-0">Tenant List</h5>
        </div>
        <a href="<?= site_url('settings/tenants/create') ?>" class="btn btn-sm btn-outline-primary d-md-none">
            <i class="fas fa-plus"></i>
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-striped align-middle mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Slug</th>
                    <th>Contact</th>
                    <th>Users</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tenants)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">No tenants found.</td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($tenants as $tenant): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= esc($tenant['name']) ?></div>
                            <?php if (! empty($tenant['description'])): ?>
                                <div class="text-muted small"><?= esc($tenant['description']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><code><?= esc($tenant['slug']) ?></code></td>
                        <td>
                            <?php if (! empty($tenant['email'])): ?>
                                <div><i class="fas fa-envelope me-1 text-muted"></i><?= esc($tenant['email']) ?></div>
                            <?php endif; ?>
                            <?php if (! empty($tenant['contact'])): ?>
                                <div class="text-muted small"><i class="fas fa-phone me-1"></i><?= esc($tenant['contact']) ?></div>
                            <?php endif; ?>
                            <?php if (empty($tenant['email']) && empty($tenant['contact'])): ?>
                                <span class="text-muted small">Not set</span>
                            <?php endif; ?>
                        </td>
                        <td id="tenantUsersCount<?= (int) $tenant['id'] ?>"><?= esc((string) ($tenant['users_count'] ?? 0)) ?></td>
                        <td>
                            <?php if ((int) ($tenant['is_active'] ?? 0) === 1): ?>
                                <span class="badge bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td><?= esc($tenant['created_at'] ?? '') ?></td>
                        <td class="text-end">
                            <?php if (auth()->user()?->can('tenants.edit')): ?>
                                <button type="button"
                                        class="btn btn-sm btn-outline-info btnTenantUsers"
                                        data-tenant-id="<?= (int) $tenant['id'] ?>"
                                        data-tenant-name="<?= esc($tenant['name'] ?? '') ?>">
                                    <i class="fas fa-users me-1"></i> Users
                                </button>
                                <a href="<?= site_url('settings/tenants/edit/' . (int) $tenant['id']) ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit me-1"></i> Edit
                                </a>
                                <form action="<?= site_url('settings/tenants/toggle/' . (int) $tenant['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">
                                        <?php if ((int) ($tenant['is_active'] ?? 0) === 1): ?>
                                            <i class="fas fa-pause me-1"></i> Disable
                                        <?php else: ?>
                                            <i class="fas fa-play me-1"></i> Enable
                                        <?php endif; ?>
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted small">No actions</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<div class="modal fade" id="tenantUsersModal" tabindex="-1" aria-labelledby="tenantUsersModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-0" id="tenantUsersModalLabel">Tenant Users</h5>
                    <small class="text-muted" id="tenantUsersSubtitle"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 align-items-end mb-3">
                    <div class="col-md-7">
                        <label class="form-label small mb-1" for="tenantUserSelect">Add user</label>
                        <select class="form-select form-select-sm" id="tenantUserSelect">
                            <option value="">Loading users...</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" id="tenantUserOwner">
                            <label class="form-check-label small" for="tenantUserOwner">Owner</label>
                        </div>
                    </div>
                    <div class="col-md-2 text-md-end">
                        <button type="button" class="btn btn-sm btn-primary w-100" id="btnAddTenantUser">
                            <i class="fas fa-plus me-1"></i> Add
                        </button>
                    </div>
                </div>

                <div class="table-responsive border rounded">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>User</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th>Role</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody id="tenantUsersRows">
                            <tr><td colspan="5" class="text-center text-muted py-4">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const baseUrl = '<?= rtrim(site_url(), '/') ?>/';
    const csrfName = '<?= csrf_token() ?>';
    const csrfHash = '<?= csrf_hash() ?>';
    let activeTenantId = null;
    let tenantUsersModal = null;

    function esc(value) {
        return String(value ?? '').replace(/[&<>"']/g, (char) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[char]));
    }

    function postForm(url, data = {}) {
        const formData = new FormData();
        formData.append(csrfName, csrfHash);
        Object.entries(data).forEach(([key, value]) => formData.append(key, value));

        return fetch(url, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(async (response) => {
            const json = await response.json().catch(() => ({ success: false, message: 'Invalid server response.' }));
            if (!response.ok || !json.success) {
                throw new Error(json.message || 'Request failed.');
            }
            return json;
        });
    }

    function renderUsers(users) {
        const rows = document.getElementById('tenantUsersRows');

        if (!users || users.length === 0) {
            rows.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">No users assigned.</td></tr>';
            return;
        }

        rows.innerHTML = users.map((user) => `
            <tr>
                <td class="fw-semibold">${esc(user.username || ('User #' + user.id))}</td>
                <td>${esc(user.email || '-')}</td>
                <td>${Number(user.active) === 1 ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>'}</td>
                <td>${Number(user.is_owner) === 1 ? '<span class="badge bg-primary">Owner</span>' : '<span class="badge bg-light text-dark border">Member</span>'}</td>
                <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger btnRemoveTenantUser" data-user-id="${Number(user.id)}">
                        <i class="fas fa-times me-1"></i> Remove
                    </button>
                </td>
            </tr>
        `).join('');
    }

    function renderAvailableUsers(users) {
        const select = document.getElementById('tenantUserSelect');

        if (!users || users.length === 0) {
            select.innerHTML = '<option value="">No available users</option>';
            return;
        }

        select.innerHTML = '<option value="">Select user</option>' + users.map((user) => {
            const label = `${user.username || ('User #' + user.id)}${user.email ? ' - ' + user.email : ''}`;
            return `<option value="${Number(user.id)}">${esc(label)}</option>`;
        }).join('');
    }

    function updateUsersCount(count) {
        const cell = document.getElementById(`tenantUsersCount${activeTenantId}`);
        if (cell && count !== undefined && count !== null) {
            cell.textContent = String(count);
        }
    }

    async function loadTenantUsers(tenantId) {
        const response = await fetch(`${baseUrl}settings/tenants/${tenantId}/users`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const json = await response.json();
        if (!response.ok || !json.success) {
            throw new Error(json.message || 'Unable to load tenant users.');
        }

        document.getElementById('tenantUsersSubtitle').textContent = json.tenant?.name || '';
        renderUsers(json.users || []);
        renderAvailableUsers(json.available_users || []);
    }

    document.querySelectorAll('.btnTenantUsers').forEach((button) => {
        button.addEventListener('click', async () => {
            activeTenantId = button.dataset.tenantId;
            document.getElementById('tenantUsersModalLabel').textContent = 'Tenant Users';
            document.getElementById('tenantUsersSubtitle').textContent = button.dataset.tenantName || '';
            document.getElementById('tenantUsersRows').innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Loading...</td></tr>';
            document.getElementById('tenantUserSelect').innerHTML = '<option value="">Loading users...</option>';
            tenantUsersModal = tenantUsersModal || new bootstrap.Modal(document.getElementById('tenantUsersModal'));
            tenantUsersModal.show();

            try {
                await loadTenantUsers(activeTenantId);
            } catch (error) {
                document.getElementById('tenantUsersRows').innerHTML = `<tr><td colspan="5" class="text-center text-danger py-4">${esc(error.message)}</td></tr>`;
            }
        });
    });

    document.getElementById('btnAddTenantUser').addEventListener('click', async () => {
        const userId = document.getElementById('tenantUserSelect').value;
        if (!activeTenantId || !userId) return;

        try {
            const json = await postForm(`${baseUrl}settings/tenants/${activeTenantId}/users`, {
                user_id: userId,
                is_owner: document.getElementById('tenantUserOwner').checked ? '1' : '0'
            });
            renderUsers(json.users || []);
            renderAvailableUsers(json.available_users || []);
            updateUsersCount(json.users_count);
            document.getElementById('tenantUserOwner').checked = false;
        } catch (error) {
            alert(error.message);
        }
    });

    document.getElementById('tenantUsersRows').addEventListener('click', async (event) => {
        const button = event.target.closest('.btnRemoveTenantUser');
        if (!button || !activeTenantId) return;
        if (!confirm('Remove this user from the tenant?')) return;

        try {
            const json = await postForm(`${baseUrl}settings/tenants/${activeTenantId}/users/remove/${button.dataset.userId}`);
            renderUsers(json.users || []);
            renderAvailableUsers(json.available_users || []);
            updateUsersCount(json.users_count);
        } catch (error) {
            alert(error.message);
        }
    });
})();
</script>
<?= $this->endSection() ?>
