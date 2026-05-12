<?= $this->extend('layouts/main') ?>

<?= $this->section('pageTitle') ?>Add Tenant<?= $this->endSection() ?>
<?= $this->section('pageSubtitle') ?>Create a tenant workspace and optionally attach your account.<?= $this->endSection() ?>
<?= $this->section('pageActions') ?>
    <a href="<?= site_url('settings/tenants') ?>" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Back
    </a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?= $this->include('components/alerts') ?>

<div class="card shadow-sm">
    <div class="card-header d-flex align-items-center">
        <i class="fas fa-building me-2"></i>
        <h5 class="mb-0">Tenant Onboarding</h5>
    </div>
    <div class="card-body">
        <form action="<?= site_url('settings/tenants') ?>" method="post" autocomplete="off">
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Tenant Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="name" value="<?= esc(old('name') ?? '') ?>" required>
                    <div class="form-text">Shown in the navbar switcher and tenant list.</div>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Tenant Slug</label>
                    <input type="text" class="form-control" name="slug" value="<?= esc(old('slug') ?? '') ?>" placeholder="auto-generated">
                    <div class="form-text">Use lowercase letters, numbers, and hyphens.</div>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" name="email" value="<?= esc(old('email') ?? '') ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Contact</label>
                    <input type="text" class="form-control" name="contact" value="<?= esc(old('contact') ?? '') ?>">
                </div>

                <div class="col-12">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" name="description" rows="3"><?= esc(old('description') ?? '') ?></textarea>
                </div>

                <div class="col-md-6">
                    <div class="form-check form-switch mt-md-4">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="tenantActive" <?= old('is_active', '1') === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="tenantActive">Active</label>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-check form-switch mt-md-4">
                        <input class="form-check-input" type="checkbox" name="assign_current_user" value="1" id="assignCurrentUser" <?= old('assign_current_user', '1') === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="assignCurrentUser">Assign me as owner</label>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="<?= site_url('settings/tenants') ?>" class="btn btn-sm btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="fas fa-save me-1"></i> Create Tenant
                </button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>
