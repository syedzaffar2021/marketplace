<?= $this->extend('layouts/main') ?>
<?= $this->section('pageTitle') ?><?= esc($siteName ?? 'Construction POS') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-body">
        <ul class="nav nav-tabs" id="posTabs" role="tablist" style="font-size: 0.9em;">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="navDashboard" type="button" role="tab" aria-selected="true">
                    <i class="fa fa-tachometer-alt"></i> Dashboard
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navProducts" type="button" role="tab" aria-selected="false" tabindex="-1">
                    <i class="fa fa-cubes"></i> Products
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navCompanies" type="button" role="tab" aria-selected="false" tabindex="-1">
                    <i class="fa fa-building"></i> Suppliers
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navCustomers" type="button" role="tab" aria-selected="false" tabindex="-1">
                    <i class="fa fa-users"></i> Customers
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navSale" type="button" role="tab" aria-selected="false" tabindex="-1">
                    <i class="fa fa-shopping-cart"></i> Sale
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navPurchase" type="button" role="tab" aria-selected="false" tabindex="-1">
                    <i class="fa fa-shopping-bag"></i> Purchase
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navTransactions" type="button" role="tab" aria-selected="false" tabindex="-1">
                    <i class="fa fa-exchange-alt"></i> Transactions
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navPendingPayments" type="button" role="tab" aria-selected="false" tabindex="-1">
                    <i class="fa fa-clock"></i> Pending Payments
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navPendingPurchases" type="button" role="tab" aria-selected="false" tabindex="-1">
                    <i class="fa fa-file-invoice-dollar"></i> Pending Purchases
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="navReport" type="button" role="tab" aria-selected="false" tabindex="-1">
                    <i class="fa fa-chart-bar"></i> Reports
                </button>
            </li>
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
            </div>
        </div>
    </div>
</div>
</div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const apiUrl = '<?= site_url('pos') ?>';
const initialPanel = '<?= esc($initialPanel ?? 'dashboard') ?>';
const posType = '<?= esc($posType ?? (string) (setting('Site.posType') ?? 'construction')) ?>';
const siteName = '<?= esc($siteName ?? 'Construction POS') ?>';
const siteAddress = `<?= esc((string) (setting('Site.siteAddress') ?? '')) ?>`;
const siteLogo = '<?= esc((string) ($siteLogo ?? (setting('Site.siteLogo') ?? ''))) ?>';
let state = { products: [], companies: [], customers: [], transactions: [] };
let saleCart = [];
let advanceCart = [];
let currentReportData = null;
let currentReportPeriod = 'week';
let currentPanel = initialPanel || 'dashboard';
const defaultPageSize = 10;
const pageSizeMap = {
    dashboard_low_stock: 5,
    dashboard_top_sales: 5,
    dashboard_top_purchases: 5,
    report_sales: 7,
    report_purchases: 7
};
const paginationState = {};
const searchState = {};
const sortState = {};
let _focusedSearchId = null;
let _focusedSearchCaret = 0;
let currentEditProductId = null;
let currentEditCompanyId = null;
let currentEditCustomerId = null;

function handleSort(key, column) {
    if (!sortState[key]) {
        sortState[key] = { column: column, direction: 'ASC' };
    } else if (sortState[key].column === column) {
        sortState[key].direction = sortState[key].direction === 'ASC' ? 'DESC' : 'ASC';
    } else {
        sortState[key] = { column: column, direction: 'ASC' };
    }
    paginationState[key] = 1;
    renderCurrentPanel(true);
}

function getSortIcon(key, column) {
    if (!sortState[key] || sortState[key].column !== column) {
        return '<i class="fa fa-sort text-muted ms-1" style="font-size:0.8em"></i>';
    }
    return sortState[key].direction === 'ASC' ? '<i class="fa fa-sort-up ms-1"></i>' : '<i class="fa fa-sort-down ms-1"></i>';
}

let tableSearchTimeout = null;
function handleTableSearch(event, key) {
    searchState[key] = (event.target.value || '');
    _focusedSearchId = event.target.id;
    _focusedSearchCaret = event.target.selectionStart;
    paginationState[key] = 1;
    
    if (tableSearchTimeout) {
        clearTimeout(tableSearchTimeout);
    }
    
    tableSearchTimeout = setTimeout(async () => {
        await renderCurrentPanel(true);
        // restore focus
        const el = document.getElementById(_focusedSearchId);
        if (el) {
            el.focus();
            el.setSelectionRange(_focusedSearchCaret, _focusedSearchCaret);
        }
    }, 400);
}

function renderTableControls(key) {
    const term = searchState[key] || '';
    return `
        <div class="d-flex justify-content-end align-items-center mb-2">
            <div class="input-group input-group-sm" style="width: auto;">
                <span class="input-group-text">Search:</span>
                <input type="text" id="search_${key}" class="form-control" placeholder="..." autocomplete="off" value="${term.replace(/"/g, '&quot;')}" oninput="handleTableSearch(event, '${key}')">
            </div>
        </div>
    `;
}

function parseAmount(value) {
    const parsed = parseFloat(value);
    return Number.isFinite(parsed) ? parsed : 0;
}

function formatAmount(value) {
    return parseAmount(value).toFixed(2);
}

function formatSiteDate(value) {
    if (!value) return '';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '';
    
    const d = String(date.getDate()).padStart(2, '0');
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const Y = date.getFullYear();
    const M_names = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const M = M_names[date.getMonth()];
    const j = date.getDate();
    
    const fmt = (window.site && window.site.dateFormat) ? window.site.dateFormat : 'Y-m-d';
    switch (fmt) {
        case 'm/d/Y': return `${m}/${d}/${Y}`;
        case 'd/m/Y': return `${d}/${m}/${Y}`;
        case 'd-m-Y': return `${d}-${m}-${Y}`;
        case 'M j, Y': return `${M} ${j}, ${Y}`;
        case 'Y-m-d':
        default: return `${d}-${m}-${Y}`;
    }
}

function getSiteLogoUrl() {
    const normalized = String(siteLogo || '').trim();
    if (!normalized) return '';
    return `<?= rtrim(site_url('site/logo'), '/') ?>/${encodeURIComponent(normalized)}`;
}

function renderReceiptBranding(title, receiptDate, extraLines = []) {
    const logoUrl = getSiteLogoUrl();
    const addressLine = siteAddress ? `<p>${siteAddress}</p>` : '';
    const details = extraLines.filter(Boolean).map(line => `<p>${line}</p>`).join('');

    return `
        <div class="center receipt-branding">
            ${logoUrl ? `<img src="${logoUrl}" alt="Site logo" class="receipt-logo">` : ''}
            <h2>${siteName}</h2>
            ${addressLine}
            <p>${title}</p>
            <p>Date: ${receiptDate}</p>
            ${details}
        </div>
    `;
}

function getPageSize(key) {
    return pageSizeMap[key] || defaultPageSize;
}

function buildPaginationHtml(key, pagination, rowCount, label = 'records') {
    if (!pagination || pagination.total <= pagination.perPage) return '';
    const page = pagination.page;
    const startItem = pagination.total === 0 ? 0 : ((page - 1) * pagination.perPage) + 1;
    const endItem = startItem + rowCount - (pagination.total === 0 ? 0 : 1);
    
    return `
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 px-2 py-3 border-top">
            <div class="small text-muted">Showing ${startItem}-${endItem} of ${pagination.total} ${label}</div>
            <div class="btn-group btn-group-sm" role="group" aria-label="Pagination">
                <button type="button" class="btn btn-outline-primary" onclick="setTablePage('${key}', ${page - 1})" ${page <= 1 ? 'disabled' : ''}>Prev</button>
                <button type="button" class="btn btn-outline-primary disabled">Page ${page} / ${pagination.totalPages}</button>
                <button type="button" class="btn btn-outline-primary" onclick="setTablePage('${key}', ${page + 1})" ${page >= pagination.totalPages ? 'disabled' : ''}>Next</button>
            </div>
        </div>
    `;
}

async function fetchServerPage(endpoint, key) {
    const qs = encodeURIComponent(searchState[key] || '');
    const page = paginationState[key] || 1;
    const perPage = getPageSize(key);
    const sortBy = sortState[key] ? sortState[key].column : (endpoint.includes('transactions') ? 'date' : 'id');
    const sortDir = sortState[key] ? sortState[key].direction : 'DESC';
    
    const separator = endpoint.includes('?') ? '&' : '?';
    const url = `${apiUrl}${endpoint}${separator}paginate=1&page=${page}&perPage=${perPage}&search=${qs}&sortBy=${sortBy}&sortDir=${sortDir}`;
    
    const resp = await fetch(url, { headers: { 'Accept': 'application/json' } });
    const result = await resp.json();
    if (result.data && endpoint.includes('/transactions')) {
        result.data.forEach(tx => {
            const idx = state.transactions.findIndex(t => String(t.id) === String(tx.id));
            if (idx >= 0) {
                state.transactions[idx] = tx; // always overwrite with fresh server data (correct computed remaining)
            } else {
                state.transactions.push(tx);
            }
        });
    }
    return result;
}



function setTablePage(key, page) {
    paginationState[key] = Math.max(1, parseInt(page, 10) || 1);
    renderCurrentPanel(true);
}

function getProduct(productId) {
    return state.products.find(product => String(product.id) === String(productId)) || null;
}

function getCustomer(customerId) {
    return state.customers.find(customer => String(customer.id) === String(customerId)) || null;
}

function getCompany(companyId) {
    return state.companies.find(company => String(company.id) === String(companyId)) || null;
}

function getProductByBarcode(barcode) {
    const normalized = String(barcode || '').trim();
    if (!normalized) return null;
    return state.products.find(product => String(product.barcode || '').trim() === normalized) || null;
}

function getProductImageUrl(path) {
    const normalized = String(path || '').trim();
    if (!normalized) return '';
    if (normalized.startsWith('data:') || normalized.startsWith('http://') || normalized.startsWith('https://') || normalized.startsWith('/')) {
        return normalized;
    }
    return `${apiUrl}/products/image/${encodeURIComponent(normalized)}`;
}

function normalizeWhatsappNumber(mobile) {
    const digits = String(mobile || '').replace(/\D/g, '');
    if (!digits) return '';
    if (digits.startsWith('92')) return digits;
    if (digits.startsWith('0')) return `92${digits.slice(1)}`;
    return digits;
}

function supportsBarcodeMediaFields() {
    return ['store', 'pharmacy', 'restaurant'].includes(posType);
}

function usesScanFirstProductFlow() {
    return ['store', 'pharmacy'].includes(posType);
}

function isRestaurantPos() {
    return posType === 'restaurant';
}

function normalizeItem(item) {
    const product = getProduct(item.product_id);
    const quantity = parseAmount(item.quantity);
    const rate = parseAmount(item.rate);
    const total = parseAmount(item.total || (quantity * rate));

    return {
        product_id: item.product_id,
        product_name: item.product_name || product?.name || 'N/A',
        category: item.category || product?.category || '',
        quantity,
        unit: item.unit || product?.unit || '',
        rate,
        total
    };
}

function getTransactionItems(tx) {
    if (tx.items) {
        try {
            const parsed = JSON.parse(tx.items);
            if (Array.isArray(parsed) && parsed.length) {
                return parsed.map(normalizeItem);
            }
        } catch (error) {
            console.warn('Invalid transaction items JSON', error);
        }
    }

    if (tx.product_id) {
        return [normalizeItem({
            product_id: tx.product_id,
            quantity: tx.quantity,
            unit: tx.unit,
            rate: tx.rate,
            total: tx.total
        })];
    }

    return [];
}

function getItemNames(items) {
    const names = items.map(item => item.product_name).filter(Boolean);
    if (!names.length) {
        return 'N/A';
    }
    if (names.length <= 2) {
        return names.join(', ');
    }
    return `${names[0]}, ${names[1]} +${names.length - 2} more`;
}

function getItemQuantitySummary(items) {
    if (!items.length) {
        return '0';
    }
    return items.map(item => `${formatAmount(item.quantity)} ${item.unit}`.trim()).join(', ');
}

function getItemsTableRows(items) {
    return items.map(item => `
        <tr>
            <td>${item.product_name}</td>
            <td>${formatAmount(item.quantity)}</td>
            <td>${item.unit}</td>
            <td>${formatAmount(item.rate)}</td>
            <td>${formatAmount(item.total)}</td>
        </tr>
    `).join('');
}

function toDateKey(value) {
    if (!value) return '';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '';
    return [
        date.getFullYear(),
        String(date.getMonth() + 1).padStart(2, '0'),
        String(date.getDate()).padStart(2, '0')
    ].join('-');
}

function isToday(value) {
    return toDateKey(value) === toDateKey(new Date());
}

function getTopProducts(transactions, limit = 5) {
    const totals = new Map();
    transactions.forEach(tx => {
        getTransactionItems(tx).forEach(item => {
            const key = String(item.product_id);
            const current = totals.get(key) || {
                product_id: item.product_id,
                product_name: item.product_name,
                quantity: 0,
                total: 0
            };
            current.quantity += parseAmount(item.quantity);
            current.total += parseAmount(item.total);
            totals.set(key, current);
        });
    });

    return Array.from(totals.values())
        .sort((a, b) => b.quantity - a.quantity || b.total - a.total)
        .slice(0, limit);
}

