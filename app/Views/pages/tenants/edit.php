<?= $this->extend('layouts/main') ?>

<?= $this->section('pageTitle') ?>Edit Tenant<?= $this->endSection() ?>
<?= $this->section('pageSubtitle') ?>Update tenant workspace details and status.<?= $this->endSection() ?>
<?= $this->section('pageActions') ?>
    <a href="<?= site_url('settings/tenants') ?>" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Back
    </a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?= $this->include('components/alerts') ?>

<?php $isDefaultTenant = ($tenant['slug'] ?? '') === 'default'; ?>

<div class="card shadow-sm">
    <div class="card-header d-flex align-items-center">
        <i class="fas fa-building me-2"></i>
        <h5 class="mb-0">Tenant Details</h5>
    </div>
    <div class="card-body">
        <form action="<?= site_url('settings/tenants/update/' . (int) $tenant['id']) ?>" method="post" autocomplete="off">
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Tenant Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="name" value="<?= esc(old('name') ?? $tenant['name'] ?? '') ?>" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Tenant Slug</label>
                    <input type="text" class="form-control" name="slug" value="<?= esc(old('slug') ?? $tenant['slug'] ?? '') ?>" <?= $isDefaultTenant ? 'readonly' : '' ?>>
                    <?php if ($isDefaultTenant): ?>
                        <div class="form-text">The default tenant slug cannot be changed.</div>
                    <?php else: ?>
                        <div class="form-text">Use lowercase letters, numbers, and hyphens.</div>
                    <?php endif; ?>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" name="email" value="<?= esc(old('email') ?? $tenant['email'] ?? '') ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Contact</label>
                    <input type="text" class="form-control" name="contact" value="<?= esc(old('contact') ?? $tenant['contact'] ?? '') ?>">
                </div>

                <div class="col-12">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" name="description" rows="3"><?= esc(old('description') ?? $tenant['description'] ?? '') ?></textarea>
                </div>

                <div class="col-md-6">
                    <div class="form-check form-switch mt-md-4">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="tenantActive" <?= old('is_active', (string) ($tenant['is_active'] ?? '1')) === '1' ? 'checked' : '' ?> <?= $isDefaultTenant ? 'disabled' : '' ?>>
                        <label class="form-check-label" for="tenantActive">Active</label>
                        <?php if ($isDefaultTenant): ?>
                            <input type="hidden" name="is_active" value="1">
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="<?= site_url('settings/tenants') ?>" class="btn btn-sm btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="fas fa-save me-1"></i> Update Tenant
                </button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>
