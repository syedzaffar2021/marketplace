<?php $user = auth()->user(); ?>
<?php $siteLogo = trim((string) (setting('Site.siteLogo') ?? '')); ?>
<?php
$tenantContext = service('tenantContext');
$currentTenant = $tenantContext->tenant();
$availableTenants = $tenantContext->availableTenants();
$canSwitchTenants = $tenantContext->canSwitchTenants();
echo '<!-- Tenant: ' . $currentTenant['id'] . ' -->';
echo '<!-- Available Tenants: ' . implode(', ', array_map(fn($t) => $t['id'], $availableTenants)) . ' -->';
echo '<!-- Can Switch Tenants: ' . ($canSwitchTenants ? 'Yes' : 'No') . ' -->';
?>

<nav class="navbar navbar-top navbar-expand navbar-dark bg-primary border-bottom shadow-sm">
    <div class="container-fluid px-3 px-md-4">

        <!-- Sidebar toggle -->
        <button class="btn btn-outline-light btn-sm ux-icon-btn d-inline-flex align-items-center justify-content-center me-2" id="sidebarToggleBtn" type="button" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Open or close menu">
            <i class="fas fa-bars" aria-hidden="true"></i>
        </button>

        <!-- Brand -->
        <a class="navbar-brand fw-semibold d-flex align-items-center gap-2 min-w-0" href="<?= site_url('/') ?>" title="Home">
            <?php if ($siteLogo !== ''): ?>
                <span class="d-inline-flex d-md-none align-items-center flex-shrink-0">
                    <img src="<?= esc(site_url('site/logo/' . rawurlencode($siteLogo))) ?>" alt="" class="rounded bg-white p-1" style="height: 32px; width: auto; max-width: 96px; object-fit: contain; display: block;">
                </span>
            <?php endif; ?>
            <span class="text-truncate"><?= esc(setting('Site.siteName') ?? 'CI4 Starter') ?></span>
        </a>

        <!-- Right side actions -->
        <div class="d-flex align-items-center ms-auto">

            <!-- Page-level actions -->
            <div class="d-none d-md-flex align-items-center me-3">
                <?= $this->renderSection('navbarActions') ?>
            </div>

            <?php if ($currentTenant && $canSwitchTenants): ?>
                <div class="dropdown me-3">
                    <button class="btn btn-outline-light btn-sm ux-navbar-tenant d-flex align-items-center text-white text-opacity-90"
                            id="navbarTenantDropdown"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            aria-haspopup="true"
                            title="Switch organization">
                        <i class="fas fa-building me-2" aria-hidden="true"></i>
                        <span class="d-none d-lg-inline text-truncate" style="max-width: 12rem;"><?= esc($currentTenant['name']) ?></span>
                        <i class="fas fa-chevron-down ms-1 small d-none d-lg-inline opacity-75" aria-hidden="true"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end mt-2 shadow-sm" aria-labelledby="navbarTenantDropdown">
                        <?php foreach ($availableTenants as $tenant): ?>
                            <form action="<?= site_url('tenants/switch') ?>" method="post" class="m-0">
                                <?= csrf_field() ?>
                                <input type="hidden" name="tenant_id" value="<?= esc($tenant['id']) ?>">
                                <input type="hidden" name="return_url" value="<?= esc(current_url()) ?>">
                                <button type="submit" class="dropdown-item<?= (int) $tenant['id'] === (int) $currentTenant['id'] ? ' active' : '' ?>">
                                    <?= esc($tenant['name']) ?>
                                </button>
                            </form>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php elseif ($currentTenant): ?>
                <span class="badge bg-white text-primary me-3 d-none d-lg-inline-flex align-items-center">
                    <i class="fas fa-building me-2"></i><?= esc($currentTenant['name']) ?>
                </span>
            <?php endif; ?>

            <!-- Messages Dropdown -->
            <div class="dropdown me-3">
                <button class="btn btn-outline-light btn-sm ux-icon-btn position-relative text-white"
                        type="button"
                        id="navbarMessagesDropdown"
                        data-bs-toggle="dropdown"
                        aria-expanded="false"
                        aria-haspopup="true"
                        title="Messages">

                    <i class="fas fa-inbox" aria-hidden="true"></i>

                    <!-- Unread badge -->
                    <span id="navbarMsgBadge"
                        class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                        style="display:none; font-size: 0.65rem;">
                    </span>
                </button>

                <div class="dropdown-menu dropdown-menu-end dropdown-menu-messages shadow-sm"
                    style="min-width: 320px; max-height: 420px; overflow-y: auto;">

                    <div id="navbarMsgContainer" class="list-group list-group-flush small">
                        <div class="text-center text-muted py-3">Loading…</div>
                    </div>

                    <div class="dropdown-divider"></div>

                    <a href="<?= site_url('messages') ?>"
                    class="dropdown-item text-center small text-primary fw-semibold">
                        View All Messages
                    </a>
                </div>
            </div>

            <!-- User Dropdown -->
            <div class="dropdown">
                <button class="btn btn-outline-light btn-sm ux-navbar-user d-flex align-items-center text-white text-opacity-90" type="button" id="navbarUserDropdown" data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="true" title="Account menu">

                    <!-- User Icon -->
                    <span class="avatar-sm rounded-circle bg-white text-primary d-flex align-items-center justify-content-center me-2">
                        <i class="fas fa-user" aria-hidden="true"></i>
                    </span>

                    <span class="d-none d-sm-inline text-truncate" style="max-width: 8rem;"><?= esc($user?->username ?? 'Guest') ?></span>
                    <i class="fas fa-chevron-down ms-1 small d-none d-sm-inline opacity-75" aria-hidden="true"></i>
                </button>

                <ul class="dropdown-menu dropdown-menu-end mt-2 shadow-sm" aria-labelledby="navbarUserDropdown">
                    <li><a class="dropdown-item" href="<?= site_url('profile') ?>"><i class="fas fa-user me-2"></i> Profile</a></li>
                    <li>
                        <hr class="dropdown-divider">
                    </li>
                    <li><a class="dropdown-item text-danger" href="<?= site_url('logout') ?>"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                </ul>
            </div>

        </div>

    </div>