function getLowStockProducts(limit = 5, threshold = 20) {
    return [...state.products]
        .filter(product => parseAmount(product.stock) <= threshold)
        .sort((a, b) => parseAmount(a.stock) - parseAmount(b.stock))
        .slice(0, limit);
}

function getClientPaginatedRows(items, key) {
    let rows = Array.isArray(items) ? [...items] : [];
    
    // Minimal search logic if needed
    const qs = searchState[key] || '';
    if (qs) {
        const term = qs.toLowerCase();
        rows = rows.filter(item => {
            const text = JSON.stringify(item).toLowerCase();
            return text.includes(term);
        });
    }

    const perPage = getPageSize(key);
    const totalPages = Math.max(1, Math.ceil(rows.length / perPage));
    const page = Math.min(Math.max(parseInt(paginationState[key] || 1, 10), 1), totalPages);
    const start = (page - 1) * perPage;

    paginationState[key] = page;

    return {
        rows: rows.slice(start, start + perPage),
        pagination: {
            page,
            perPage,
            total: rows.length,
            totalPages
        }
    };
}

function getReportRowParty(tx, type) {
    if (type === 'sale') {
        return getCustomer(tx.customer_id)?.name || 'N/A';
    }

    return getCompany(tx.company_id)?.name || 'N/A';
}

function buildGroupedRows(transactions, type) {
    const grouped = new Map();

    transactions.forEach(tx => {
        const key = toDateKey(tx.date) || 'unknown';
        const current = grouped.get(key) || {
            date: key,
            count: 0,
            total: 0,
            paid: 0,
            remaining: 0,
            items: [],
            parties: []
        };

        current.count += 1;
        current.total += parseAmount(tx.total);
        current.paid += parseAmount(tx.paid);
        current.remaining += parseAmount(tx.remaining);
        current.items.push(...getTransactionItems(tx));

        const party = getReportRowParty(tx, type);
        if (party && !current.parties.includes(party)) {
            current.parties.push(party);
        }

        grouped.set(key, current);
    });

    return Array.from(grouped.values()).sort((a, b) => b.date.localeCompare(a.date));
}

function buildReportCsv(rows, title) {
    const lines = [
        [title, 'Date', 'Transactions', 'Parties', 'Items', 'Total', 'Paid', 'Remaining'].join(',')
    ];

    rows.forEach(row => {
        lines.push([
            title,
            row.date,
            row.count,
            `"${row.parties.join(' | ').replace(/"/g, '""')}"`,
            `"${getItemNames(row.items).replace(/"/g, '""')}"`,
            formatAmount(row.total),
            formatAmount(row.paid),
            formatAmount(row.remaining)
        ].join(','));
    });

    return lines.join('\n');
}

function downloadTextFile(filename, content, mimeType) {
    const blob = new Blob([content], { type: mimeType });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    link.remove();
    URL.revokeObjectURL(url);
}

function printReportSection(type) {
    if (!currentReportData) return;

    const rows = type === 'sale' ? currentReportData.salesRows : currentReportData.purchaseRows;
    const title = type === 'sale' ? 'Sales Report' : 'Purchase Report';
const receiptDate = formatSiteDate(new Date());
    const html = `
    <html>
    <head>
        <title>${title}</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; font-size: 12px; }
            h2, h3, p { margin: 0 0 10px; }
            table { width: 100%; border-collapse: collapse; margin-top: 12px; }
            th, td { border: 1px solid #000; padding: 6px; text-align: left; vertical-align: top; }
            .center { text-align: center; }
            .receipt-logo { max-height: 70px; max-width: 180px; margin-bottom: 8px; object-fit: contain; }
        </style>
    </head>
    <body>
        ${renderReceiptBranding(title, receiptDate, [`Period: ${currentReportPeriod}`, `Printed: ${receiptDate}`])}
        <table>
            <thead><tr><th>Date</th><th>Transactions</th><th>Parties</th><th>Items</th><th>Total</th><th>Paid</th><th>Remaining</th></tr></thead>
            <tbody>${rows.map(row => `<tr><td>${row.date}</td><td>${row.count}</td><td>${row.parties.join(', ') || 'N/A'}</td><td>${getItemNames(row.items)}</td><td>${formatAmount(row.total)}</td><td>${formatAmount(row.paid)}</td><td>${formatAmount(row.remaining)}</td></tr>`).join('')}</tbody>
        </table>
    </body>
    </html>
    `;

    printHtml(html);
}

function downloadReportSection(type) {
    if (!currentReportData) return;

    const rows = type === 'sale' ? currentReportData.salesRows : currentReportData.purchaseRows;
    const title = type === 'sale' ? 'sales' : 'purchases';
    const csv = buildReportCsv(rows, title);
    downloadTextFile(`${title}-${currentReportPeriod}.csv`, csv, 'text/csv;charset=utf-8');
}

async function fetchAll() {
    const [products, companies, customers] = await Promise.all([
        fetch(apiUrl + '/products?api=1', { headers: { 'Accept': 'application/json' } }).then(response => response.json()),
        fetch(apiUrl + '/companies?api=1', { headers: { 'Accept': 'application/json' } }).then(response => response.json()),
        fetch(apiUrl + '/customers?api=1', { headers: { 'Accept': 'application/json' } }).then(response => response.json()),
    ]);
    state.products = products;
    state.companies = companies;
    state.customers = customers;
    state.transactions = []; // Deprecated: Transactions are now server-side paginated
}

async function renderDashboard() {
    const resp = await fetch(`${apiUrl}/dashboardSummary`);
    const summary = await resp.json();
    const lowStockProducts = summary.low_stock || [];
    const topSellingProducts = summary.top_sales || [];
    const topPurchasedProducts = summary.top_purchases || [];

    document.getElementById('posContent').innerHTML = `
        <div class="row">
            <div class="col-md-4">
                <h5>Low Stock Products</h5>
                <table class="table table-sm">
                    <thead><tr><th>Name</th><th>Stock</th><th>Unit</th></tr></thead>
                    <tbody>${lowStockProducts.map(product => `<tr><td>${product.name}</td><td>${formatAmount(product.stock)}</td><td>${product.unit}</td></tr>`).join('') || '<tr><td colspan="3">No low stock products</td></tr>'}</tbody>
                </table>
            </div>
            <div class="col-md-4">
                <h5>Top Selling Products</h5>
                <table class="table table-sm">
                    <thead><tr><th>Name</th><th>Qty</th><th>Total</th></tr></thead>
                    <tbody>${topSellingProducts.map(item => `<tr><td>${item.product_name}</td><td>${formatAmount(item.quantity)}</td><td>Rs ${formatAmount(item.total)}</td></tr>`).join('') || '<tr><td colspan="3">No sales yet</td></tr>'}</tbody>
                </table>
            </div>
            <div class="col-md-4">
                <h5>Top Purchases</h5>
                <table class="table table-sm">
                    <thead><tr><th>Name</th><th>Qty</th><th>Total</th></tr></thead>
                    <tbody>${topPurchasedProducts.map(item => `<tr><td>${item.product_name}</td><td>${formatAmount(item.quantity)}</td><td>Rs ${formatAmount(item.total)}</td></tr>`).join('') || '<tr><td colspan="3">No purchases yet</td></tr>'}</tbody>
                </table>
            </div>
        </div>
    `;
}

async function renderProducts() {
    const result = await fetchServerPage('/products', 'products');
    const showBarcodeImage = supportsBarcodeMediaFields();

    document.getElementById('posContent').innerHTML = `
        <div class="row">
            <div class="col-md-3 mb-3">
                <div class="card">
                    <div class="card-body">
                        <h5>${currentEditProductId ? 'Edit' : 'Add'} Product</h5>
                        <form id="productForm" onsubmit="saveProduct(event)">
                            <input type="hidden" id="productId">
                            ${showBarcodeImage ? `
                            <div class="form-group mb-2">
                                <label>Barcode / SKU</label>
                                <input type="text" class="form-control" id="productBarcode" placeholder="Scan or type barcode">
                            </div>` : ''}
                            <div class="form-group mb-2">
                                <label>Name</label>
                                <input type="text" class="form-control" id="productName" required>
                            </div>
                            <div class="form-group mb-2">
                                <label>Category</label>
                                <input type="text" class="form-control" id="productCategory" required>
                            </div>
                            <div class="form-group mb-2">
                                <label>Unit</label>
                                <input type="text" class="form-control" id="productUnit" required>
                            </div>
                            <div class="form-group mb-2">
                                <label>Stock</label>
                                <input type="number" class="form-control" id="productStock" step="0.01" value="0">
                            </div>
                            <div class="form-group mb-2">
                                <label>Cost Rate</label>
                                <input type="number" class="form-control" id="productCost" step="0.01" value="0">
                            </div>
                            <div class="form-group mb-2">
                                <label>Sale Rate</label>
                                <input type="number" class="form-control" id="productSale" step="0.01" value="0">
                            </div>
                            ${showBarcodeImage ? `
                            <div class="form-group mb-3">
                                <label>Product Image</label>
                                <input type="file" class="form-control mb-1" id="productImage" accept="image/*" onchange="previewProductImage(event)">
                                <div id="productImagePreview" style="max-height:100px;overflow:hidden;"></div>
                            </div>
                            ` : ''}
                            <button type="submit" class="btn btn-success">${currentEditProductId ? 'Update' : 'Save'} Product</button>
                            ${currentEditProductId ? '<button type="button" class="btn btn-secondary" onclick="resetProductForm()">Cancel</button>' : ''}
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-9">
                <h5>Products</h5>
                ${renderTableControls('products')}
                <table class="table table-sm">
                    <thead><tr><th style="cursor:pointer" onclick="handleSort('products', 'id')">ID ${getSortIcon('products', 'id')}</th>${showBarcodeImage ? `<th style="cursor:pointer" onclick="handleSort('products', 'barcode')">Barcode ${getSortIcon('products', 'barcode')}</th>` : ''}<th style="cursor:pointer" onclick="handleSort('products', 'name')">Name ${getSortIcon('products', 'name')}</th><th style="cursor:pointer" onclick="handleSort('products', 'category')">Category ${getSortIcon('products', 'category')}</th><th style="cursor:pointer" onclick="handleSort('products', 'stock')">Stock ${getSortIcon('products', 'stock')}</th><th style="cursor:pointer" onclick="handleSort('products', 'sale_rate')">Sale Rate ${getSortIcon('products', 'sale_rate')}</th>${showBarcodeImage ? '<th>Image</th>' : ''}<th>Actions</th></tr></thead>
                    <tbody>${result.data.map(product => `<tr><td>${product.id}</td>${showBarcodeImage ? `<td>${product.barcode || ''}</td>` : ''}<td>${product.name}</td><td>${product.category}</td><td>${product.stock}</td><td>${product.sale_rate}</td>${showBarcodeImage ? `<td>${product.image ? `<a href="${getProductImageUrl(product.image)}" target="_blank">View</a>` : ''}</td>` : ''}<td><button class="btn btn-primary btn-sm" onclick="loadProduct(${product.id})"><i class="fas fa-edit"></i>Edit</button> <button class="btn btn-primary btn-sm" onclick="deleteProduct(${product.id})"><i class="fa-solid fa-trash"></i>Del</button></td></tr>`).join('') || '<tr><td colspan="' + (showBarcodeImage ? '8' : '6') + '">No products found</td></tr>'}</tbody>
                </table>
                ${buildPaginationHtml('products', result.pagination, result.data.length, 'products')}
            </div>
        </div>
    `;
}


