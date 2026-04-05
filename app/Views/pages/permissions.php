<?= $this->extend('layouts/main') ?>

<?= $this->section('pageTitle') ?>
<i class="fa fa-user-shield me-2"></i> Permissions Manager
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row">
    <div class="col-lg-4 mb-3">
        <div class="card shadow-sm">
            <div class="card-header">
                <h6 class="mb-0">Select User</h6>
            </div>
            <div class="card-body">
                <label for="permUserSelect" class="form-label">User</label>
                <select id="permUserSelect" class="form-select">
                    <option value="">Choose a user</option>
                    <?php foreach (($users ?? []) as $user): ?>
                        <option value="<?= esc($user['id']) ?>"><?= esc($user['username'] ?: ('User #' . $user['id'])) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text mt-2">Pick a user to view and edit direct permissions.</div>
            </div>
        </div>
    </div>

    <div class="col-lg-8 mb-3">
        <div class="card shadow-sm">
            <div class="card-header">
                <h6 class="mb-0">Permissions</h6>
            </div>
            <div class="card-body">
                <div id="permTableWrap" class="small">
                    <div class="alert alert-info text-center mb-0">Select a user to view permissions.</div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function bindPermissionToggles() {
    const container = document.getElementById('permTableWrap');
    if (!container) return;

    container.querySelectorAll('.tglPerm').forEach(cb => {
        cb.addEventListener('change', () => {
            const data = new URLSearchParams({
                user_id: cb.dataset.user,
                module: cb.dataset.module,
                operation: cb.dataset.operation,
                active: cb.checked ? '1' : '0'
            });

            fetch('/auth-permissions/chgPerm', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: data
            })
            .then(response => response.json())
            .then(json => {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: json.success ? 'success' : 'error',
                    title: json.message,
                    showConfirmButton: false,
                    timer: 1500
                });
            })
            .catch(() => Swal.fire('Error', 'Failed to update permission', 'error'));
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const select = document.getElementById('permUserSelect');
    const wrap = document.getElementById('permTableWrap');

    if (!select || !wrap) return;

    select.addEventListener('change', () => {
        const userId = select.value;
        if (!userId) {
            wrap.innerHTML = '<div class="alert alert-info text-center mb-0">Select a user to view permissions.</div>';
            return;
        }

        wrap.innerHTML = '<div class="text-center text-muted p-4">Loading permissions...</div>';

        fetch(`/auth-permissions/table/${userId}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.text())
        .then(html => {
            wrap.innerHTML = html;
            bindPermissionToggles();
        })
        .catch(() => {
            wrap.innerHTML = '<div class="alert alert-danger mb-0">Failed to load permissions.</div>';
        });
    });
});
</script>
<?= $this->endSection() ?>
