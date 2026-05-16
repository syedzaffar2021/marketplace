const apiUrl = '<?= site_url('pos') ?>';
const initialPanel = '<?= esc($initialPanel ?? 'dashboard') ?>';
const posType = '<?= esc($posType ?? (string) (setting('Site.posType') ?? 'construction')) ?>';
const siteName = '<?= esc($siteName ?? 'Construction POS') ?>';
const siteAddress = `<?= esc((string) (setting('Site.siteAddress') ?? '')) ?>`;
const siteLogo = '<?= esc((string) ($siteLogo ?? (setting('Site.siteLogo') ?? ''))) ?>';
const userPermissions = <?= json_encode($permissions ?? []) ?>;

function can(permission) {
    return userPermissions.includes(permission);
}
let state = { products: [], companies: [], customers: [], bankAccounts: [], transactions: [] };
let saleCart = [];
let advanceCart = [];
let currentReportData = null;
let currentReportPeriod = (() => {
    try {
        const saved = localStorage.getItem('posReportPeriod');
        if (saved && ['today', 'week', 'month', 'year'].includes(saved)) return saved;
    } catch (e) { /* ignore */ }
    return 'week';
})();
let currentPanel = initialPanel || 'dashboard';
const defaultPageSize = 10;
const pageSizeMap = {
    dashboard_low_stock: 5,
    dashboard_top_sales: 5,
    dashboard_top_purchases: 5,
    report_sales: 7,
    report_purchases: 7,
    report_sale_product_summary: 7,
    report_purchase_product_summary: 7
};
const paginationState = {};
const searchState = {};
const sortState = {};
let _focusedSearchId = null;
let _focusedSearchCaret = 0;
let currentEditTxId = null;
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

function getBankAccount(accountId) {
    return state.bankAccounts.find(account => String(account.id) === String(accountId)) || null;
}

function getBankAccountsByType(type) {
    return state.bankAccounts.filter(account => String(account.type) === String(type));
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

/** Barcode field on sale screen (store, pharmacy, restaurant — not construction). */
function showSaleBarcodeField() {
    return supportsBarcodeMediaFields();
}

/**
 * Toast feedback (SweetAlert2). Replaces blocking alert() in POS scripts.
 */
function posToast(message, type = 'success') {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: type === 'error' ? 'error' : (type === 'warning' ? 'warning' : 'success'),
            title: message,
            showConfirmButton: false,
            timer: type === 'error' ? 4500 : 2800,
            timerProgressBar: true,
        });
        return;
    }
    window.alert(message);
}

function posConfirm(message) {
    return new Promise((resolve) => {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: message,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes',
                cancelButtonText: 'Cancel',
            }).then((r) => resolve(!!r.isConfirmed));
            return;
        }
        resolve(window.confirm(message));
    });
}

function posEmptyRow(colspan, icon, title, actionHtml) {
    return `<tr><td colspan="${colspan}" class="text-center py-4">
        <i class="fa ${icon} fa-2x mb-2 d-block opacity-50 text-muted"></i>
        <div class="fw-semibold">${title}</div>
        ${actionHtml ? `<div class="mt-2">${actionHtml}</div>` : ''}
    </td></tr>`;
}

let _posSaveInFlight = false;
function posBeginSave() {
    if (_posSaveInFlight) return false;
    _posSaveInFlight = true;
    return true;
}
function posEndSave() {
    _posSaveInFlight = false;
}

function salePayFullAmount() {
    const total = parseAmount(document.getElementById('saleTotal')?.value);
    const el = document.getElementById('saleReceived');
    if (el) {
        el.value = formatAmount(total);
        calcRemaining();
    }
}

function salePayCredit() {
    const el = document.getElementById('saleReceived');
    if (el) {
        el.value = formatAmount(0);
        calcRemaining();
    }
}

function purchasePayFullAmount() {
    const total = parseAmount(document.getElementById('advCartTotal')?.value);
    const el = document.getElementById('advAmount');
    if (el) {
        el.value = formatAmount(total);
        updateAdvanceTotals();
    }
}

/** Switch POS tab from dashboard action cards. */
function posNavigate(panel) {
    const tabId = {
        dashboard: 'navDashboard',
        products: 'navProducts',
        sale: 'navSale',
        purchase: 'navPurchase',
        'pending-payments': 'navPendingPayments',
        'pending-purchases': 'navPendingPurchases',
        transactions: 'navTransactions',
    }[panel];
    const el = tabId ? document.getElementById(tabId) : null;
    if (el) {
        el.click();
    }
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
        return tx.customer_name || getCustomer(tx.customer_id)?.name || 'N/A';
    }

    return tx.company_name || getCompany(tx.company_id)?.name || 'N/A';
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
    const [products, companies, customers, bankAccounts] = await Promise.all([
        fetch(apiUrl + '/products?api=1', { headers: { 'Accept': 'application/json' } }).then(response => response.json()),
        fetch(apiUrl + '/companies?api=1', { headers: { 'Accept': 'application/json' } }).then(response => response.json()),
        fetch(apiUrl + '/customers?api=1', { headers: { 'Accept': 'application/json' } }).then(response => response.json()),
        fetch(apiUrl + '/bank-accounts?api=1', { headers: { 'Accept': 'application/json' } }).then(response => response.json()),
    ]);
    state.products = products;
    state.companies = companies;
    state.customers = customers;
    state.bankAccounts = bankAccounts;
    state.transactions = []; // Deprecated: Transactions are now server-side paginated
}