async function renderCompanies() {
    const result = await fetchServerPage('/companies', 'companies');

    document.getElementById('posContent').innerHTML = `
        <div class="row">
            <div class="col-md-4 mb-3">
                <div class="card">
                    <div class="card-body">
                        <h5>${currentEditCompanyId ? 'Edit' : 'Add'} Supplier</h5>
                        <form id="companyForm" onsubmit="saveCompany(event)">
                            <input type="hidden" id="companyId">
                            <div class="form-group mb-2">
                                <label>Company Name</label>
                                <input type="text" class="form-control" id="companyName" required>
                            </div>
                            <div class="form-group mb-2">
                                <label>Contact</label>
                                <input type="text" class="form-control" id="companyContact">
                            </div>
                            <div class="form-group mb-3">
                                <label>Address</label>
                                <input type="text" class="form-control" id="companyAddress">
                            </div>
                            <button type="submit" class="btn btn-success">${currentEditCompanyId ? 'Update' : 'Save'} Supplier</button>
                            ${currentEditCompanyId ? '<button type="button" class="btn btn-secondary" onclick="resetCompanyForm()">Cancel</button>' : ''}
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <h5>Supplier List</h5>
                ${renderTableControls('companies')}
                <table class="table table-sm">
                    <thead><tr><th style="cursor:pointer" onclick="handleSort('companies', 'id')">ID ${getSortIcon('companies', 'id')}</th><th style="cursor:pointer" onclick="handleSort('companies', 'name')">Name ${getSortIcon('companies', 'name')}</th><th style="cursor:pointer" onclick="handleSort('companies', 'contact')">Contact ${getSortIcon('companies', 'contact')}</th><th style="cursor:pointer" onclick="handleSort('companies', 'total_purchases')">Total Purchase ${getSortIcon('companies', 'total_purchases')}</th><th style="cursor:pointer" onclick="handleSort('companies', 'total_paid')">Paid ${getSortIcon('companies', 'total_paid')}</th><th style="cursor:pointer" onclick="handleSort('companies', 'balance')">Balance ${getSortIcon('companies', 'balance')}</th><th>Action</th></tr></thead>
                    <tbody>${result.data.map(company => `<tr><td>${company.id}</td><td>${company.name}</td><td>${company.contact}</td><td>${formatAmount(company.total_purchases)}</td><td>${formatAmount(company.total_paid)}</td><td>${formatAmount(company.balance)}</td><td><button class="btn btn-primary btn-sm" onclick="loadCompany(${company.id})"><i class="fas fa-edit"></i>Edit</button> <button class="btn btn-info btn-sm" onclick="showEntityHistory('supplier', ${company.id})"><i class="fa-solid fa-list text-white"></i> History</button> <button class="btn btn-primary btn-sm" onclick="deleteCompany(${company.id})"><i class="fa-solid fa-trash text-white"></i> Del</button></td></tr>`).join('') || '<tr><td colspan="7">No suppliers found</td></tr>'}</tbody>
                </table>
                ${buildPaginationHtml('companies', result.pagination, result.data.length, 'suppliers')}
            </div>
        </div>
    `;
}
async function renderCustomers() {
    const result = await fetchServerPage('/customers', 'customers');
    document.getElementById('posContent').innerHTML = `
        <div class="row">
            <div class="col-md-4">
                <h5>Customer</h5>
                <form id="customerForm">
                    <input type="hidden" id="custId" />
                    <div class="form-group mb-3"><label>Name</label><input class="form-control" id="custName" placeholder="Name" required></div>
                    <div class="form-group mb-3"><label>Mobile</label><input class="form-control" id="custMobile" placeholder="Mobile" required></div>
                    <button class="btn btn-primary btn-sm"><i class="fa-solid fa-floppy-disk"></i>Save</button>
                </form>
            </div>
            <div class="col-md-8">
                <h5>Customer List</h5>
                ${renderTableControls('customers')}
                <table class="table table-sm">
                    <thead><tr><th style="cursor:pointer" onclick="handleSort('customers', 'name')">Name ${getSortIcon('customers', 'name')}</th><th style="cursor:pointer" onclick="handleSort('customers', 'mobile')">Mobile ${getSortIcon('customers', 'mobile')}</th><th style="cursor:pointer" onclick="handleSort('customers', 'total_purchases')">Total ${getSortIcon('customers', 'total_purchases')}</th><th style="cursor:pointer" onclick="handleSort('customers', 'total_paid')">Paid ${getSortIcon('customers', 'total_paid')}</th><th style="cursor:pointer" onclick="handleSort('customers', 'balance')">Balance ${getSortIcon('customers', 'balance')}</th><th>Action</th></tr></thead>
                    <tbody>${result.data.map(customer => `<tr><td>${customer.name}</td><td>${customer.mobile}</td><td>${formatAmount(customer.total_purchases)}</td><td>${formatAmount(customer.total_paid)}</td><td>${formatAmount(customer.balance)}</td><td><button class="btn btn-primary btn-sm" onclick="loadCustomer(${customer.id})"><i class="fas fa-edit"></i>Edit</button> <button class="btn btn-info btn-sm" onclick="showEntityHistory('customer', ${customer.id})"><i class="fa-solid fa-list text-white"></i> History</button> <button class="btn btn-primary btn-sm" onclick="deleteCustomer(${customer.id})"><i class="fa-solid fa-trash text-white"></i> Del</button></td></tr>`).join('') || '<tr><td colspan="6">No customers found</td></tr>'}</tbody>
                </table>
                ${buildPaginationHtml('customers', result.pagination, result.data.length, 'customers')}
            </div>
        </div>
    `;

    document.getElementById('customerForm').addEventListener('submit', async event => {
        event.preventDefault();
        const payload = {
            id: document.getElementById('custId').value,
            name: document.getElementById('custName').value,
            mobile: document.getElementById('custMobile').value
        };

        await fetch(apiUrl + '/customers', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });

        await loadData();
        renderCustomers();
    });
}

function loadCustomer(id) {
    const customer = getCustomer(id);
    if (!customer) return;
    document.getElementById('custId').value = customer.id;
    document.getElementById('custName').value = customer.name;
    document.getElementById('custMobile').value = customer.mobile;
}

async function deleteCustomer(id) {
    if (!confirm('Delete customer?')) return;
    await fetch(apiUrl + '/customers/delete/' + id, { method: 'POST' });
    await loadData();
    renderCustomers();
}

async function renderSale(type = 'sale') {
    if (type === 'purchase') {
        const advancePurchasesPage = await fetchServerPage('/transactions?type=advance_purchase', 'purchase_pending');
        document.getElementById('posContent').innerHTML = `
            <div class="card">
                <div class="card-body">
                    <h5>Advance Purchase Cart</h5>
                    <div class="row">
                        <div class="col-lg-4">
                            <div class="form-group mb-3">
                                <label>Supplier / Company</label>
                                <select class="form-control" id="advCompany">
                                    <option value="">Select Company</option>
                                    ${state.companies.map(company => `<option value="${company.id}">${company.name}</option>`).join('')}
                                </select>
                            </div>
                            <div class="form-group mb-3">
                                <label>Product Category</label>
                                <select class="form-control" id="advCategory" onchange="loadAdvProducts()">
                                    <option value="steel">Steel</option>
                                    <option value="cement">Cement</option>
                                    <option value="other">Other Products</option>
                                </select>
                            </div>
                            <div class="form-group mb-3">
                                <label>Product</label>
                                <select class="form-control" id="advProduct" onchange="updateAdvProductDetails()"></select>
                            </div>
                            <div class="form-group mb-3">
                                <label>Quantity</label>
                                <input type="number" class="form-control" id="advQty" placeholder="Quantity" step="0.01" oninput="calcAdvLineTotal()">
                            </div>
                            <div class="form-group mb-3">
                                <label>Unit</label>
                                <input type="text" class="form-control" id="advUnit" placeholder="Unit">
                            </div>
                            <div class="form-group mb-3">
                                <label>Locked Rate</label>
                                <input type="number" class="form-control" id="advRate" step="0.01" oninput="calcAdvLineTotal()">
                            </div>
                            <div class="form-group mb-3">
                                <label>Line Total</label>
                                <input type="number" class="form-control" id="advLineTotal" step="0.01" readonly>
                            </div>
                            <button class="btn btn-outline-primary mb-3" onclick="addAdvanceItem()"><i class="fa-solid fa-cart-plus"></i>Add To Cart</button>
                            <div class="form-group mb-3">
                                <label>Amount Paid (Advance)</label>
                                <input type="number" class="form-control" id="advAmount" placeholder="Amount paid now" step="0.01" oninput="updateAdvanceTotals()">
                            </div>
                            <div class="form-group mb-3">
                                <label>Expected Delivery Date</label>
                                <input type="date" class="form-control" id="advDelivery">
                            </div>
                            <div class="form-group mb-3">
                                <label>Cart Total</label>
                                <input type="number" class="form-control" id="advCartTotal" readonly step="0.01">
                            </div>
                            <div class="form-group mb-3">
                                <label>Remaining</label>
                                <input type="number" class="form-control" id="advRemaining" readonly step="0.01">
                            </div>
                            <button class="btn btn-success" onclick="saveAdvancePurchase()"><i class="fa-solid fa-floppy-disk"></i>Save Advance Purchase</button>
                            <button class="btn btn-primary btn-sm" onclick="printSale('purchase')"><i class="fa-solid fa-print"></i>Print Receipt</button>
                        </div>
                        <div class="col-lg-8">
                            <h6>Advance Purchase Cart</h6>
                            <div id="advanceCartArea" class="mb-4"></div>
                            <h6>Pending Advance Purchases</h6>
                            ${renderTableControls('purchase_pending')}
                            <table class="table table-sm">
                                <thead><tr><th style="cursor:pointer" onclick="handleSort('purchase_pending', 'date')">Date ${getSortIcon('purchase_pending', 'date')}</th><th style="cursor:pointer" onclick="handleSort('purchase_pending', 'company_name')">Company ${getSortIcon('purchase_pending', 'company_name')}</th><th>Items</th><th style="cursor:pointer" onclick="handleSort('purchase_pending', 'total')">Total ${getSortIcon('purchase_pending', 'total')}</th><th style="cursor:pointer" onclick="handleSort('purchase_pending', 'paid')">Paid ${getSortIcon('purchase_pending', 'paid')}</th><th style="cursor:pointer" onclick="handleSort('purchase_pending', 'remaining')">Remaining ${getSortIcon('purchase_pending', 'remaining')}</th><th>Actions</th></tr></thead>
                                <tbody>${advancePurchasesPage.data.map(tx => {
                                    const items = getTransactionItems(tx);
                                    return `<tr><td>${formatSiteDate(tx.date)}</td><td>${tx.company_name || getCompany(tx.company_id)?.name || 'N/A'}</td><td>${getItemNames(items)}</td><td>${formatAmount(tx.total)}</td><td>${formatAmount(tx.paid)}</td><td>${formatAmount(tx.remaining)}</td><td><button class="btn btn-primary btn-sm" onclick="printTransaction(${tx.id})"><i class="fa-solid fa-print"></i>Print</button> <button class="btn btn-primary btn-sm" onclick="deleteTransaction(${tx.id}, 'purchase')"><i class="fa-solid fa-trash"></i>Del</button></td></tr>`;
                                }).join('') || '<tr><td colspan="7">No pending advance purchases</td></tr>'}</tbody>
                            </table>
                            ${buildPaginationHtml('purchase_pending', advancePurchasesPage.pagination, advancePurchasesPage.data.length, 'records')}
                        </div>
                    </div>
                </div>
            </div>
        `;

        loadAdvProducts();
        renderAdvanceCart();
        updateAdvanceTotals();
        return;
    }

    if (isRestaurantPos()) {
        renderRestaurantSale();
        return;
    }

    const recentSalesPage = await fetchServerPage('/transactions?type=sale', 'sale_recent');

    document.getElementById('posContent').innerHTML = `
        <div class="card">
            <div class="card-body">
                <h5>Sale Cart</h5>
                <div class="row">
                    <div class="col-lg-4">
                        ${usesScanFirstProductFlow() ? `
                        <div class="form-group mb-3">
                            <label>Scan Barcode</label>
                            <input type="text" class="form-control" id="saleBarcode" placeholder="Scan barcode" autocomplete="off" onkeydown="handleSaleBarcodeScan(event)">
                        </div>` : ''}
                        <div class="form-group mb-3">
                            <label>Customer Name</label>
                            <input type="text" class="form-control" id="saleCustomer" placeholder="Customer name">
                        </div>
                        <div class="form-group mb-3">
                            <label>Mobile</label>
                            <input type="text" class="form-control" id="saleMobile" placeholder="03XXXXXXXXX">
                        </div>
                        <div class="form-group mb-3">
                            <label>Category</label>
                            <select class="form-control" id="saleCategory" onchange="loadSaleProducts()">
                                <option value="steel">Steel</option>
                                <option value="cement">Cement</option>
                                <option value="other">Other Products</option>
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label>Product</label>
                            <select class="form-control" id="saleProduct" onchange="updateSaleProductDetails()"></select>
                        </div>
                        <div class="form-group mb-3">
                            <label>Quantity</label>
                            <input type="number" class="form-control" id="saleQty" placeholder="Quantity" step="0.01" oninput="calcSaleLineTotal()">
                        </div>
                        <div class="form-group mb-3">
                            <label>Unit</label>
                            <input type="text" class="form-control" id="saleUnit" placeholder="Unit">
                        </div>
                        <div class="form-group mb-3">
                            <label>Rate</label>
                            <input type="number" class="form-control" id="saleRate" step="0.01" oninput="calcSaleLineTotal()">
                        </div>
                        <div class="form-group mb-3">
                            <label>Line Total</label>
                            <input type="number" class="form-control" id="saleLineTotal" step="0.01" readonly>
                        </div>
                        <button class="btn btn-outline-primary mb-3" onclick="addSaleItem()"><i class="fa-solid fa-cart-plus"></i>Add To Cart</button>
                        <div class="form-group mb-3">
                            <label>Cart Total</label>
                            <input type="number" class="form-control" id="saleTotal" readonly step="0.01">
                        </div>
                        <div class="form-group mb-3">
                            <label>Amount Received</label>
                            <input type="number" class="form-control" id="saleReceived" step="0.01" oninput="calcRemaining()">
                        </div>
                        <div class="form-group mb-3">
                            <label>Remaining</label>
                            <input type="number" class="form-control" id="saleRemaining" readonly step="0.01">
                        </div>
                        <div class="form-group mb-3 border-top pt-3">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="salePreBooking" onchange="toggleSaleDeliveryDate()">
                                <label class="form-check-label fw-bold" for="salePreBooking">Pre-Booking</label>
                            </div>
                            <div id="saleDeliveryArea" style="display: none;">
                                <label class="small text-muted mb-1">Expected Delivery Date</label>
                                <input type="date" class="form-control" id="saleDeliveryDate">
                            </div>
                        </div>
                        <button class="btn btn-primary" onclick="saveSale()"><i class="fa-solid fa-floppy-disk"></i>Save Sale</button>
                        <button class="btn btn-primary" onclick="printSale('sale')"><i class="fa-solid fa-print"></i>Print Receipt</button>
                    </div>
                    <div class="col-lg-8">
                        <h6>Sale Cart</h6>
                        <div id="saleCartArea" class="mb-4"></div>
                        <h6>Recent Sales</h6>
                        ${renderTableControls('sale_recent')}
                        <table class="table table-sm">
                            <thead><tr><th style="cursor:pointer" onclick="handleSort('sale_recent', 'date')">Date ${getSortIcon('sale_recent', 'date')}</th><th style="cursor:pointer" onclick="handleSort('sale_recent', 'customer_name')">Customer ${getSortIcon('sale_recent', 'customer_name')}</th><th>Items</th><th style="cursor:pointer" onclick="handleSort('sale_recent', 'total')">Total ${getSortIcon('sale_recent', 'total')}</th><th style="cursor:pointer" onclick="handleSort('sale_recent', 'paid')">Paid ${getSortIcon('sale_recent', 'paid')}</th><th style="cursor:pointer" onclick="handleSort('sale_recent', 'remaining')">Remaining ${getSortIcon('sale_recent', 'remaining')}</th><th>Delivery</th><th>Actions</th></tr></thead>
                            <tbody>${recentSalesPage.data.map(tx => {
                                const items = getTransactionItems(tx);
                                const deliveryInfo = tx.pre_booking ? `<span class="badge bg-info text-dark">Pre-Booking</span><br><small>${tx.delivery_date || 'N/A'}</small>` : 'N/A';
                                return `<tr><td>${formatSiteDate(tx.date)}</td><td>${tx.customer_name || getCustomer(tx.customer_id)?.name || 'N/A'}</td><td>${getItemNames(items)}</td><td>${formatAmount(tx.total)}</td><td>${formatAmount(tx.paid)}</td><td>${formatAmount(tx.remaining)}</td><td>${deliveryInfo}</td><td><button class="btn btn-primary btn-sm" onclick="printTransaction(${tx.id})"><i class="fa-solid fa-print"></i>Print</button></td></tr>`;
                            }).join('') || '<tr><td colspan="8">No sales yet</td></tr>'}</tbody>
                        </table>
                        ${buildPaginationHtml('sale_recent', recentSalesPage.pagination, recentSalesPage.data.length, 'sales')}
                    </div>
                </div>
            </div>
        </div>
    `;

    loadSaleProducts();
    renderSaleCart();
    calcRemaining();
    if (usesScanFirstProductFlow()) {
        document.getElementById('saleBarcode')?.focus();
    }
}

