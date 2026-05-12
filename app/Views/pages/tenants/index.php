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
                        <td><?= esc((string) ($tenant['users_count'] ?? 0)) ?></td>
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