</nav>

<style>
@media (min-width: 768px) {
    .navbar-top {
        margin-left: 260px;
        width: calc(100% - 260px);
    }

    body.desktop-sidebar-collapsed .navbar-top {
        margin-left: 0;
        width: 100%;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const sidebar = document.getElementById('sidebarMenu');
    if (!toggleBtn) return;

    toggleBtn.addEventListener('click', function(event) {
        if (!sidebar) return;

        const isDesktop = window.innerWidth >= 768;

        if (isDesktop) {
            document.body.classList.toggle('desktop-sidebar-collapsed');
            document.body.classList.remove('mobile-sidebar-open');
            toggleBtn.setAttribute('aria-expanded', document.body.classList.contains('desktop-sidebar-collapsed') ? 'false' : 'true');
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        document.body.classList.toggle('mobile-sidebar-open');
        toggleBtn.setAttribute('aria-expanded', document.body.classList.contains('mobile-sidebar-open') ? 'true' : 'false');
    });

    document.addEventListener('click', function(event) {
        if (window.innerWidth >= 768) return;
        if (!document.body.classList.contains('mobile-sidebar-open')) return;
        if (sidebar.contains(event.target) || toggleBtn.contains(event.target)) return;

        document.body.classList.remove('mobile-sidebar-open');
        toggleBtn.setAttribute('aria-expanded', 'false');
    });

    window.addEventListener('resize', function() {
        if (window.innerWidth >= 768) {
            document.body.classList.remove('mobile-sidebar-open');
            toggleBtn.setAttribute('aria-expanded', document.body.classList.contains('desktop-sidebar-collapsed') ? 'false' : 'true');
            return;
        }

        document.body.classList.remove('desktop-sidebar-collapsed');
        toggleBtn.setAttribute('aria-expanded', document.body.classList.contains('mobile-sidebar-open') ? 'true' : 'false');
    });


    // Handle tenant switching from dropdown
    // Fix: Prevent Bootstrap dropdown from interfering with form submission
    const tenantDropdownMenu = document.querySelector('[aria-labelledby="navbarTenantDropdown"]');
    if (tenantDropdownMenu) {
        const tenantSwitchButtons = tenantDropdownMenu.querySelectorAll('form button[type="submit"]');
        tenantSwitchButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const form = this.closest('form');
                if (form) {
                    form.submit();
                }
            });
        });
    }
});
</script>