function toggleSaleDeliveryDate() {
    const isChecked = document.getElementById('salePreBooking').checked;
    document.getElementById('saleDeliveryArea').style.display = isChecked ? 'block' : 'none';
}


async function renderRestaurantSale() {
    const groupedProducts = {
        steel: state.products.filter(product => product.category === 'steel'),
        cement: state.products.filter(product => product.category === 'cement'),
        other: state.products.filter(product => product.category === 'other'),
    };

    const salesResult = await fetchServerPage('/transactions?type=sale', 'sale_recent');

    document.getElementById('posContent').innerHTML = `
        <div class="row">
            <div class="col-lg-6 pr-lg-1">
                <div class="card h-100">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                            <h5 class="mb-0 text-primary"><i class="fa fa-shopping-cart me-2"></i>Current Order</h5>
                            <button class="btn btn-sm btn-outline-danger" onclick="saleCart=[]; renderSaleCart(); updateSaleTotals();"><i class="fa fa-trash me-1"></i>Clear</button>
                        </div>
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="small text-muted mb-1">Customer / Table</label>
                                <input type="text" class="form-control form-control-sm" id="saleCustomer" placeholder="Walk-in / Table name">
                            </div>
                            <div class="col-6">
                                <label class="small text-muted mb-1">Mobile</label>
                                <input type="text" class="form-control form-control-sm" id="saleMobile" placeholder="Optional mobile">
                            </div>
                        </div>
                        <div id="saleCartArea" class="mb-3" style="min-height: 250px; max-height: 400px; overflow-y: auto;">
                            <!-- items go here -->
                        </div>
                        <div class="bg-light p-3 rounded mt-auto border">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="fw-bold">Total:</span>
                                <span class="fw-bold fs-5 text-success">Rs <span id="saleTotalText">0.00</span></span>
                                <input type="hidden" id="saleTotal" value="0">
                            </div>
                            <div class="row mb-3">
                                <div class="col-6">
                                    <label class="small text-muted mb-1">Paid Amount</label>
                                    <input type="number" class="form-control form-control-sm border-primary" id="saleReceived" step="0.01" oninput="calcRemaining()">
                                </div>
                                <div class="col-6">
                                    <label class="small text-muted mb-1">Change/Remaining</label>
                                    <input type="text" class="form-control form-control-sm" id="saleRemaining" readonly>
                                </div>
                            </div>
                            <div class="d-grid gap-2">
                                <button class="btn btn-primary btn-lg fw-bold shadow-sm" onclick="saveSale()"><i class="fa fa-check-circle me-2"></i>Complete Order</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 pl-lg-1 mt-3 mt-lg-0">
                <div class="card h-100">
                    <div class="card-body p-3">
                        <ul class="nav nav-pills mb-3 nav-fill" id="menuTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active fw-bold" id="tab-other" data-bs-toggle="tab" data-bs-target="#menu-other" type="button" role="tab">All Menu</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link fw-bold" id="tab-steel" data-bs-toggle="tab" data-bs-target="#menu-steel" type="button" role="tab">Drinks & Addons</button>
                            </li>
                        </ul>
                        <div class="tab-content" id="menuTabsContent">
                            <div class="tab-pane fade show active" id="menu-other" role="tabpanel">
                                <div class="row g-2">
                                    ${groupedProducts.other.map(p => `
                                    <div class="col-4 col-md-3">
                                        <div class="card h-100 text-center cursor-pointer product-card-btn border-primary shadow-sm hover-elevate transition-all" onclick="addRestaurantItem(${p.id}, '${p.name}', '${p.category}', '${p.unit}', ${p.sale_rate})">
                                            <div class="card-body p-2 d-flex flex-column justify-content-center align-items-center">
                                                ${p.image ? `<img src="${getProductImageUrl(p.image)}" class="img-fluid mb-2 rounded" style="max-height:60px; object-fit:cover;" alt="${p.name}">` : '<div class="mb-2 bg-light rounded d-flex align-items-center justify-content-center" style="width:100%; height:60px;"><i class="fa fa-utensils text-muted fs-4"></i></div>'}
                                                <h6 class="card-title text-truncate w-100 mb-1" style="font-size:0.8rem;" title="${p.name}">${p.name}</h6>
                                                <p class="card-text text-success fw-bold mb-0" style="font-size:0.85rem;">Rs${p.sale_rate}</p>
                                            </div>
                                        </div>
                                    </div>
                                    `).join('') || '<p class="text-muted small">No menu items found.</p>'}
                                </div>
                            </div>
                            <div class="tab-pane fade" id="menu-steel" role="tabpanel">
                                <div class="row g-2">
                                    ${groupedProducts.steel.map(p => `
                                    <div class="col-4 col-md-3">
                                        <div class="card h-100 text-center cursor-pointer product-card-btn border-info shadow-sm hover-elevate transition-all" onclick="addRestaurantItem(${p.id}, '${p.name}', '${p.category}', '${p.unit}', ${p.sale_rate})">
                                            <div class="card-body p-2 d-flex flex-column justify-content-center align-items-center">
                                                ${p.image ? `<img src="${getProductImageUrl(p.image)}" class="img-fluid mb-2 rounded" style="max-height:60px; object-fit:cover;" alt="${p.name}">` : '<div class="mb-2 bg-light rounded d-flex align-items-center justify-content-center" style="width:100%; height:60px;"><i class="fa fa-coffee text-muted fs-4"></i></div>'}
                                                <h6 class="card-title text-truncate w-100 mb-1" style="font-size:0.8rem;" title="${p.name}">${p.name}</h6>
                                                <p class="card-text text-success fw-bold mb-0" style="font-size:0.85rem;">Rs${p.sale_rate}</p>
                                            </div>
                                        </div>
                                    </div>
                                    `).join('') || '<p class="text-muted small">No items found.</p>'}
                                </div>
                            </div>
                        </div>

                        <hr>
                        <h6 class="mt-3 text-secondary"><i class="fa fa-history me-2"></i>Recent Orders</h6>
                        ${renderTableControls('sale_recent')}
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle" style="font-size:0.85rem;">
                                <thead class="table-light"><tr><th>Time</th><th>Table</th><th>Items</th><th>Total</th><th>Status</th><th>Act</th></tr></thead>
                                <tbody>${salesResult.data.map(tx => {
                                    const itemsText = getItemQuantitySummary(getTransactionItems(tx));
                                    const timeStr = new Date(tx.date).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
                                    const isPaid = parseAmount(tx.remaining) <= 0;
                                    const statusBadge = isPaid ? '<span class="badge bg-success">Paid</span>' : '<span class="badge bg-warning text-dark">Due</span>';
                                    return `<tr>
                                        <td>${timeStr}</td>
                                        <td class="fw-bold">${tx.customer_name || 'Walk-in'}</td>
                                        <td title="${itemsText}" class="text-truncate" style="max-width: 100px;">${itemsText}</td>
                                        <td class="fw-bold text-success">Rs ${formatAmount(tx.total)}</td>
                                        <td>${statusBadge}</td>
                                        <td><button class="btn btn-outline-primary btn-sm px-2 py-0" onclick="printTransaction(${tx.id})" title="Print Receipt"><i class="fa-solid fa-print"></i></button></td>
                                    </tr>`;
                                }).join('') || '<tr><td colspan="6" class="text-center text-muted">No orders today</td></tr>'}</tbody>
                            </table>
                        </div>
                        ${buildPaginationHtml('sale_recent', salesResult.pagination, salesResult.data.length, 'orders')}
                    </div>
                </div>
            </div>
        </div>
    `;

    renderSaleCart();
    calcRemaining();
}

function addRestaurantItem(productId) {
    const product = getProduct(productId);
    if (!product) return;

    const existing = saleCart.find(item => String(item.product_id) === String(product.id));
    if (existing) {
        existing.quantity += 1;
        existing.total = existing.quantity * parseAmount(existing.rate);
    } else {
        saleCart.push(normalizeItem({
            product_id: product.id,
            product_name: product.name,
            category: product.category,
            quantity: 1,
            unit: product.unit,
            rate: product.sale_rate,
            total: product.sale_rate
        }));
    }

    renderSaleCart();
    updateSaleTotals();
}

function renderSaleCart() {
    const container = document.getElementById('saleCartArea');
    if (!container) return;

    if (!saleCart.length) {
        container.innerHTML = '<div class="alert alert-light border">No items in the cart yet.</div>';
        return;
    }

    if (isRestaurantPos()) {
        container.innerHTML = `
            <table class="table table-sm">
                <thead><tr><th>Item</th><th>Qty</th><th>Total</th><th>Action</th></tr></thead>
                <tbody>${saleCart.map((item, index) => `<tr><td>${item.product_name}</td><td><button class="btn btn-sm btn-light" onclick="decreaseSaleCartItem(${index})">-</button> <span class="mx-2">${formatAmount(item.quantity)}</span> <button class="btn btn-sm btn-light" onclick="increaseSaleCartItem(${index})">+</button></td><td>${formatAmount(item.total)}</td><td><button class="btn btn-primary btn-sm" onclick="removeSaleItem(${index})"><i class="fa-solid fa-trash"></i>Remove</button></td></tr>`).join('')}</tbody>
            </table>
        `;
        return;
    }

    container.innerHTML = `
        <table class="table table-sm">
            <thead><tr><th>Product</th><th>Qty</th><th>Unit</th><th>Rate</th><th>Total</th><th>Action</th></tr></thead>
            <tbody>${saleCart.map((item, index) => `<tr><td>${item.product_name}</td><td>${formatAmount(item.quantity)}</td><td>${item.unit}</td><td>${formatAmount(item.rate)}</td><td>${formatAmount(item.total)}</td><td><button class="btn btn-primary btn-sm" onclick="removeSaleItem(${index})"><i class="fa-solid fa-trash"></i>Remove</button></td></tr>`).join('')}</tbody>
        </table>
    `;
}

