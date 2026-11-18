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
            
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navPettyCash" type="button" role="tab" aria-controls="posContent" aria-selected="false" tabindex="-1">
                    <i class="fa fa-chart-bar"></i> Petty Cash
                </button>
            </li>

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

<!-- Receive customer payment -->
<div class="modal fade" id="receivePaymentModal" tabindex="-1" aria-labelledby="receivePaymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="receivePaymentModalLabel">Receive payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="rpTxId">
                <input type="hidden" id="rpCustomerId">
                <div class="mb-3">
                    <label class="form-label">Customer</label>
                    <input type="text" class="form-control" id="rpCustomer" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label">Remaining balance</label>
                    <input type="number" class="form-control" id="rpRemaining" readonly step="0.01">
                </div>
                <div class="mb-3">
                    <label class="form-label">Amount to receive</label>
                    <div class="input-group">
                        <input type="number" class="form-control" id="rpAmount" placeholder="0.00" step="0.01" min="0">
                        <button type="button" class="btn btn-outline-primary" onclick="setReceivePaymentFull()">Full balance</button>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Payment method</label>
                    <select class="form-control" id="rpPaymentMethod" onchange="toggleRpBankAccount()">
                        <option value="cash">Cash</option>
                        <option value="bank">Bank</option>
                        <option value="easypaisa">Easypaisa</option>
                        <option value="jazzcash">JazzCash</option>
                    </select>
                </div>
                <div class="mb-0" id="rpBankAccountArea" style="display:none;">
                    <label class="form-label">Account</label>
                    <select class="form-control" id="rpBankAccount"><option value="">Select account</option></select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="btnSavePaymentReceipt" onclick="handleReceivePaymentSave()"><i class="fa-solid fa-floppy-disk me-1"></i>Save</button>
            </div>
        </div>
    </div>
</div>

<!-- Pay supplier -->
<div class="modal fade" id="receivePurchaseModal" tabindex="-1" aria-labelledby="receivePurchaseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="receivePurchaseModalLabel">Pay supplier</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="ppTxId">
                <div class="mb-3">
                    <label class="form-label">Supplier</label>
                    <input type="text" class="form-control" id="ppCompany" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label">Remaining balance</label>
                    <input type="number" class="form-control" id="ppRemaining" readonly step="0.01">
                </div>
                <div class="mb-3">
                    <label class="form-label">Amount to pay</label>
                    <div class="input-group">
                        <input type="number" class="form-control" id="ppAmount" placeholder="0.00" step="0.01" min="0">
                        <button type="button" class="btn btn-outline-primary" onclick="setPurchasePaymentFull()">Full balance</button>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Payment method</label>
                    <select class="form-control" id="ppPaymentMethod" onchange="togglePpBankAccount()">
                        <option value="cash">Cash</option>
                        <option value="bank">Bank</option>
                        <option value="easypaisa">Easypaisa</option>
                        <option value="jazzcash">JazzCash</option>
                    </select>
                </div>
                <div class="mb-0" id="ppBankAccountArea" style="display:none;">
                    <label class="form-label">Account</label>
                    <select class="form-control" id="ppBankAccount"><option value="">Select account</option></select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="btnSavePurchasePaymentReceipt" onclick="savePurchasePaymentReceipt()"><i class="fa-solid fa-floppy-disk me-1"></i>Save &amp; print</button>
            </div>
        </div>
    </div>
</div>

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
