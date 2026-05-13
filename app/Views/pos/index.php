<?= $this->extend('layouts/main') ?>
<?= $this->section('pageTitle') ?><?= esc($siteName ?? 'Construction POS') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card border-0 shadow-sm pos-workspace">
    <div class="card-body p-3 p-md-4">
        <?php
            $user = auth()->user();
            $can = function(string $perm) use ($user) {
                return $user && $user->can($perm);
            };
        ?>
        <div class="pos-tabs-wrap">
        <ul class="nav nav-pills mb-0 gap-1" id="posTabs" role="tablist" aria-label="POS sections">
            <?php if ($can('pos.dashboard.view')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="navDashboard" type="button" role="tab" aria-controls="posContent" aria-selected="true">
                    <i class="fa fa-tachometer-alt"></i> Dashboard
                </button>
            </li>
            <?php endif; ?>

            <?php if ($can('pos.products.view')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navProducts" type="button" role="tab" aria-controls="posContent" aria-selected="false" tabindex="-1">
                    <i class="fa fa-cubes"></i> Products
                </button>
            </li>
            <?php endif; ?>

            <?php if ($can('pos.suppliers.view')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navCompanies" type="button" role="tab" aria-controls="posContent" aria-selected="false" tabindex="-1">
                    <i class="fa fa-building"></i> Suppliers
                </button>
            </li>
            <?php endif; ?>

            <?php if ($can('pos.customers.view')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navCustomers" type="button" role="tab" aria-controls="posContent" aria-selected="false" tabindex="-1">
                    <i class="fa fa-users"></i> Customers
                </button>
            </li>
            <?php endif; ?>

            <?php if ($can('pos.bank-accounts.view')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navBankAccounts" type="button" role="tab" aria-controls="posContent" aria-selected="false" tabindex="-1">
                    <i class="fa fa-university"></i> Bank Accounts
                </button>
            </li>
            <?php endif; ?>

            <?php if ($can('pos.sale.create')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navSale" type="button" role="tab" aria-controls="posContent" aria-selected="false" tabindex="-1">
                    <i class="fa fa-shopping-cart"></i> Sale
                </button>
            </li>
            <?php endif; ?>

            <?php if ($can('pos.sale.view')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navSalesList" type="button" role="tab" aria-controls="posContent" aria-selected="false" tabindex="-1">
                    <i class="fa fa-list"></i> List Sales
                </button>
            </li>
            <?php endif; ?>

            <?php if ($can('pos.purchase.create')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navPurchase" type="button" role="tab" aria-controls="posContent" aria-selected="false" tabindex="-1">
                    <i class="fa fa-shopping-bag"></i> Purchase
                </button>
            </li>
            <?php endif; ?>

            <?php if ($can('pos.purchase.view')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navPurchasesList" type="button" role="tab" aria-controls="posContent" aria-selected="false" tabindex="-1">
                    <i class="fa fa-list"></i> List Purchases
                </button>
            </li>
            <?php endif; ?>

            <?php if ($can('pos.transactions.view')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navTransactions" type="button" role="tab" aria-controls="posContent" aria-selected="false" tabindex="-1">
                    <i class="fa fa-exchange-alt"></i> Transactions
                </button>
            </li>
            <?php endif; ?>

            <?php if ($can('pos.sale.view')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navPendingPayments" type="button" role="tab" aria-controls="posContent" aria-selected="false" tabindex="-1">
                    <i class="fa fa-clock"></i> Pending Payments
                </button>
            </li>
            <?php endif; ?>

            <?php if ($can('pos.purchase.view')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navPendingPurchases" type="button" role="tab" aria-controls="posContent" aria-selected="false" tabindex="-1">
                    <i class="fa fa-file-invoice-dollar"></i> Pending Purchases
                </button>
            </li>
            <?php endif; ?>

            <?php if ($can('pos.reports.view')): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navReport" type="button" role="tab" aria-controls="posContent" aria-selected="false" tabindex="-1">
                    <i class="fa fa-chart-bar"></i> Reports
                </button>
            </li>
            <?php endif; ?>
        </ul>
        </div>
        <div id="posContent" class="mt-3" role="region" aria-live="polite" aria-busy="false" aria-label="POS panel"></div>

<!-- History Modal -->
<div class="modal fade" id="historyModal" tabindex="-1" aria-labelledby="historyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen-md-down modal-xl modal-dialog-scrollable">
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