function renderAdvanceCart() {
    const container = document.getElementById('advanceCartArea');
    if (!container) return;

    if (!advanceCart.length) {
        container.innerHTML = '<div class="alert alert-light border">No items in the cart yet.</div>';
        return;
    }

    container.innerHTML = `
        <table class="table table-sm">
            <thead><tr><th>Product</th><th>Qty</th><th>Unit</th><th>Rate</th><th>Total</th><th>Action</th></tr></thead>
            <tbody>${advanceCart.map((item, index) => `<tr><td>${item.product_name}</td><td>${formatAmount(item.quantity)}</td><td>${item.unit}</td><td>${formatAmount(item.rate)}</td><td>${formatAmount(item.total)}</td><td><button class="btn btn-primary btn-sm" onclick="removeAdvanceItem(${index})"><i class="fa-solid fa-trash"></i>Remove</button></td></tr>`).join('')}</tbody>
        </table>
    `;
}

function loadSaleProducts() {
    const category = document.getElementById('saleCategory')?.value;
    const select = document.getElementById('saleProduct');
    if (!select) return;

    const products = state.products.filter(product => product.category === category);
    select.innerHTML = products.map(product => `<option value="${product.id}" data-rate="${product.sale_rate}" data-unit="${product.unit}" data-barcode="${product.barcode || ''}">${product.name}</option>`).join('');
    updateSaleProductDetails();
}

function updateSaleProductDetails() {
    const select = document.getElementById('saleProduct');
    const option = select?.selectedOptions?.[0];
    if (!option) {
        document.getElementById('saleRate').value = '';
        document.getElementById('saleUnit').value = '';
        document.getElementById('saleLineTotal').value = '';
        return;
    }

    document.getElementById('saleRate').value = option.dataset.rate || '';
    document.getElementById('saleUnit').value = option.dataset.unit || '';
    calcSaleLineTotal();
}

function handleSaleBarcodeScan(event) {
    if (event.key !== 'Enter') return;
    event.preventDefault();

    const barcodeField = document.getElementById('saleBarcode');
    const product = getProductByBarcode(barcodeField?.value);
    if (!product) {
        alert('No product found for this barcode.');
        return;
    }

    document.getElementById('saleCategory').value = product.category;
    loadSaleProducts();
    document.getElementById('saleProduct').value = product.id;
    updateSaleProductDetails();
    document.getElementById('saleQty').value = parseAmount(document.getElementById('saleQty').value) || 1;
    calcSaleLineTotal();
    barcodeField.value = '';
}

function calcSaleLineTotal() {
    const quantity = parseAmount(document.getElementById('saleQty')?.value);
    const rate = parseAmount(document.getElementById('saleRate')?.value);
    const total = quantity * rate;
    const field = document.getElementById('saleLineTotal');
    if (field) field.value = total ? formatAmount(total) : '';
}

function addSaleItem() {
    const productId = document.getElementById('saleProduct').value;
    const product = getProduct(productId);
    const quantity = parseAmount(document.getElementById('saleQty').value);
    const unit = document.getElementById('saleUnit').value;
    const rate = parseAmount(document.getElementById('saleRate').value);

    if (!product || quantity <= 0 || rate <= 0) {
        alert('Select a product and enter a valid quantity and rate.');
        return;
    }

    saleCart.push(normalizeItem({
        product_id: product.id,
        product_name: product.name,
        category: product.category,
        quantity,
        unit,
        rate,
        total: quantity * rate
    }));

    document.getElementById('saleQty').value = '';
    calcSaleLineTotal();
    renderSaleCart();
    updateSaleTotals();
    if (usesScanFirstProductFlow()) {
        document.getElementById('saleBarcode')?.focus();
    }
}

function removeSaleItem(index) {
    saleCart.splice(index, 1);
    renderSaleCart();
    updateSaleTotals();
}

function updateSaleTotals() {
    const total = saleCart.reduce((sum, item) => sum + parseAmount(item.total), 0);
    const totalField = document.getElementById('saleTotal');
    if (totalField) totalField.value = formatAmount(total);
    calcRemaining();
}

function calcRemaining() {
    const total = parseAmount(document.getElementById('saleTotal')?.value);
    const paid = parseAmount(document.getElementById('saleReceived')?.value);
    const remaining = total - paid;
    const field = document.getElementById('saleRemaining');
    if (field) field.value = formatAmount(remaining);
}

function loadAdvProducts() {
    const category = document.getElementById('advCategory')?.value;
    const select = document.getElementById('advProduct');
    if (!select) return;

    const products = state.products.filter(product => product.category === category);
    select.innerHTML = products.map(product => `<option value="${product.id}" data-rate="${product.cost_rate}" data-unit="${product.unit}">${product.name}</option>`).join('');
    updateAdvProductDetails();
}

function updateAdvProductDetails() {
    const select = document.getElementById('advProduct');
    const option = select?.selectedOptions?.[0];
    if (!option) {
        document.getElementById('advRate').value = '';
        document.getElementById('advUnit').value = '';
        document.getElementById('advLineTotal').value = '';
        return;
    }

    document.getElementById('advRate').value = option.dataset.rate || '';
    document.getElementById('advUnit').value = option.dataset.unit || '';
    calcAdvLineTotal();
}

function calcAdvLineTotal() {
    const quantity = parseAmount(document.getElementById('advQty')?.value);
    const rate = parseAmount(document.getElementById('advRate')?.value);
    const total = quantity * rate;
    const field = document.getElementById('advLineTotal');
    if (field) field.value = total ? formatAmount(total) : '';
}

function addAdvanceItem() {
    const productId = document.getElementById('advProduct').value;
    const product = getProduct(productId);
    const quantity = parseAmount(document.getElementById('advQty').value);
    const unit = document.getElementById('advUnit').value;
    const rate = parseAmount(document.getElementById('advRate').value);

    if (!product || quantity <= 0 || rate <= 0) {
        alert('Select a product and enter a valid quantity and rate.');
        return;
    }

    advanceCart.push(normalizeItem({
        product_id: product.id,
        product_name: product.name,
        category: product.category,
        quantity,
        unit,
        rate,
        total: quantity * rate
    }));

    document.getElementById('advQty').value = '';
    calcAdvLineTotal();
    renderAdvanceCart();
    updateAdvanceTotals();
}

function increaseSaleCartItem(index) {
    const item = saleCart[index];
    if (!item) return;
    item.quantity += 1;
    item.total = parseAmount(item.quantity) * parseAmount(item.rate);
    renderSaleCart();
    updateSaleTotals();
}

function decreaseSaleCartItem(index) {
    const item = saleCart[index];
    if (!item) return;
    item.quantity = Math.max(1, parseAmount(item.quantity) - 1);
    item.total = parseAmount(item.quantity) * parseAmount(item.rate);
    renderSaleCart();
    updateSaleTotals();
}

function removeAdvanceItem(index) {
    advanceCart.splice(index, 1);
    renderAdvanceCart();
    updateAdvanceTotals();
}

function updateAdvanceTotals() {
    const total = advanceCart.reduce((sum, item) => sum + parseAmount(item.total), 0);
    const paid = parseAmount(document.getElementById('advAmount')?.value);
    const remaining = total - paid;
    const totalField = document.getElementById('advCartTotal');
    const remainingField = document.getElementById('advRemaining');
    if (totalField) totalField.value = formatAmount(total);
    if (remainingField) remainingField.value = formatAmount(remaining);
}

async function saveSale() {
    if (!saleCart.length) {
        alert('Add at least one product to the cart.');
        return;
    }

    const payload = {
        type: 'sale',
        customer_name: document.getElementById('saleCustomer').value,
        customer_mobile: document.getElementById('saleMobile').value,
        items: saleCart,
        total: parseAmount(document.getElementById('saleTotal').value),
        paid: parseAmount(document.getElementById('saleReceived').value),
        remaining: parseAmount(document.getElementById('saleRemaining').value),
        pre_booking: document.getElementById('salePreBooking').checked ? 1 : 0,
        delivery_date: document.getElementById('salePreBooking').checked ? document.getElementById('saleDeliveryDate').value : null
    };

    await fetch(apiUrl + '/transactions', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });

    saleCart = [];
    await loadData();
    renderSale('sale');
}

async function saveAdvancePurchase() {
    if (!advanceCart.length) {
        alert('Add at least one product to the cart.');
        return;
    }

    const companyId = document.getElementById('advCompany').value;
    if (!companyId) {
        alert('Select a supplier first.');
        return;
    }

    const payload = {
        type: 'advance_purchase',
        company_id: companyId,
        items: advanceCart,
        paid: parseAmount(document.getElementById('advAmount').value),
        total: parseAmount(document.getElementById('advCartTotal').value),
        remaining: parseAmount(document.getElementById('advRemaining').value),
        delivery_date: document.getElementById('advDelivery').value || null
    };

    await fetch(apiUrl + '/transactions', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });

    advanceCart = [];
    await loadData();
    renderSale('purchase');
}

function buildReceiptData(type, source) {
    if (type === 'sale') {
        return {
            title: 'Sale Receipt',
            partyLabel: 'Customer',
            partyName: source.customer || 'Walk-in Customer',
            items: source.items || [],
            total: parseAmount(source.total),
            paid: parseAmount(source.paid),
            remaining: parseAmount(source.remaining),
            footer: 'Thank you for your business!'
        };
    }

    return {
        title: 'Advance Purchase Receipt',
        partyLabel: 'Supplier',
        partyName: source.supplier || 'N/A',
        items: source.items || [],
        total: parseAmount(source.total),
        paid: parseAmount(source.paid),
        remaining: parseAmount(source.remaining),
        delivery: source.delivery || 'N/A',
        footer: 'Thank you!'
    };
}

function printHtml(html) {
    const printWindow = window.open('', '_blank');
    printWindow.document.write(html);
    printWindow.document.close();
    printWindow.print();
}

function printSale(type) {
    if (type === 'sale') {
        if (!saleCart.length) {
            alert('Add items to the sale cart first.');
            return;
        }

        const data = buildReceiptData('sale', {
            customer: document.getElementById('saleCustomer').value,
            items: saleCart,
            total: document.getElementById('saleTotal').value,
            paid: document.getElementById('saleReceived').value,
            remaining: document.getElementById('saleRemaining').value
        });

        printHtml(generateReceiptHTML(data, 'sale'));
        return;
    }

    if (!advanceCart.length) {
        alert('Add items to the advance purchase cart first.');
        return;
    }

    const data = buildReceiptData('purchase', {
        supplier: getCompany(document.getElementById('advCompany').value)?.name || '',
        items: advanceCart,
        total: document.getElementById('advCartTotal').value,
        paid: document.getElementById('advAmount').value,
        remaining: document.getElementById('advRemaining').value,
        delivery: document.getElementById('advDelivery').value || 'N/A'
    });

    printHtml(generateReceiptHTML(data, 'purchase'));
}

function generateReceiptHTML(data, type, date = null) {
const receiptDate = formatSiteDate(date ? date : new Date());
    const deliveryLine = type === 'purchase' ? `<p>Expected Delivery Date: ${data.delivery}</p>` : '';

    return `
    <html>
    <head>
        <title>${data.title}</title>
        <style>
            body { font-family: 'Courier New', monospace; font-size: 12px; margin: 20px; }
            .center { text-align: center; }
            table { width: 100%; border-collapse: collapse; margin-top: 10px; }
            th, td { border: 1px solid #000; padding: 5px; text-align: left; }
            .total { font-weight: bold; }
            .receipt-logo { max-height: 70px; max-width: 180px; margin-bottom: 8px; object-fit: contain; }
        </style>
    </head>
    <body>
        ${renderReceiptBranding(data.title, receiptDate)}
        <p>${data.partyLabel}: ${data.partyName}</p>
        <table>
            <tr><th>Product</th><th>Qty</th><th>Unit</th><th>Rate</th><th>Total</th></tr>
            ${getItemsTableRows(data.items)}
        </table>
        <p class="total">Total: Rs ${formatAmount(data.total)}</p>
        <p>Paid: Rs ${formatAmount(data.paid)}</p>
        <p>Remaining: Rs ${formatAmount(data.remaining)}</p>
        ${deliveryLine}
        <div class="center"><p>${data.footer}</p></div>
    </body>
    </html>
    `;
}

