<!-- app/Views/layouts/main.php -->
 <!-- MAIN LAYOUT MARKER: 2025-12-22 A -->
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title><?= esc($title ?? 'Dashboard') ?> | <?= esc(setting('App.appName') ?? 'CI4 Starter') ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF for JS -->
    <meta name="csrf-token-name" content="<?= esc(csrf_token()) ?>">
    <meta name="csrf-token-value" content="<?= esc(csrf_hash()) ?>">

    <!-- Volt Lite CSS (served from ROOT/assets/admin/...)  time stamp:2025-12-22 10:53:22 CST -->
    <link rel="stylesheet" href="<?= asset('admin/volt/css/volt.css') ?>">

    <!-- FontAwesome  time stamp:2025-12-22 10:53:22 CST -->
    <link rel="stylesheet" href="<?= asset('app/vendor/fontawesome/css/all.min.css') ?>">

    <!-- Your custom overrides (served from ROOT/assets/app/...) time stamp:2025-12-22 10:53:22 CST -->
    <link rel="stylesheet" href="<?= asset('app/css/app.css') ?>">

    <?= $this->renderSection('styles') ?>
</head>

<body class="bg-soft ux-app-shell">

    <a class="visually-hidden-focusable btn btn-sm btn-primary position-fixed top-0 start-0 m-2 z-3 shadow" href="#mainContent" style="z-index: 1080;">Skip to main content</a>

    <!-- Top Navbar -->
    <?= $this->include('partials/navbar') ?>

    <div class="d-flex">

        <!-- Sidebar -->
        <?= $this->include('partials/sidebar') ?>

        <!-- Main Content Area -->
        <main id="mainContent" class="content flex-grow-1 p-3 ps-md-8 p-md-3 ux-main" tabindex="-1" style="min-height: 100vh; overflow-x: hidden;" role="main" aria-label="Main content">

            <!-- Page Header: Title + Subtitle + Actions -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-2 mb-3">
                <!--div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <span class="fas fa-bullhorn me-1"></span>
                    <strong>Holy guacamole!</strong> This system will automatically reset every 3 hours.
                    <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Close"></button>
                </div-->
                <div class="flex-grow-1 min-w-0">
                    <?php if ($this->renderSection('pageTitle')): ?>
                    <h1 class="h3 mb-1 text-break"><?= $this->renderSection('pageTitle') ?></h1>
                    <?php elseif (! empty($pageTitle ?? '')): ?>
                    <h1 class="h3 mb-1 text-break"><?= esc($pageTitle) ?></h1>
                    <?php endif; ?>

                    <?php if ($this->renderSection('pageSubtitle')): ?>
                    <p class="text-muted small mb-0">
                        <?= $this->renderSection('pageSubtitle') ?>
                    </p>
                    <?php endif; ?>
                </div>

                <!-- Right-side header actions (buttons, filters, etc.) -->
                <div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1 flex-md-grow-0 justify-content-start justify-content-md-end">
                    <?= $this->renderSection('pageActions') ?>
                </div>

            </div>

            <!-- Main View Content -->
            <?= $this->renderSection('content') ?>

            <!-- Footer -->
            <footer class="bg-white rounded border-1 shadow p-4 mb-2 mt-2">
                <div class="row">
                    <div class="col-12 col-md-4 col-xl-6 mb-2 mb-md-0">
                        <p class="mb-0 text-center text-lg-start"><span>&copy; <?= date('Y') ?> <?= esc(setting('Site.siteName') ?? 'CI4 Admin Starter') ?></span></p>
                    </div>
                    <div class="col-12 col-md-8 col-xl-6 text-center text-lg-start">
                        <ul class="list-inline list-group-flush list-group-borderless text-md-end mb-0">
                            <li class="list-inline-item px-0 px-sm-2">Powered by Swat Labs</li>
                        </ul>
                    </div>
                </div>
            </footer>

        </main>
    </div>

    <!-- Global JS Object -->
    <script>
    window.site = window.site || {};
    site.base_url = '<?= rtrim(site_url(), '/') ?>/';
    site.csrfName = '<?= esc(csrf_token()) ?>';
    site.csrfHash = '<?= esc(csrf_hash()) ?>';
    site.userId = '<?= esc(auth()->user()->id ?? '') ?>';
    // Date format from Settings (PHP-style format string)
    site.dateFormat = '<?= esc(setting('App.dateFormat') ?? 'Y-m-d') ?>';
    window.appIdleConfig = {
        timeoutMinutes: <?= esc(setting('Site.idleTimeoutMinutes') ?? 3) ?>,
        pingUrl: "<?= site_url('auth/ping') ?>",
        logoutUrl: "<?= site_url('auth/force-logout') ?>",
    };
    </script>

    <!-- JS Dependencies -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

    <!-- Your app JS (served from ROOT/assets/app/...)  time stamp:2025-12-22 10:53:22 CST -->
    <script src="<?= asset('app/js/app.js') ?>"></script>
    <script src="<?= asset('app/js/idle-timeout.js') ?>"></script>

    <?php if (session()->getFlashdata('accessDenied')): ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
            icon: 'error',
            title: 'Access Denied',
            text: '<?= esc(session('accessDenied')) ?>',
            confirmButtonText: 'OK'
        });
    });
    </script>
    <?php endif; ?>

    <?= $this->renderSection('scripts') ?>
</body>
</html>
