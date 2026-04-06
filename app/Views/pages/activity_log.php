<?= $this->extend('layouts/main') ?>

<?= $this->section('pageTitle') ?>
<i class="fas fa-history me-2"></i> Activity Log
<?= $this->endSection() ?>

<?= $this->section('pageSubtitle') ?>
System-wide audit trail of user actions
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card shadow-sm border-0">
    <div class="card-header bg-white d-flex align-items-center justify-content-between">
        <span><i class="fas fa-clipboard-list me-2"></i> Recent Activity</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table id="tblActivityLog" class="table table-hover align-middle mb-0 w-100">
                <thead class="thead-light">
                    <tr>
                        <th>Timestamp</th>
                        <th>Action</th>
                        <th>Description</th>
                        <th>User</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= asset('app/js/pages/activity_log.js') ?>"></script>
<?= $this->endSection() ?>