async function showEntityHistory(type, id) {
    // Use the paginated API (with large perPage) so we get:
    // - customer_id / company_id filtering
    // - the dynamically-computed remaining subquery
    const filter = type === 'customer' ? `customer_id=${id}` : `company_id=${id}`;
    const resp = await fetch(
        `${apiUrl}/transactions?${filter}&paginate=1&perPage=500`,
        { headers: { 'Accept': 'application/json' } }
    );
    const result = await resp.json();
    const transactions = result.data || [];

    const entity = type === 'customer' ? getCustomer(id) : getCompany(id);
    const entityName = entity?.name || (type === 'customer' ? `Customer #${id}` : `Supplier #${id}`);
    const title = type === 'customer' ? 'Customer Transaction History' : 'Supplier Transaction History';

    let totalPurchases = 0;
    let totalPaid = 0;

    const rows = transactions.map(tx => {
        const isOriginal = ['sale', 'purchase', 'advance_purchase'].includes(tx.type);
        if (isOriginal) totalPurchases += parseAmount(tx.total);
        totalPaid += parseAmount(tx.paid);

        return `
            <tr>
                <td>${formatSiteDate(tx.date)}</td>
                <td>${(tx.type || '').replace(/_/g, ' ').toUpperCase()}</td>
                <td>${getItemNames(getTransactionItems(tx))}</td>
                <td>${formatAmount(tx.total)}</td>
                <td>${formatAmount(tx.paid)}</td>
                <td>${formatAmount(tx.remaining)}</td>
            </tr>
        `;
    }).join('');

    const content = `
        <div class="mb-3">
            <p><strong>Name:</strong> ${entityName}</p>
            <p><strong>Generated:</strong> ${new Date().toLocaleString()}</p>
        </div>
        <table class="table table-bordered table-sm">
            <thead>
                <tr class="table-dark">
                    <th>Date</th>
                    <th>Type</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Paid</th>
                    <th>Balance</th>
                </tr>
            </thead>
            <tbody>${rows || '<tr><td colspan="6" class="text-center">No transactions found</td></tr>'}</tbody>
        </table>
        <div class="row mt-3">
            <div class="col-md-6 offset-md-6 text-end">
                <p class="mb-1"><strong>Total ${type === 'customer' ? 'Sales' : 'Purchases'}:</strong> Rs ${formatAmount(totalPurchases)}</p>
                <p class="mb-1"><strong>Total Paid:</strong> Rs ${formatAmount(totalPaid)}</p>
                <p class="mb-0 text-danger h5"><strong>Outstanding Balance:</strong> Rs ${formatAmount(totalPurchases - totalPaid)}</p>
            </div>
        </div>
    `;

    document.getElementById('historyTableArea').innerHTML = content;
    document.getElementById('historyModalLabel').innerText = title;

    document.getElementById('printHistoryBtn').onclick = () => {
        printEntityHistory(type, id, transactions, entityName, title, totalPurchases, totalPaid);
    };

    const modal = new bootstrap.Modal(document.getElementById('historyModal'));
    modal.show();
}

function printEntityHistory(type, id, transactions, entityName, title, totalPurchases, totalPaid) {
    const rows = transactions.map(tx => `
        <tr>
            <td>${formatSiteDate(tx.date)}</td>
            <td>${(tx.type || '').replace('_', ' ').toUpperCase()}</td>
            <td>${getItemNames(getTransactionItems(tx))}</td>
            <td>${formatAmount(tx.total)}</td>
            <td>${formatAmount(tx.paid)}</td>
            <td>${formatAmount(tx.remaining)}</td>
        </tr>
    `).join('');

    const html = `
    <html>
    <head>
        <title>${title}</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; font-size: 12px; }
            h2, p { margin: 0 0 10px; }
            table { width: 100%; border-collapse: collapse; margin-top: 12px; }
            th, td { border: 1px solid #000; padding: 6px; text-align: left; }
            .totals { margin-top: 20px; font-weight: bold; text-align: right; }
            .center { text-align: center; }
            .receipt-logo { max-height: 70px; max-width: 180px; margin-bottom: 8px; object-fit: contain; }
        </style>
    </head>
    <body>
${renderReceiptBranding(title, formatSiteDate(new Date()), [
            `Name: ${entityName}`,
            `Printed: ${new Date().toLocaleString()}`
        ])}
        <table>
            <thead><tr><th>Date</th><th>Type</th><th>Items</th><th>Total</th><th>Paid</th><th>Balance</th></tr></thead>
            <tbody>${rows || '<tr><td colspan="6">No transactions found</td></tr>'}</tbody>
        </table>
        <div class="totals">
            <p>Total ${type === 'customer' ? 'Sales' : 'Purchases'}: Rs ${formatAmount(totalPurchases)}</p>
            <p>Total Paid: Rs ${formatAmount(totalPaid)}</p>
            <p>Outstanding Balance: Rs ${formatAmount(totalPurchases - totalPaid)}</p>
        </div>
    </body>
    </html>
    `;

    printHtml(html);
}

function printTransaction(id) {
    const tx = state.transactions.find(transaction => transaction.id == id);
    if (!tx) return;

    const originalTx = tx.prev_transaction_id
        ? state.transactions.find(transaction => String(transaction.id) === String(tx.prev_transaction_id))
        : null;
    const items = getTransactionItems(tx).length ? getTransactionItems(tx) : getTransactionItems(originalTx || {});
    if (tx.type === 'sale') {
        printHtml(generateReceiptHTML(buildReceiptData('sale', {
            customer: getCustomer(tx.customer_id)?.name || 'N/A',
            items,
            total: tx.total,
            paid: tx.paid,
            remaining: tx.remaining
        }), 'sale', tx.date));
    }

    if (tx.type === 'purchase' || tx.type === 'advance_purchase') {
        printHtml(generateReceiptHTML(buildReceiptData('purchase', {
            supplier: getCompany(tx.company_id)?.name || 'N/A',
            items,
            total: tx.total,
            paid: tx.paid,
            remaining: tx.remaining,
            delivery: tx.delivery_date || 'N/A'
        }), 'purchase', tx.date));
    }

    if (tx.type === 'payment_received') {
        printHtml(generatePaymentReceiptHTML({
            customer: getCustomer(tx.customer_id)?.name || 'N/A',
            items,
            total: tx.total,
            paid: tx.paid,
            remaining: tx.remaining
        }, tx.date));
    }

    if (tx.type === 'advance_payment') {
        printHtml(generatePurchasePaymentReceiptHTML({
            supplier: getCompany(tx.company_id)?.name || 'N/A',
            items,
            total: tx.total,
            paid: tx.paid,
            remaining: tx.remaining
        }, tx.date));
    }
}


async function renderTransactions() {
    const result = await fetchServerPage('/transactions', 'transactions');

    document.getElementById('posContent').innerHTML = `
        ${renderTableControls('transactions')}
        <table id="transactionsTable" class="table table-sm">
            <thead><tr><th style="cursor:pointer" onclick="handleSort('transactions', 'date')">Date ${getSortIcon('transactions', 'date')}</th><th>Customer/Supplier</th><th style="cursor:pointer" onclick="handleSort('transactions', 'type')">Type ${getSortIcon('transactions', 'type')}</th><th>Items</th><th style="cursor:pointer" onclick="handleSort('transactions', 'quantity')">Qty ${getSortIcon('transactions', 'quantity')}</th><th style="cursor:pointer" onclick="handleSort('transactions', 'total')">Total ${getSortIcon('transactions', 'total')}</th><th style="cursor:pointer" onclick="handleSort('transactions', 'paid')">Paid ${getSortIcon('transactions', 'paid')}</th><th style="cursor:pointer" onclick="handleSort('transactions', 'remaining')">Remaining ${getSortIcon('transactions', 'remaining')}</th><th>Action</th></tr></thead>
            <tbody>${result.data.map(tx => {
                const isSale = tx.type === 'sale';
                const party = isSale ? (tx.customer_name || 'Walk-in') : (tx.company_name || 'N/A');
                const deliveryInfo = tx.pre_booking ? `<small class="text-info">Booking: ${tx.delivery_date || 'N/A'}</small>` : '';
                return `<tr><td>${formatSiteDate(tx.date)}</td><td>${party}<br>${deliveryInfo}</td><td>${(tx.type || '').replace('_', ' ').toUpperCase()}</td><td>${getItemNames(getTransactionItems(tx))}</td><td>${formatAmount(tx.quantity)}</td><td>${formatAmount(tx.total)}</td><td>${formatAmount(tx.paid)}</td><td>${formatAmount(tx.remaining)}</td><td><button class="btn btn-primary btn-sm" onclick="printTransaction(${tx.id})"><i class="fa-solid fa-print"></i></button> <button class="btn btn-primary btn-sm" onclick="deleteTransaction(${tx.id})"><i class="fa-solid fa-trash"></i></button></td></tr>`;
            }).join('') || '<tr><td colspan="9">No transactions found</td></tr>'}</tbody>
        </table>
        ${buildPaginationHtml('transactions', result.pagination, result.data.length, 'transactions')}
    `;
}

async function renderPendingPayments() {
    const result = await fetchServerPage('/transactions?type=sale&remaining_only=1', 'pending_payments');

    document.getElementById('posContent').innerHTML = `
        <h5>Pending Payments</h5>
        ${renderTableControls('pending_payments')}
        <table class="table table-sm">
            <thead><tr><th style="cursor:pointer" onclick="handleSort('pending_payments', 'date')">Date ${getSortIcon('pending_payments', 'date')}</th><th style="cursor:pointer" onclick="handleSort('pending_payments', 'customer_name')">Customer ${getSortIcon('pending_payments', 'customer_name')}</th><th style="cursor:pointer" onclick="handleSort('pending_payments', 'customer_mobile')">Mobile ${getSortIcon('pending_payments', 'customer_mobile')}</th><th>Items</th><th style="cursor:pointer" onclick="handleSort('pending_payments', 'total')">Total ${getSortIcon('pending_payments', 'total')}</th><th style="cursor:pointer" onclick="handleSort('pending_payments', 'paid')">Paid ${getSortIcon('pending_payments', 'paid')}</th><th style="cursor:pointer" onclick="handleSort('pending_payments', 'remaining')">Remaining ${getSortIcon('pending_payments', 'remaining')}</th><th>Actions</th></tr></thead>
            <tbody>${result.data.map(tx => {
                const payButton = parseAmount(tx.remaining) > 0
                    ? `<button class="btn btn-sm btn-success" onclick="openReceivePaymentForm(${tx.id})">Receive</button>`
                    : `<button class="btn btn-sm btn-secondary" disabled>Paid</button>`;
                return `<tr><td>${formatSiteDate(tx.date)}</td><td>${tx.customer_name || 'N/A'}</td><td>${tx.customer_mobile || 'N/A'}</td><td>${getItemNames(getTransactionItems(tx))}</td><td>${formatAmount(tx.total)}</td><td>${formatAmount(tx.paid)}</td><td>${formatAmount(tx.remaining)}</td><td>${payButton} <button class="btn btn-primary btn-sm" onclick="printTransaction(${tx.id})"><i class="fa-solid fa-print"></i>Print</button><button class="btn btn-sm btn-success" onclick="openPendingPaymentWhatsapp(${tx.id})"><i class="fa-brands fa-whatsapp"></i>WhatsApp</button></td></tr>`;
            }).join('') || '<tr><td colspan="8">No pending payments</td></tr>'}</tbody>
        </table>
        ${buildPaginationHtml('pending_payments', result.pagination, result.data.length, 'records')}
        <div id="receivePaymentModal" style="display:none; position:fixed; top:50%; left:50%; transform:translate(-50%,-50%); background:white; border:2px solid #333; padding:20px; z-index:1000; min-width:400px; box-shadow: 0 0 10px rgba(0,0,0,0.5);">
            <div style="position:absolute; top:10px; right:10px; cursor:pointer; font-size:20px;" onclick="closeReceivePaymentForm()">&times;</div>
            <h4>Receive Payment</h4>
            <div class="form-group mb-3"><label>Transaction ID:</label><input type="text" class="form-control" id="rpTxId" readonly></div>
            <div class="form-group mb-3"><label>Customer:</label><input type="text" class="form-control" id="rpCustomer" readonly></div>
            <div class="form-group mb-3"><label>Remaining Amount:</label><input type="number" class="form-control" id="rpRemaining" readonly step="0.01"></div>
            <div class="form-group mb-3"><label>Amount to Receive:</label><input type="number" class="form-control" id="rpAmount" placeholder="Enter amount" step="0.01" required></div>
            <button class="btn btn-success" onclick="savePaymentReceipt()"><i class="fa-solid fa-floppy-disk"></i>Save & Print</button>
            <button class="btn btn-secondary" onclick="closeReceivePaymentForm()">Cancel</button>
        </div>
        <div id="receivePaymentOverlay" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); z-index:999;" onclick="closeReceivePaymentForm()"></div>
    `;
}

function openPendingPaymentWhatsapp(txId) {
    const tx = state.transactions.find(transaction => transaction.id == txId);
    if (!tx) return;

    const customer = getCustomer(tx.customer_id);
    const mobile = normalizeWhatsappNumber(customer?.mobile || '');
    if (!mobile) {
        alert('Customer mobile number is missing or invalid.');
        return;
    }

    const customerName = customer?.name || 'Customer';
    const remaining = formatAmount(tx.remaining);
    const total = formatAmount(tx.total);
    const message = `Assalam o Alaikum ${customerName}, this is a reminder from ${posType === 'restaurant' ? 'our restaurant' : 'our POS'}. Your pending amount is Rs ${remaining} against invoice total Rs ${total}. Please clear the balance at your earliest convenience.`;
    const whatsappUrl = `https://web.whatsapp.com/send?phone=${encodeURIComponent(mobile)}&text=${encodeURIComponent(message)}`;
    window.open(whatsappUrl, '_blank', 'noopener');
}

