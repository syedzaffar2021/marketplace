<?= $this->extend('layouts/main') ?>

<?= $this->section('pageTitle') ?>Petty Cash<?= $this->endSection() ?>
<?= $this->section('pageSubtitle') ?>Track petty cash entries and print vouchers from the same workspace layout as the rest of the POS module.<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row mb-4">
    <div class="col-12 col-xl-7">
        <div class="alert alert-info mb-0" role="alert">
            This is a simple petty cash tracker to log cash in and cash out transactions. You can use it to keep track of small expenses and reimbursements without needing a full accounting system.
        </div>
    </div>
</div>
<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h2 class="h5 mb-1">Balance Summary</h2>
                        <p class="text-muted small mb-0">Snapshot for <?= esc($summary['today'] ?? date('Y-m-d')) ?></p>
                    </div>
                    <span class="badge bg-primary-subtle text-primary">Live</span>
                </div>

                <div class="row g-3">
                    <div class="col-12">
                        <div class="rounded-3 bg-primary-subtle p-3">
                            <div class="text-muted small mb-1">Current Balance</div>
                            <div id="pettyCashBalance" class="fs-4 fw-bold text-primary"><?= esc(number_format((float) ($summary['balance'] ?? 0), 2)) ?></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="rounded-3 border border-success-subtle bg-success-subtle p-3 h-100">
                            <div class="text-muted small mb-1">Cash In Today</div>
                            <div id="pettyCashInToday" class="fw-semibold text-success"><?= esc(number_format((float) ($summary['cashInToday'] ?? 0), 2)) ?></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="rounded-3 border border-danger-subtle bg-danger-subtle p-3 h-100">
                            <div class="text-muted small mb-1">Cash Out Today</div>
                            <div id="pettyCashOutToday" class="fw-semibold text-danger"><?= esc(number_format((float) ($summary['cashOutToday'] ?? 0), 2)) ?></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="rounded-3 border border-success-subtle bg-success-subtle p-3 h-100">
                            <div class="text-muted small mb-1">Cash In This Week</div>
                            <div id="pettyCashInThisWeek" class="fw-semibold text-success"><?= esc(number_format((float) ($summary['cashInThisWeek'] ?? 0), 2)) ?></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="rounded-3 border border-danger-subtle bg-danger-subtle p-3 h-100">
                            <div class="text-muted small mb-1">Cash Out This Week</div>
                            <div id="pettyCashOutThisWeek" class="fw-semibold text-danger"><?= esc(number_format((float) ($summary['cashOutThisWeek'] ?? 0), 2)) ?></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="rounded-3 border border-success-subtle bg-success-subtle p-3 h-100">
                            <div class="text-muted small mb-1">Cash In This Month</div>
                            <div id="pettyCashInThisMonth" class="fw-semibold text-success"><?= esc(number_format((float) ($summary['cashInThisMonth'] ?? 0), 2)) ?></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="rounded-3 border border-danger-subtle bg-danger-subtle p-3 h-100">
                            <div class="text-muted small mb-1">Cash Out This Month</div>
                            <div id="pettyCashOutThisMonth" class="fw-semibold text-danger"><?= esc(number_format((float) ($summary['cashOutThisMonth'] ?? 0), 2)) ?></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="rounded-3 border border-success-subtle bg-success-subtle p-3 h-100">
                            <div class="text-muted small mb-1">Cash In This Year</div>
                            <div id="pettyCashInThisYear" class="fw-semibold text-success"><?= esc(number_format((float) ($summary['cashInThisYear'] ?? 0), 2)) ?></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="rounded-3 border border-danger-subtle bg-danger-subtle p-3 h-100">
                            <div class="text-muted small mb-1">Cash Out This Year</div>
                            <div id="pettyCashOutThisYear" class="fw-semibold text-danger"><?= esc(number_format((float) ($summary['cashOutThisYear'] ?? 0), 2)) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row g-4">
    <div class="col-12 col-xl-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-0 pb-0">
                <h2 class="h5 mb-1">New Entry</h2>
                <p class="text-muted small mb-0">Add a cash in or cash out transaction.</p>
            </div>
            <div class="card-body">
                <div id="pettyCashAlert" class="alert d-none" role="alert"></div>

                <form id="pettyCashForm" action="<?= site_url('petty-cash/store') ?>" method="post" class="row g-3">
                    <?= csrf_field() ?>

                    <div class="col-12">
                        <label for="pettyCashDate" class="form-label">Date</label>
                        <input
                            type="date"
                            class="form-control"
                            id="pettyCashDate"
                            name="date"
                            value="<?= esc(date('Y-m-d')) ?>"
                            required
                        >
                    </div>

                    <div class="col-12">
                        <label for="pettyCashType" class="form-label">Type</label>
                        <select class="form-select" id="pettyCashType" name="type" required>
                            <option value="credit">Cash In (Credit)</option>
                            <option value="debit">Cash Out (Debit)</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label for="pettyCashAmount" class="form-label">Amount</label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            class="form-control"
                            id="pettyCashAmount"
                            name="amount"
                            placeholder="Enter amount"
                            required
                        >
                    </div>

                    <div class="col-12">
                        <label for="pettyCashCategory" class="form-label">Category</label>
                        <input
                            type="text"
                            class="form-control"
                            id="pettyCashCategory"
                            name="category"
                            placeholder="Office, transport, supplies..."
                        >
                    </div>

                    <div class="col-12">
                        <label for="pettyCashDescription" class="form-label">Description</label>
                        <textarea
                            class="form-control"
                            id="pettyCashDescription"
                            name="description"
                            rows="3"
                            placeholder="Short reason for this transaction"
                            required
                        ></textarea>
                    </div>

                    <div class="col-12">
                        <button type="submit" id="pettyCashSubmitBtn" class="btn btn-primary w-100">
                            <i class="fas fa-save me-2"></i>Save Voucher
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-0 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                <div>
                    <h2 class="h5 mb-1">Recent Transactions</h2>
                    <p class="text-muted small mb-0">Latest petty cash vouchers recorded in the system.</p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: 250px;">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                        <input type="text" id="pettyCashSearch" class="form-control" placeholder="Search vouchers..." autocomplete="off">
                    </div>
                    <span id="pettyCashCount" class="badge bg-primary-subtle text-primary px-3 py-2">
                        Loading...
                    </span>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light" id="pettyCashThead">
                            <tr>
                                <th>Voucher</th>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Category</th>
                                <th class="text-end">Amount</th>
                                <th>Description</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody id="pettyCashTableBody">
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">Loading...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div id="pettyCashPagination" class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 px-2 py-3 border-top"></div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('pettyCashForm');
    const submitBtn = document.getElementById('pettyCashSubmitBtn');
    const tableBody = document.getElementById('pettyCashTableBody');
    const countBadge = document.getElementById('pettyCashCount');
    const alertBox = document.getElementById('pettyCashAlert');
    const balanceEl = document.getElementById('pettyCashBalance');
    const cashInTodayEl = document.getElementById('pettyCashInToday');
    const cashOutTodayEl = document.getElementById('pettyCashOutToday');
    const cashInThisWeekEl = document.getElementById('pettyCashInThisWeek');
    const cashOutThisWeekEl = document.getElementById('pettyCashOutThisWeek');
    const cashInThisMonthEl = document.getElementById('pettyCashInThisMonth');
    const cashOutThisMonthEl = document.getElementById('pettyCashOutThisMonth');
    const cashInThisYearEl = document.getElementById('pettyCashInThisYear');
    const cashOutThisYearEl = document.getElementById('pettyCashOutThisYear');

    if (!form || !submitBtn || !tableBody || !countBadge || !alertBox || !balanceEl || !cashInTodayEl || !cashOutTodayEl || !cashInThisWeekEl || !cashOutThisWeekEl || !cashInThisMonthEl || !cashOutThisMonthEl || !cashInThisYearEl || !cashOutThisYearEl) {
        return;
    }

    const listUrl = '<?= site_url('petty-cash/list') ?>';
    let currentPage = 1;
    let currentSearch = '';
    const perPage = 10;
    
    let currentSortCol = 'id';
    let currentSortDir = 'DESC';

    window.handlePettyCashSort = function(column) {
        if (currentSortCol === column) {
            currentSortDir = currentSortDir === 'ASC' ? 'DESC' : 'ASC';
        } else {
            currentSortCol = column;
            currentSortDir = 'ASC';
        }
        currentPage = 1;
        reloadTable();
    };

    window.getPettyCashSortIcon = function(column) {
        if (currentSortCol !== column) {
            return '<i class="fa fa-sort text-muted ms-1" style="font-size:0.8em"></i>';
        }
        return currentSortDir === 'ASC' 
            ? '<i class="fa fa-sort-up ms-1"></i>' 
            : '<i class="fa fa-sort-down ms-1"></i>';
    };

    function renderTableHeader() {
        const thead = document.getElementById('pettyCashThead');
        if (!thead) return;
        thead.innerHTML = `
            <tr>
                <th style="cursor:pointer" onclick="handlePettyCashSort('voucher_no')">Voucher ${getPettyCashSortIcon('voucher_no')}</th>
                <th style="cursor:pointer" onclick="handlePettyCashSort('transaction_date')">Date ${getPettyCashSortIcon('transaction_date')}</th>
                <th style="cursor:pointer" onclick="handlePettyCashSort('type')">Type ${getPettyCashSortIcon('type')}</th>
                <th style="cursor:pointer" onclick="handlePettyCashSort('category')">Category ${getPettyCashSortIcon('category')}</th>
                <th class="text-end" style="cursor:pointer" onclick="handlePettyCashSort('amount')">Amount ${getPettyCashSortIcon('amount')}</th>
                <th style="cursor:pointer" onclick="handlePettyCashSort('description')">Description ${getPettyCashSortIcon('description')}</th>
                <th class="text-end">Action</th>
            </tr>
        `;
    }

    const searchInput = document.getElementById('pettyCashSearch');
    if (searchInput) {
        let pettyCashSearchTimeout = null;
        searchInput.addEventListener('input', function (e) {
            currentSearch = e.target.value;
            currentPage = 1;
            if (pettyCashSearchTimeout) clearTimeout(pettyCashSearchTimeout);
            pettyCashSearchTimeout = setTimeout(() => {
                reloadTable();
            }, 400);
        });
    }

    const paginationContainer = document.getElementById('pettyCashPagination');

    window.setPettyCashPage = function(page) {
        currentPage = page;
        reloadTable();
    };

    function renderPagination(pagination) {
        if (!paginationContainer) return;
        if (!pagination || pagination.total <= pagination.perPage) {
            paginationContainer.innerHTML = '';
            return;
        }

        const startItem = pagination.total === 0 ? 0 : ((pagination.page - 1) * pagination.perPage) + 1;
        const endItem = Math.min(startItem + pagination.perPage - 1, pagination.total);

        paginationContainer.innerHTML = `
            <div class="small text-muted">Showing ${startItem}-${endItem} of ${pagination.total} entries</div>
            <div class="btn-group btn-group-sm" role="group" aria-label="Pagination">
                <button type="button" class="btn btn-outline-primary" onclick="setPettyCashPage(${pagination.page - 1})" ${pagination.page <= 1 ? 'disabled' : ''}>Prev</button>
                <button type="button" class="btn btn-outline-primary disabled">Page ${pagination.page} / ${pagination.totalPages}</button>
                <button type="button" class="btn btn-outline-primary" onclick="setPettyCashPage(${pagination.page + 1})" ${pagination.page >= pagination.totalPages ? 'disabled' : ''}>Next</button>
            </div>
        `;
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            })[char];
        });
    }

    function renderRows(transactions) {
        if (!Array.isArray(transactions) || transactions.length === 0) {
            tableBody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">No petty cash transactions found yet.</td></tr>';
            countBadge.textContent = '0 entries';
            return;
        }

        tableBody.innerHTML = transactions.map(function (row) {
            const isCredit = String(row.type || '') === 'credit';
            const badgeClass = isCredit ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger';
            const amount = Number.parseFloat(row.amount || 0);
            const safeAmount = Number.isFinite(amount) ? amount.toFixed(2) : '0.00';

            return `
                <tr>
                    <td class="fw-semibold">${escapeHtml(row.voucher_no || '-')}</td>
                    <td>${escapeHtml(row.transaction_date || '-')}</td>
                    <td><span class="badge ${badgeClass}">${escapeHtml((row.type || '').charAt(0).toUpperCase() + (row.type || '').slice(1))}</span></td>
                    <td>${escapeHtml(row.category || '-')}</td>
                    <td class="text-end fw-semibold">${escapeHtml(safeAmount)}</td>
                    <td>${escapeHtml(row.description || '-')}</td>
                    <td class="text-end">
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick='printPettyCashVoucher(${JSON.stringify(row).replace(/'/g, '&#039;')})'>
                            <i class="fas fa-print me-1"></i>Print
                        </button>
                    </td>
                </tr>
            `;
        }).join('');

        // Count badge now updated via total from server pagination below.
    }

    function formatAmount(value) {
        const amount = Number.parseFloat(value || 0);
        return Number.isFinite(amount) ? amount.toFixed(2) : '0.00';
    }

    function renderSummary(summary) {
        balanceEl.textContent = formatAmount(summary.balance);
        cashInTodayEl.textContent = formatAmount(summary.cashInToday);
        cashOutTodayEl.textContent = formatAmount(summary.cashOutToday);
        cashInThisWeekEl.textContent = formatAmount(summary.cashInThisWeek);
        cashOutThisWeekEl.textContent = formatAmount(summary.cashOutThisWeek);
        cashInThisMonthEl.textContent = formatAmount(summary.cashInThisMonth);
        cashOutThisMonthEl.textContent = formatAmount(summary.cashOutThisMonth);
        cashInThisYearEl.textContent = formatAmount(summary.cashInThisYear);
        cashOutThisYearEl.textContent = formatAmount(summary.cashOutThisYear);
    }

    function printHtml(html) {
        const printWindow = window.open('', '_blank');
        if (!printWindow) {
            throw new Error('Unable to open print window.');
        }

        printWindow.document.write(html);
        printWindow.document.close();
        printWindow.print();
    }

    window.printPettyCashVoucher = function (row) {
        const voucher = row || {};
        const voucherType = String(voucher.type || '').toUpperCase() || 'N/A';
        const printedAt = new Date().toLocaleString();
        const html = `
            <html>
            <head>
                <title>Petty Cash Voucher ${escapeHtml(voucher.voucher_no || '')}</title>
                <style>
                    body { font-family: Arial, sans-serif; margin: 20px; font-size: 12px; color: #111; }
                    h2, p { margin: 0 0 10px; }
                    .voucher-box { border: 2px solid #000; padding: 20px; max-width: 700px; margin: 0 auto; }
                    .center { text-align: center; }
                    .summary { margin: 18px 0; }
                    .summary-row { display: flex; justify-content: space-between; border-bottom: 1px solid #ddd; padding: 7px 0; gap: 16px; }
                    .summary-row strong { min-width: 140px; }
                    .signature-space { margin-top: 48px; display: flex; justify-content: space-between; gap: 24px; }
                    .signature-box { width: 45%; text-align: center; }
                    .signature-line { border-top: 1px solid #000; padding-top: 8px; }
                    @media print {
                        body { margin: 0; }
                        .voucher-box { border-width: 1px; }
                    }
                </style>
            </head>
            <body>
                <div class="voucher-box">
                    <div class="center">
                        <h2><?= esc(setting('Site.siteName') ?? 'Construction POS') ?></h2>
                        <p><strong>PETTY CASH VOUCHER</strong></p>
                        <p>Printed: ${escapeHtml(printedAt)}</p>
                    </div>
                    <div class="summary">
                        <div class="summary-row"><strong>Voucher No</strong><span>${escapeHtml(voucher.voucher_no || '-')}</span></div>
                        <div class="summary-row"><strong>Date</strong><span>${escapeHtml(voucher.transaction_date || '-')}</span></div>
                        <div class="summary-row"><strong>Type</strong><span>${escapeHtml(voucherType)}</span></div>
                        <div class="summary-row"><strong>Category</strong><span>${escapeHtml(voucher.category || '-')}</span></div>
                        <div class="summary-row"><strong>Amount</strong><span>Rs ${escapeHtml(formatAmount(voucher.amount))}</span></div>
                        <div class="summary-row"><strong>Description</strong><span>${escapeHtml(voucher.description || '-')}</span></div>
                    </div>
                    <div class="signature-space">
                        <div class="signature-box">
                            <div class="signature-line">Prepared By</div>
                        </div>
                        <div class="signature-box">
                            <div class="signature-line">Approved By</div>
                        </div>
                    </div>
                </div>
            </body>
            </html>
        `;

        printHtml(html);
    };

    async function reloadTable() {
        renderTableHeader();
        const url = new URL(listUrl, window.location.origin);
        url.searchParams.append('paginate', '1');
        url.searchParams.append('page', currentPage);
        url.searchParams.append('perPage', perPage);
        url.searchParams.append('sortBy', currentSortCol);
        url.searchParams.append('sortDir', currentSortDir);
        if (currentSearch) {
            url.searchParams.append('search', currentSearch);
        }

        const response = await fetch(url.toString(), {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        if (!response.ok) {
            throw new Error('Unable to refresh transactions.');
        }

        const result = await response.json();
        renderRows(result.transactions || []);
        renderSummary(result.summary || {});
        renderPagination(result.pagination || null);
        
        if (result.pagination) {
            countBadge.textContent = `${result.pagination.total} entries`;
        } else {
            countBadge.textContent = `${(result.transactions || []).length} entries`;
        }
    }

    function showAlert(message, type) {
        alertBox.className = `alert alert-${type}`;
        alertBox.textContent = message;
    }

    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving...';
        alertBox.className = 'alert d-none';
        alertBox.textContent = '';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Unable to save petty cash voucher.');
            }

            await reloadTable();
            form.reset();
            document.getElementById('pettyCashDate').value = '<?= esc(date('Y-m-d')) ?>';
            showAlert(result.message || 'Voucher saved successfully.', 'success');
        } catch (error) {
            showAlert(error.message || 'Unable to save petty cash voucher.', 'danger');
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-save me-2"></i>Save Voucher';
        }
    });

    // Initial fetch
    reloadTable();
});
</script>
<?= $this->endSection() ?>
