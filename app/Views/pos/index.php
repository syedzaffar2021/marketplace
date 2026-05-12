<?= $this->extend('layouts/main') ?>
<?= $this->section('pageTitle') ?><?= esc($siteName ?? 'Construction POS') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-body">
        <style>
            #posTabs { flex-wrap: nowrap; overflow-x: auto; overflow-y: hidden; scrollbar-width: thin; -webkit-overflow-scrolling: touch; }
            #posTabs .nav-item { white-space: nowrap; flex-shrink: 0; }
            #posContent .table { font-size: 0.85rem; }
            #posContent { overflow-x: auto; }
            @media (max-width: 1200px) {
                #posContent .table { font-size: 0.8rem; }
                #posContent .btn-sm { font-size: 0.72rem; padding: 0.2rem 0.35rem; }
            }
            @media (max-width: 768px) {
                #posContent .table { font-size: 0.75rem; }
                #posContent .btn-sm { font-size: 0.68rem; padding: 0.15rem 0.3rem; }
            }
        </style>
        <?php
            $user = auth()->user();
            $can = function(string $perm) use ($user) {
                return $user && $user->can($perm);
            };
        ?>
        <ul class="nav nav-tabs" id="posTabs" role="tablist" style="font-size: 0.9em;">
            <?php if ($can('pos.dashboard.view')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="navDashboard" type="button" role="tab" aria-selected="true">
                    <i class="fa fa-tachometer-alt"></i> Dashboard
                </button>
            </li>
            <?php endif; ?>

            <?php if ($can('pos.products.view')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navProducts" type="button" role="tab" aria-selected="false" tabindex="-1">
                    <i class="fa fa-cubes"></i> Products
                </button>
            </li>
            <?php endif; ?>

            <?php if ($can('pos.suppliers.view')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navCompanies" type="button" role="tab" aria-selected="false" tabindex="-1">
                    <i class="fa fa-building"></i> Suppliers
                </button>
            </li>
            <?php endif; ?>

            <?php if ($can('pos.customers.view')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navCustomers" type="button" role="tab" aria-selected="false" tabindex="-1">
                    <i class="fa fa-users"></i> Customers
                </button>
            </li>
            <?php endif; ?>

            <?php if ($can('pos.bank-accounts.view')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navBankAccounts" type="button" role="tab" aria-selected="false" tabindex="-1">
                    <i class="fa fa-university"></i> Bank Accounts
                </button>
            </li>
            <?php endif; ?>

            <?php if ($can('pos.sale.create')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navSale" type="button" role="tab" aria-selected="false" tabindex="-1">
                    <i class="fa fa-shopping-cart"></i> Sale
                </button>
            </li>
            <?php endif; ?>

            <?php if ($can('pos.sale.view')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navSalesList" type="button" role="tab" aria-selected="false" tabindex="-1">
                    <i class="fa fa-list"></i> List Sales
                </button>
            </li>
            <?php endif; ?>

            <?php if ($can('pos.purchase.create')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navPurchase" type="button" role="tab" aria-selected="false" tabindex="-1">
                    <i class="fa fa-shopping-bag"></i> Purchase
                </button>
            </li>
            <?php endif; ?>

            <?php if ($can('pos.purchase.view')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navPurchasesList" type="button" role="tab" aria-selected="false" tabindex="-1">
                    <i class="fa fa-list"></i> List Purchases
                </button>
            </li>
            <?php endif; ?>

            <?php if ($can('pos.transactions.view')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navTransactions" type="button" role="tab" aria-selected="false" tabindex="-1">
                    <i class="fa fa-exchange-alt"></i> Transactions
                </button>
            </li>
            <?php endif; ?>

            <?php if ($can('pos.sale.view')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navPendingPayments" type="button" role="tab" aria-selected="false" tabindex="-1">
                    <i class="fa fa-clock"></i> Pending Payments
                </button>
            </li>
            <?php endif; ?>

            <?php if ($can('pos.purchase.view')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navPendingPurchases" type="button" role="tab" aria-selected="false" tabindex="-1">
                    <i class="fa fa-file-invoice-dollar"></i> Pending Purchases
                </button>
            </li>
            <?php endif; ?>

            <?php if ($can('pos.reports.view')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navReport" type="button" role="tab" aria-selected="false" tabindex="-1">
                    <i class="fa fa-chart-bar"></i> Reports
                </button>
            </li>
            <?php endif; ?>
        </ul>
        <div id="posContent" class="mt-3"></div>

<!-- History Modal -->
<div class="modal fade" id="historyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title text-white" id="historyModalLabel">Transaction History</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="historyTableArea"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="printHistoryBtn"><i class="fa fa-print"></i> Print</button>
                <button type="button" class="btn btn-success" id="whatsappHistoryModalBtn"><i class="fa-brands fa-whatsapp"></i> WhatsApp</button>
            </div>
        </div>
    </div>
</div>
</div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
<?= $this->include('pos/scripts/shared') ?>
<?= $this->include('pos/scripts/catalog') ?>
<?= $this->include('pos/scripts/sales') ?>
<?= $this->include('pos/scripts/transactions') ?>
<?= $this->include('pos/scripts/reports') ?>
<?= $this->include('pos/scripts/boot') ?>
</script>
<?= $this->endSection() ?>