async function renderPendingPurchases() {
    const pendingPurchasesPage = await fetchServerPage('/transactions?type=advance_purchase&remaining_only=1', 'pending_purchases');
    const paymentReceiptsPage = await fetchServerPage('/transactions?type=advance_payment', 'purchase_receipts');
    document.getElementById('posContent').innerHTML = `
        <h5>Pending Purchases</h5>
        ${renderTableControls('pending_purchases')}
        <table class="table table-sm">
            <thead><tr><th style="cursor:pointer" onclick="handleSort('pending_purchases', 'date')">Date ${getSortIcon('pending_purchases', 'date')}</th><th style="cursor:pointer" onclick="handleSort('pending_purchases', 'company_name')">Supplier ${getSortIcon('pending_purchases', 'company_name')}</th><th>Items</th><th style="cursor:pointer" onclick="handleSort('pending_purchases', 'total')">Total ${getSortIcon('pending_purchases', 'total')}</th><th style="cursor:pointer" onclick="handleSort('pending_purchases', 'paid')">Paid ${getSortIcon('pending_purchases', 'paid')}</th><th style="cursor:pointer" onclick="handleSort('pending_purchases', 'remaining')">Remaining ${getSortIcon('pending_purchases', 'remaining')}</th><th>Actions</th></tr></thead>
            <tbody>${pendingPurchasesPage.data.map(tx => {
                const companyName = tx.company_name || getCompany(tx.company_id)?.name;
                const payButton = parseAmount(tx.remaining) > 0
                    ? `<button class="btn btn-sm btn-success" onclick="openPurchasePaymentForm(${tx.id})">Pay</button>`
                    : `<button class="btn btn-sm btn-secondary" disabled>Paid</button>`;
                return `<tr><td>${formatSiteDate(tx.date)}</td><td>${companyName || 'N/A'}</td><td>${getItemNames(getTransactionItems(tx))}</td><td>${formatAmount(tx.total)}</td><td>${formatAmount(tx.paid)}</td><td>${formatAmount(tx.remaining)}</td><td>${payButton} <button class="btn btn-primary btn-sm" onclick="printTransaction(${tx.id})"><i class="fa-solid fa-print"></i>Print</button></td></tr>`;
            }).join('') || '<tr><td colspan="7">No pending purchases</td></tr>'}</tbody>
        </table>
        ${buildPaginationHtml('pending_purchases', pendingPurchasesPage.pagination, pendingPurchasesPage.data.length, 'records')}
        <h5 class="mt-4">Purchase Payment Receipts</h5>
        ${renderTableControls('purchase_receipts')}
        <table class="table table-sm">
            <thead><tr><th style="cursor:pointer" onclick="handleSort('purchase_receipts', 'date')">Date ${getSortIcon('purchase_receipts', 'date')}</th><th style="cursor:pointer" onclick="handleSort('purchase_receipts', 'company_name')">Supplier ${getSortIcon('purchase_receipts', 'company_name')}</th><th>Items</th><th style="cursor:pointer" onclick="handleSort('purchase_receipts', 'paid')">Paid ${getSortIcon('purchase_receipts', 'paid')}</th><th style="cursor:pointer" onclick="handleSort('purchase_receipts', 'remaining')">Remaining ${getSortIcon('purchase_receipts', 'remaining')}</th><th>Action</th></tr></thead>
            <tbody>${paymentReceiptsPage.data.map(tx => `<tr><td>${formatSiteDate(tx.date)}</td><td>${tx.company_name || getCompany(tx.company_id)?.name || 'N/A'}</td><td>${getItemNames(getTransactionItems(tx))}</td><td>${formatAmount(tx.paid)}</td><td>${formatAmount(tx.remaining)}</td><td><button class="btn btn-primary btn-sm" onclick="printTransaction(${tx.id})"><i class="fa-solid fa-print"></i>Print Receipt</button></td></tr>`).join('') || '<tr><td colspan="6">No purchase payment receipts yet</td></tr>'}</tbody>
        </table>
        ${buildPaginationHtml('purchase_receipts', paymentReceiptsPage.pagination, paymentReceiptsPage.data.length, 'receipts')}
        <div id="receivePurchaseModal" style="display:none; position:fixed; top:50%; left:50%; transform:translate(-50%,-50%); background:white; border:2px solid #333; padding:20px; z-index:1000; min-width:400px; box-shadow: 0 0 10px rgba(0,0,0,0.5);">
            <div style="position:absolute; top:10px; right:10px; cursor:pointer; font-size:20px;" onclick="closePurchasePaymentForm()">&times;</div>
            <h4>Receive Purchase Payment</h4>
            <div class="form-group mb-3"><label>Transaction ID:</label><input type="text" class="form-control" id="ppTxId" readonly></div>
            <div class="form-group mb-3"><label>Supplier:</label><input type="text" class="form-control" id="ppCompany" readonly></div>
            <div class="form-group mb-3"><label>Remaining Amount:</label><input type="number" class="form-control" id="ppRemaining" readonly step="0.01"></div>
            <div class="form-group mb-3"><label>Amount to Pay:</label><input type="number" class="form-control" id="ppAmount" placeholder="Enter amount" step="0.01" required></div>
            <button class="btn btn-success" onclick="savePurchasePaymentReceipt()"><i class="fa-solid fa-floppy-disk"></i>Save & Print</button>
            <button class="btn btn-secondary" onclick="closePurchasePaymentForm()">Cancel</button>
        </div>
        <div id="receivePurchaseOverlay" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); z-index:999;" onclick="closePurchasePaymentForm()"></div>
    `;
}

function openReceivePaymentForm(txId) {
    const tx = state.transactions.find(transaction => transaction.id == txId);
    if (!tx) return;

    document.getElementById('rpTxId').value = tx.id;
    document.getElementById('rpCustomer').value = getCustomer(tx.customer_id)?.name || 'N/A';
    document.getElementById('rpRemaining').value = formatAmount(tx.remaining);
    document.getElementById('rpAmount').value = '';
    document.getElementById('receivePaymentModal').style.display = 'block';
    document.getElementById('receivePaymentOverlay').style.display = 'block';
}

function closeReceivePaymentForm() {
    document.getElementById('receivePaymentModal').style.display = 'none';
    document.getElementById('receivePaymentOverlay').style.display = 'none';
}

function openPurchasePaymentForm(txId) {
    const tx = state.transactions.find(transaction => transaction.id == txId);
    if (!tx) return;

    document.getElementById('ppTxId').value = tx.id;
    document.getElementById('ppCompany').value = getCompany(tx.company_id)?.name || 'N/A';
    document.getElementById('ppRemaining').value = formatAmount(tx.remaining);
    document.getElementById('ppAmount').value = '';
    document.getElementById('receivePurchaseModal').style.display = 'block';
    document.getElementById('receivePurchaseOverlay').style.display = 'block';
}

function closePurchasePaymentForm() {
    document.getElementById('receivePurchaseModal').style.display = 'none';
    document.getElementById('receivePurchaseOverlay').style.display = 'none';
}

async function savePaymentReceipt() {
    const txId = parseInt(document.getElementById('rpTxId').value, 10);
    const amount = parseAmount(document.getElementById('rpAmount').value);
    const tx = state.transactions.find(transaction => String(transaction.id) === String(txId));

    if (!tx) {
        alert('Transaction not found. Please reopen the receive payment form.');
        return;
    }

    if (amount <= 0) {
        alert('Please enter a valid amount.');
        return;
    }

    if (amount > parseAmount(tx.remaining)) {
        alert('Amount cannot be greater than remaining balance');
        return;
    }

    await fetch(apiUrl + '/transactions', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            type: 'payment_received',
            transaction_id: txId,
            paid: amount
        })
    });

    const items = getTransactionItems(tx);
    const newRemaining = parseAmount(tx.remaining) - amount;

    await loadData();
    printHtml(generatePaymentReceiptHTML({
        customer: getCustomer(tx.customer_id)?.name || 'N/A',
        items,
        total: tx.total,
        paid: amount,
        remaining: newRemaining
    }));

    closeReceivePaymentForm();
    renderPendingPayments();
}

async function savePurchasePaymentReceipt() {
    const txId = parseInt(document.getElementById('ppTxId').value, 10);
    const amount = parseAmount(document.getElementById('ppAmount').value);
    const tx = state.transactions.find(transaction => String(transaction.id) === String(txId));

    if (!tx) {
        alert('Transaction not found. Please reopen the purchase payment form.');
        return;
    }

    if (amount <= 0) {
        alert('Please enter a valid amount.');
        return;
    }

    if (amount > parseAmount(tx.remaining)) {
        alert('Amount cannot be greater than remaining balance');
        return;
    }

    await fetch(apiUrl + '/transactions', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            type: 'advance_payment',
            transaction_id: txId,
            paid: amount
        })
    });

    const items = getTransactionItems(tx);
    const newRemaining = parseAmount(tx.remaining) - amount;

    await loadData();
    printHtml(generatePurchasePaymentReceiptHTML({
        supplier: getCompany(tx.company_id)?.name || 'N/A',
        items,
        total: tx.total,
        paid: amount,
        remaining: newRemaining
    }));

    closePurchasePaymentForm();
    renderPendingPurchases();
}

function generatePaymentReceiptHTML(data, date = null) {
const receiptDate = formatSiteDate(date ? date : new Date());
    return `
    <html>
    <head>
        <title>Payment Receipt</title>
        <style>
            body { font-family: 'Courier New', monospace; font-size: 12px; margin: 20px; }
            .center { text-align: center; }
            table { width: 100%; border-collapse: collapse; margin-top: 10px; }
            th, td { border: 1px solid #000; padding: 5px; text-align: left; }
            .total { font-weight: bold; }
            .receipt-logo { max-height: 70px; max-width: 180px; margin-bottom: 8px; object-fit: contain; }
        </style>
    </head>
    <body>
        ${renderReceiptBranding('Payment Receipt', receiptDate)}
        <p>Customer: ${data.customer}</p>
        <table>
            <tr><th>Product</th><th>Qty</th><th>Unit</th><th>Rate</th><th>Total</th></tr>
            ${getItemsTableRows(data.items)}
        </table>
        <p class="total">Original Total: Rs ${formatAmount(data.total)}</p>
        <p class="total">Amount Paid Today: Rs ${formatAmount(data.paid)}</p>
        <p class="total">Remaining Balance: Rs ${formatAmount(data.remaining)}</p>
        <div class="center"><p>Thank you for your payment!</p></div>
    </body>
    </html>
    `;
}

function generatePurchasePaymentReceiptHTML(data, date = null) {
const receiptDate = formatSiteDate(date ? date : new Date());
    return `
    <html>
    <head>
        <title>Purchase Payment Receipt</title>
        <style>
            body { font-family: 'Courier New', monospace; font-size: 12px; margin: 20px; }
            .center { text-align: center; }
            table { width: 100%; border-collapse: collapse; margin-top: 10px; }
            th, td { border: 1px solid #000; padding: 5px; text-align: left; }
            .total { font-weight: bold; }
            .receipt-logo { max-height: 70px; max-width: 180px; margin-bottom: 8px; object-fit: contain; }
        </style>
    </head>
    <body>
        ${renderReceiptBranding('Purchase Payment Receipt', receiptDate)}
        <p>Supplier: ${data.supplier}</p>
        <table>
            <tr><th>Product</th><th>Qty</th><th>Unit</th><th>Rate</th><th>Total</th></tr>
            ${getItemsTableRows(data.items)}
        </table>
        <p class="total">Original Total: Rs ${formatAmount(data.total)}</p>
        <p class="total">Amount Paid Today: Rs ${formatAmount(data.paid)}</p>
        <p class="total">Remaining Balance: Rs ${formatAmount(data.remaining)}</p>
        <div class="center"><p>Thank you!</p></div>
    </body>
    </html>
    `;
}

function renderReports() {
    document.getElementById('posContent').innerHTML = `
        <div class="mb-3 d-flex justify-content-between align-items-center">
            <div class="btn-group">
                <button class="btn btn-sm btn-outline-secondary ${currentReportPeriod === 'today' ? 'active' : ''}" onclick="loadReport('today')">Today</button>
                <button class="btn btn-sm btn-outline-secondary ${currentReportPeriod === 'week' ? 'active' : ''}" onclick="loadReport('week')">Week</button>
                <button class="btn btn-sm btn-outline-secondary ${currentReportPeriod === 'month' ? 'active' : ''}" onclick="loadReport('month')">Month</button>
                <button class="btn btn-sm btn-outline-secondary ${currentReportPeriod === 'year' ? 'active' : ''}" onclick="loadReport('year')">Year</button>
            </div>
            <div class="small text-muted">Current Period: <span class="text-capitalize">${currentReportPeriod}</span></div>
        </div>
        <div class="card mb-3">
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="small text-muted">Filter by Customer (Search & Select)</label>
                        <input type="text" class="form-control form-control-sm mb-1" placeholder="Type to search customer..." oninput="filterReportSelect(this, 'reportCustomer')">
                        <select class="form-control form-control-sm" id="reportCustomer" onchange="loadReport(currentReportPeriod)">
                            <option value="">All Customers</option>
                            ${state.customers.map(c => `<option value="${c.id}">${c.name}</option>`).join('')}
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="small text-muted">Filter by Supplier (Search & Select)</label>
                        <input type="text" class="form-control form-control-sm mb-1" placeholder="Type to search supplier..." oninput="filterReportSelect(this, 'reportSupplier')">
                        <select class="form-control form-control-sm" id="reportSupplier" onchange="loadReport(currentReportPeriod)">
                            <option value="">All Suppliers</option>
                            ${state.companies.map(c => `<option value="${c.id}">${c.name}</option>`).join('')}
                        </select>
                    </div>
                </div>
            </div>
        </div>
        <div id="reportArea" class="mt-3"></div>
    `;

    if (currentReportData) {
        renderReportArea();
        return;
    }

    loadReport(currentReportPeriod);
}

function filterReportSelect(input, selectId) {
    const term = input.value.toLowerCase();
    const select = document.getElementById(selectId);
    const options = select.options;
    for (let i = 0; i < options.length; i++) {
        if (i === 0) continue; // Skip "All" option
        const text = options[i].text.toLowerCase();
        options[i].style.display = text.includes(term) ? '' : 'none';
    }
}

async function loadReport(period) {
    currentReportPeriod = period;
    const customerId = document.getElementById('reportCustomer')?.value || '';
    const companyId = document.getElementById('reportSupplier')?.value || '';
    
    let url = `${apiUrl}/report/${period}?api=1`;
    if (customerId) url += `&customer_id=${customerId}`;
    if (companyId) url += `&company_id=${companyId}`;
    
    const data = await fetch(url, { headers: { 'Accept': 'application/json' } }).then(response => response.json());
    const salesRows = buildGroupedRows(data.sale || [], 'sale');
    const purchaseRows = buildGroupedRows(data.purchase || [], 'purchase');
    const totalSales = (data.sale || []).reduce((carry, item) => carry + parseAmount(item.total), 0);
    const totalSalesPaid = (data.sale || []).reduce((carry, item) => carry + parseAmount(item.paid), 0);
    const totalPurchases = (data.purchase || []).reduce((carry, item) => carry + parseAmount(item.total), 0);
    const totalPurchasesPaid = (data.purchase || []).reduce((carry, item) => carry + parseAmount(item.paid), 0);
    const totalPayments = (data.payments || []).reduce((carry, item) => carry + parseAmount(item.paid), 0);

    currentReportData = {
        ...data,
        salesRows,
        purchaseRows
    };

    renderReportArea();
}

function renderReportArea() {
    if (!currentReportData) {
        return;
    }

    const data = currentReportData;
    const salesPage = getClientPaginatedRows(data.salesRows || [], 'report_sales');
    const purchasePage = getClientPaginatedRows(data.purchaseRows || [], 'report_purchases');
    const totalSales = (data.sale || []).reduce((carry, item) => carry + parseAmount(item.total), 0);
    const totalSalesPaid = (data.sale || []).reduce((carry, item) => carry + parseAmount(item.paid), 0);
    const totalPurchases = (data.purchase || []).reduce((carry, item) => carry + parseAmount(item.total), 0);
    const totalPurchasesPaid = (data.purchase || []).reduce((carry, item) => carry + parseAmount(item.paid), 0);
    const totalPayments = (data.payments || []).reduce((carry, item) => carry + parseAmount(item.paid), 0);

    document.getElementById('reportArea').innerHTML = `
        <div class="row mb-3">
            <div class="col-md-4"><div class="alert alert-info">Sales Total: Rs ${formatAmount(totalSales)}</div></div>
            <div class="col-md-4"><div class="alert alert-success">Purchases Total: Rs ${formatAmount(totalPurchases)}</div></div>
            <div class="col-md-4"><div class="alert alert-warning">Payments Received: Rs ${formatAmount(totalPayments)}</div></div>
        </div>
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card  mb-5">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h5 class="mb-0">Sales Report</h5>
                            <div>
                                <button class="btn btn-sm btn-outline-primary" onclick="printReportSection('sale')"><i class="fa-solid fa-print"></i>Print</button>
                                <button class="btn btn-sm btn-outline-success" onclick="downloadReportSection('sale')"><i class="fa-solid fa-download"></i>Download CSV</button>
                            </div>
                        </div>
                        <p class="mb-2">Transactions: ${(data.sale || []).length} | Paid: Rs ${formatAmount(totalSalesPaid)}</p>
                        <table class="table table-sm">
                            <thead><tr><th>Date</th><th>Transactions</th><th>Customers</th><th>Items</th><th>Total</th><th>Paid</th><th>Remaining</th></tr></thead>
                            <tbody>${salesPage.rows.map(row => `<tr><td>${row.date}</td><td>${row.count}</td><td>${row.parties.join(', ') || 'N/A'}</td><td>${getItemNames(row.items)}</td><td>${formatAmount(row.total)}</td><td>${formatAmount(row.paid)}</td><td>${formatAmount(row.remaining)}</td></tr>`).join('') || '<tr><td colspan="7">No sales found for this period</td></tr>'}</tbody>
                        </table>
                        ${buildPaginationHtml('report_sales', salesPage.pagination, salesPage.rows.length, 'rows')}
                    </div>
                </div>
            </div>
            
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h5 class="mb-0">Purchase Report</h5>
                            <div>
                                <button class="btn btn-sm btn-outline-primary" onclick="printReportSection('purchase')"><i class="fa-solid fa-print"></i>Print</button>
                                <button class="btn btn-sm btn-outline-success" onclick="downloadReportSection('purchase')"><i class="fa-solid fa-download"></i>Download CSV</button>
                            </div>
                        </div>
                        <p class="mb-2">Transactions: ${(data.purchase || []).length} | Paid: Rs ${formatAmount(totalPurchasesPaid)}</p>
                        <table class="table table-sm">
                            <thead><tr><th>Date</th><th>Transactions</th><th>Suppliers</th><th>Items</th><th>Total</th><th>Paid</th><th>Remaining</th></tr></thead>
                            <tbody>${purchasePage.rows.map(row => `<tr><td>${row.date}</td><td>${row.count}</td><td>${row.parties.join(', ') || 'N/A'}</td><td>${getItemNames(row.items)}</td><td>${formatAmount(row.total)}</td><td>${formatAmount(row.paid)}</td><td>${formatAmount(row.remaining)}</td></tr>`).join('') || '<tr><td colspan="7">No purchases found for this period</td></tr>'}</tbody>
                        </table>
                        ${buildPaginationHtml('report_purchases', purchasePage.pagination, purchasePage.rows.length, 'rows')}
                    </div>
                </div>
            </div>
        </div>
    `;
}

// --- Product Methods ---
async function saveProduct(event) {
    event.preventDefault();
    const formData = new FormData();
    formData.set('id', document.getElementById('productId').value);
    formData.set('barcode', document.getElementById('productBarcode')?.value || '');
    formData.set('name', document.getElementById('productName').value);
    formData.set('category', document.getElementById('productCategory').value);
    formData.set('unit', document.getElementById('productUnit').value);
    formData.set('stock', document.getElementById('productStock').value);
    formData.set('cost_rate', document.getElementById('productCost').value);
    formData.set('sale_rate', document.getElementById('productSale').value);

    const imageFile = document.getElementById('productImage')?.files?.[0];
    if (imageFile) {
        formData.set('image_file', imageFile);
    }

    await fetch(apiUrl + '/products', {
        method: 'POST',
        body: formData
    });

    currentEditProductId = null;
    await loadData();
    renderProducts();
}

function loadProduct(id) {
    const product = getProduct(id);
    if (!product) return;
    currentEditProductId = product.id;
    renderProducts().then(() => {
        document.getElementById('productId').value = product.id;
        if (document.getElementById('productBarcode')) document.getElementById('productBarcode').value = product.barcode || '';
        document.getElementById('productName').value = product.name;
        document.getElementById('productCategory').value = product.category;
        document.getElementById('productUnit').value = product.unit;
        document.getElementById('productStock').value = product.stock;
        document.getElementById('productCost').value = product.cost_rate;
        document.getElementById('productSale').value = product.sale_rate;
        if (document.getElementById('productImage')) document.getElementById('productImage').value = '';
        updateProductImagePreview(getProductImageUrl(product.image || ''));
    });
}

function resetProductForm() {
    currentEditProductId = null;
    renderProducts();
}

function updateProductImagePreview(src) {
    const preview = document.getElementById('productImagePreview');
    if (!preview) return;

    if (!src) {
        preview.innerHTML = '';
        return;
    }

    preview.innerHTML = `<img src="${src}" style="max-height:100px; max-width:100%; object-fit:contain;">`;
}

function previewProductImage(event) {
    const file = event.target.files?.[0];
    if (!file) {
        updateProductImagePreview('');
        return;
    }

    const reader = new FileReader();
    reader.onload = e => updateProductImagePreview(e.target?.result || '');
    reader.readAsDataURL(file);
}

async function deleteProduct(id) {
    if (!confirm('Delete product?')) return;
    await fetch(apiUrl + '/products/delete/' + id, { method: 'POST' });
    await loadData();
    renderProducts();
}

// --- Company/Supplier Methods ---
async function saveCompany(event) {
    event.preventDefault();
    const payload = {
        id: document.getElementById('companyId').value,
        name: document.getElementById('companyName').value,
        contact: document.getElementById('companyContact').value,
        address: document.getElementById('companyAddress').value
    };

    await fetch(apiUrl + '/companies', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });

    currentEditCompanyId = null;
    await loadData();
    renderCompanies();
}

function loadCompany(id) {
    const company = getCompany(id);
    if (!company) return;
    currentEditCompanyId = company.id;
    renderCompanies().then(() => {
        document.getElementById('companyId').value = company.id;
        document.getElementById('companyName').value = company.name;
        document.getElementById('companyContact').value = company.contact;
        document.getElementById('companyAddress').value = company.address;
    });
}

function resetCompanyForm() {
    currentEditCompanyId = null;
    renderCompanies();
}

async function deleteCompany(id) {
    if (!confirm('Delete supplier?')) return;
    await fetch(apiUrl + '/companies/delete/' + id, { method: 'POST' });
    await loadData();
    renderCompanies();
}

// --- Transaction Methods ---
async function deleteTransaction(id, panel = 'transactions') {
    if (!confirm('Delete record?')) return;
    await fetch(apiUrl + '/transactions/delete/' + id, { method: 'POST' });
    await loadData();

    if (panel === 'purchase') {
        renderSale('purchase');
        return;
    }

    if (panel === 'sale') {
        const recentSalesPage = await fetchServerPage('/transactions?type=sale', 'sale_recent');
        renderSale('sale');
        return;
    }

    renderTransactions();
}

async function loadData() {
    await fetchAll();
}

async function init() {
    await loadData();

    const bind = (id, panel) => {
        const element = document.getElementById(id);
        if (!element) return;
        element.onclick = () => {
            document.querySelectorAll('#posTabs .nav-link').forEach(link => link.classList.remove('active'));
            element.classList.add('active');
            if (currentPanel !== panel) {
                // clear searches on tab switch
                for (const k of Object.keys(searchState)) {
                    searchState[k] = '';
                }
                for (const key in paginationState) paginationState[key] = 1;
            }
            currentPanel = panel;
            renderCurrentPanel();
        };
    };

    bind('navDashboard', 'dashboard');
    bind('navProducts', 'products');
    bind('navCompanies', 'companies');
    bind('navCustomers', 'customers');
    bind('navSale', 'sale');
    bind('navPurchase', 'purchase');
    bind('navTransactions', 'transactions');
    bind('navPendingPayments', 'pending-payments');
    bind('navPendingPurchases', 'pending-purchases');
    bind('navReport', 'report');

    renderCurrentPanel();
}

async function renderCurrentPanel(preserveContent = false) {
    if (!preserveContent) {
        document.getElementById('posContent').innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>';
    }
    
    const activeMap = {
        dashboard: 'navDashboard',
        products: 'navProducts',
        companies: 'navCompanies',
        customers: 'navCustomers',
        sale: 'navSale',
        purchase: 'navPurchase',
        transactions: 'navTransactions',
        'pending-payments': 'navPendingPayments',
        'pending-purchases': 'navPendingPurchases',
        report: 'navReport',
    };

    switch (currentPanel) {
        case 'products': await renderProducts(); break;
        case 'companies': await renderCompanies(); break;
        case 'customers': await renderCustomers(); break;
        case 'sale': await renderSale('sale'); break;
        case 'purchase': await renderSale('purchase'); break;
        case 'transactions': await renderTransactions(); break;
        case 'pending-payments': await renderPendingPayments(); break;
        case 'pending-purchases': await renderPendingPurchases(); break;
        case 'report': await renderReports(); break;
        default: await renderDashboard();
    }

    const activeId = activeMap[currentPanel] || 'navDashboard';
    document.querySelectorAll('#posTabs .nav-link').forEach(link => link.classList.remove('active'));
    document.getElementById(activeId)?.classList.add('active');
}

init();
</script>
<?= $this->endSection() ?>
