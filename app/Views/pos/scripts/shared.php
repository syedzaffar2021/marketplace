// Keep API calls on the same origin as the page. An absolute site_url() can
// point at a stale production host when the application is reached through a
// new domain or reverse proxy, causing otherwise valid /pos routes to 404.
const apiUrl = <?= json_encode(rtrim(parse_url(site_url('pos'), PHP_URL_PATH) ?: '/pos', '/')) ?>;
const initialPanel = '<?= esc($initialPanel ?? 'dashboard') ?>';
const posType = '<?= esc($posType ?? (string) (setting('Site.posType') ?? 'construction')) ?>';
const siteName = '<?= esc($siteName ?? 'Construction POS') ?>';
const siteAddress = `<?= esc((string) (setting('Site.siteAddress') ?? '')) ?>`;
const siteLogo = '<?= esc((string) ($siteLogo ?? (setting('Site.siteLogo') ?? ''))) ?>';
let userPermissions = <?= json_encode($permissions ?? []) ?>;

function can(permission) {
    return userPermissions.includes(permission);
}

/**
 * Refresh user permissions from server.
 * Called periodically to detect permission changes (e.g., after admin grants permissions).
 */
async function refreshUserPermissions() {
    try {
        const response = await fetch('<?= site_url('pos/refresh-permissions') ?>', {
            method: 'GET',
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        });
        
        if (!response.ok) return;
        
        const data = await response.json();
        if (data.success && Array.isArray(data.permissions)) {
            const oldPerms = new Set(userPermissions);
            const newPerms = new Set(data.permissions);
            
            // Check if permissions changed
            if (oldPerms.size !== newPerms.size || 
                [...oldPerms].some(p => !newPerms.has(p))) {
                console.log('Permissions updated:', data.permissions);
                userPermissions = data.permissions;
                // Trigger UI refresh (could re-render buttons, etc.)
                window.dispatchEvent(new Event('permissionsUpdated'));
            }
        }
    } catch (e) {
        // Silently fail - don't disrupt user experience
    }
}

// Auto-refresh permissions every 30 seconds
setInterval(refreshUserPermissions, 30000);

// Also refresh immediately if page regains focus (user might have been on permissions page)
document.addEventListener('visibilitychange', () => {
    if (!document.hidden) {
        refreshUserPermissions();
    }
});

// Re-render UI when permissions change (buttons, etc. will update)
window.addEventListener('permissionsUpdated', async () => {
    console.log('Permissions changed - refreshing UI');
    // Re-render the current panel to show/hide buttons based on new permissions
    await renderCurrentPanel(true);
});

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
const filterState = {};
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

function handleDateRangeFilter(key, field, value) {
    if (!filterState[key]) {
        filterState[key] = {};
    }
    if (value) {
        filterState[key][field] = value;
    } else {
        delete filterState[key][field];
        if (Object.keys(filterState[key]).length === 0) {
            delete filterState[key];
        }
    }
    paginationState[key] = 1;
    renderCurrentPanel(true);
}

function clearDateRange(key) {
    if (filterState[key]) {
        delete filterState[key].date_from;
        delete filterState[key].date_to;
        if (Object.keys(filterState[key]).length === 0) {
            delete filterState[key];
        }
    }
    paginationState[key] = 1;
    renderCurrentPanel(true);
    setTimeout(() => {
        const fromEl = document.getElementById(`date_from_${key}`);
        const toEl = document.getElementById(`date_to_${key}`);
        if (fromEl) fromEl.value = '';
        if (toEl) toEl.value = '';
    }, 0);
}

function canImport(key) {
    return ['products', 'companies', 'customers', 'bank_accounts'].includes(key);
}

function renderTableControls(key) {
    const term = searchState[key] || '';
    const showDateRange = ['transactions', 'sale_list', 'purchase_list'].includes(key);
    const fromDate = filterState[key]?.date_from || '';
    const toDate = filterState[key]?.date_to || '';
    return `
        <div class="d-flex justify-content-between align-items-center mb-2 gap-2 flex-nowrap">
            <div class="d-flex align-items-center gap-2 flex-nowrap">
                ${showDateRange ? `
                <div class="input-group input-group-sm" style="min-width: 320px;">
                    <span class="input-group-text">From</span>
                    <input type="date" class="form-control" id="date_from_${key}" value="${fromDate}" onchange="handleDateRangeFilter('${key}', 'date_from', this.value)">
                    <span class="input-group-text">To</span>
                    <input type="date" class="form-control" id="date_to_${key}" value="${toDate}" onchange="handleDateRangeFilter('${key}', 'date_to', this.value)">
                    <button class="btn btn-sm btn-outline-secondary" type="button" onclick="clearDateRange('${key}')" title="Clear dates"><i class="fa fa-times"></i></button>
                </div>
                ` : ''}
                <div class="input-group input-group-sm" style="min-width: 220px;">
                    <span class="input-group-text">Search:</span>
                    <input type="text" id="search_${key}" class="form-control" placeholder="..." autocomplete="off" value="${term.replace(/"/g, '&quot;')}" oninput="handleTableSearch(event, '${key}')">
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-nowrap">
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fa fa-file-export me-1"></i> Export
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li><button class="dropdown-item" type="button" onclick="exportTableData('${key}', 'csv')"><i class="fa fa-file-csv me-2"></i>CSV</button></li>
                        <li><button class="dropdown-item" type="button" onclick="exportTableData('${key}', 'xls')"><i class="fa fa-file-excel me-2"></i>XLS</button></li>
                        <li><button class="dropdown-item" type="button" onclick="exportTableData('${key}', 'xlsx')"><i class="fa fa-file-excel me-2"></i>XLSX</button></li>
                    </ul>
                </div>
                ${canImport(key) ? `
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fa fa-file-import me-1"></i> Import
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li><button class="dropdown-item" type="button" onclick="importTableData('${key}')"><i class="fa fa-file-import me-2"></i>Choose File</button></li>
                        <li><a class="dropdown-item" href="javascript:void(0)" onclick="downloadImportTemplate('${key}')"><i class="fa fa-download me-2"></i>Download Template</a></li>
                    </ul>
                </div>
                ` : ''}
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

function formatPercent(value) {
    return `${formatAmount(value)}%`;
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

function formatSiteDateTime(value) {
    if (!value) return '';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '';
    const time = `${String(date.getHours()).padStart(2, '0')}:${String(date.getMinutes()).padStart(2, '0')}:${String(date.getSeconds()).padStart(2, '0')}`;
    return `${formatSiteDate(value)} ${time}`;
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
    
    let extraParams = '';
    if (filterState[key]) {
        for (const [fKey, fVal] of Object.entries(filterState[key])) {
            if (fVal !== undefined && fVal !== null && fVal !== '') {
                extraParams += `&${fKey}=${encodeURIComponent(fVal)}`;
            }
        }
    }
    
    const separator = endpoint.includes('?') ? '&' : '?';
    const url = `${apiUrl}${endpoint}${separator}api=1&paginate=1&page=${page}&perPage=${perPage}&search=${qs}&sortBy=${sortBy}&sortDir=${sortDir}${extraParams}`;
    
    const resp = await fetch(url, { headers: { 'Accept': 'application/json' } });
    const payload = await resp.json().catch(() => null);

    if (!resp.ok) {
        const message = payload && (payload.message || payload.error)
            ? (payload.message || payload.error)
            : `Request failed with status ${resp.status}`;
        throw new Error(message);
    }

    // Older deployments return the rows directly. Keep them usable while the
    // paginated controller response rolls out; pagination controls are simply
    // omitted for that legacy response shape.
    const result = Array.isArray(payload)
        ? { data: payload, pagination: null }
        : payload;

    if (!result || !Array.isArray(result.data)) {
        throw new Error('The server returned an invalid paginated response.');
    }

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

function paymentMethodBadge(method) {
    const m = (method || 'cash').toLowerCase();
    const map = {
        cash:      { label: 'Cash',      bg: 'bg-success' },
        bank:      { label: 'Bank',      bg: 'bg-primary' },
        easypaisa: { label: 'Easypaisa', bg: 'bg-info text-dark' },
        jazzcash:  { label: 'JazzCash',  bg: 'bg-danger' }
    };
    const info = map[m] || { label: m.charAt(0).toUpperCase() + m.slice(1), bg: 'bg-secondary' };
    return `<span class="badge ${info.bg}" style="font-size:0.7em">${info.label}</span>`;
}

function paymentMethodLabel(method) {
    const m = (method || 'cash').toLowerCase();
    const map = { cash: 'Cash', bank: 'Bank', easypaisa: 'Easypaisa', jazzcash: 'JazzCash' };
    return map[m] || (m.charAt(0).toUpperCase() + m.slice(1));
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
        if (typeof saveActiveTabState === 'function') saveActiveTabState();
    }
}

function salePayCredit() {
    const el = document.getElementById('saleReceived');
    if (el) {
        el.value = formatAmount(0);
        calcRemaining();
        if (typeof saveActiveTabState === 'function') saveActiveTabState();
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
    const discount = parseAmount(item.discount ?? product?.discount ?? 0);
    const isDiscountVisible = parseInt(item.is_discount_visible ?? product?.is_discount_visible ?? 0, 10) ? 1 : 0;
    const tax = parseAmount(item.tax ?? product?.tax ?? 0);
    const isTaxVisible = parseInt(item.is_tax_visible ?? product?.is_tax_visible ?? 0, 10) ? 1 : 0;
    const calculatedTotal = calculateItemPercentTotal(quantity, rate, discount, isDiscountVisible, tax, isTaxVisible);
    const total = item.total === undefined || item.total === null || item.total === ''
        ? calculatedTotal
        : parseAmount(item.total);

    return {
        product_id: item.product_id,
        product_name: item.product_name || product?.name || 'N/A',
        category: item.category || product?.category || '',
        quantity,
        unit: item.unit || product?.unit || '',
        rate,
        discount,
        is_discount_visible: isDiscountVisible,
        tax,
        is_tax_visible: isTaxVisible,
        total
    };
}

function calculateItemPercentTotal(quantity, rate, discountPercent = 0, discountVisible = 0, taxPercent = 0, taxVisible = 0) {
    const subtotal = parseAmount(quantity) * parseAmount(rate);
    const discountAmount = parseInt(discountVisible || 0, 10) ? subtotal * (parseAmount(discountPercent) / 100) : 0;
    const discountedSubtotal = subtotal - discountAmount;
    const taxAmount = parseInt(taxVisible || 0, 10) ? discountedSubtotal * (parseAmount(taxPercent) / 100) : 0;

    return Math.max(discountedSubtotal + taxAmount, 0);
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

function getProductCategoryOptions() {
    const categories = [...new Set(state.products.map(p => (p.category || '').trim()).filter(Boolean))];
    if (!categories.length) {
        return '<option value="">No categories</option>';
    }
    return categories.map(cat => {
        const label = cat.charAt(0).toUpperCase() + cat.slice(1);
        return `<option value="${cat}">${label}</option>`;
    }).join('');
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

function getItemHistorySummary(items) {
    if (!items.length) {
        return 'N/A';
    }

    return items.map(item => {
        const unit = item.unit ? ` ${item.unit}` : '';
        return `<div>${item.product_name} - Qty: ${formatAmount(item.quantity)}${unit}, Rate: ${formatAmount(item.rate)}</div>`;
    }).join('');
}

function itemShowsDiscount(item) {
    return parseInt(item?.is_discount_visible || 0, 10) === 1;
}

function itemShowsTax(item) {
    return parseInt(item?.is_tax_visible || 0, 10) === 1;
}

function saleCartShowsDiscount() {
    return saleCart.some(itemShowsDiscount);
}

function saleCartShowsTax() {
    return saleCart.some(itemShowsTax);
}

function itemsShowDiscount(items) {
    return items.some(itemShowsDiscount);
}

function itemsShowTax(items) {
    return items.some(itemShowsTax);
}

function getItemsTableRows(items) {
    const showDiscount = itemsShowDiscount(items);
    const showTax = itemsShowTax(items);

    return items.map(item => `
        <tr>
            <td>${item.product_name}</td>
            <td>${formatAmount(item.quantity)}</td>
            <td>${item.unit}</td>
            <td>${formatAmount(item.rate)}</td>
            ${showDiscount ? `<td>${itemShowsDiscount(item) ? formatPercent(item.discount) : ''}</td>` : ''}
            ${showTax ? `<td>${itemShowsTax(item) ? formatPercent(item.tax) : ''}</td>` : ''}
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
    return transactions.map(tx => {
        const party = getReportRowParty(tx, type);
        return {
            _rawDate: tx.date || '',
            date: tx.date ? formatSiteDate(tx.date) : '',
            count: tx.id || '-',
            total: parseAmount(tx.total),
            paid: parseAmount(tx.paid),
            remaining: parseAmount(tx.remaining),
            items: getTransactionItems(tx),
            parties: party ? [party] : []
        };
    }).sort((a, b) => {
        const dateA = a._rawDate;
        const dateB = b._rawDate;
        if (dateA !== dateB) {
            return dateB.localeCompare(dateA);
        }
        return (b.count || 0) - (a.count || 0);
    });
}

function buildReportCsv(rows, title, includeQuantity = false) {
    const partyHeader = title === 'sales' ? 'Customer' : 'Supplier';
    const headerCols = [title, 'Date', 'Txn #', partyHeader, 'Items'];
    if (includeQuantity) headerCols.push('Quantity');
    headerCols.push('Total', 'Paid', 'Remaining');
    const lines = [headerCols.join(',')];

    rows.forEach(row => {
        const cols = [
            title,
            row.date,
            row.count,
            `"${row.parties.join(' | ').replace(/"/g, '""')}"`,
            `"${getItemNames(row.items).replace(/"/g, '""')}"`
        ];
        if (includeQuantity) cols.push(`"${getItemQuantitySummary(row.items).replace(/"/g, '""')}"`);
        cols.push(
            formatAmount(row.total),
            formatAmount(row.paid),
            formatAmount(row.remaining)
        );
        lines.push(cols.join(','));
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
            <thead><tr><th>Date</th><th>Txn #</th><th>${type === 'sale' ? 'Customer' : 'Supplier'}</th><th>Items</th><th>Quantity</th><th>Total</th><th>Paid</th><th>Remaining</th></tr></thead>
            <tbody>${rows.map(row => `<tr><td>${row.date}</td><td>${row.count}</td><td>${row.parties.join(', ') || 'N/A'}</td><td>${getItemNames(row.items)}</td><td>${getItemQuantitySummary(row.items)}</td><td>${formatAmount(row.total)}</td><td>${formatAmount(row.paid)}</td><td>${formatAmount(row.remaining)}</td></tr>`).join('')}</tbody>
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

// --- Import / Export ---
async function exportTableData(key, format) {
    let url = '';
    let data = [];
    let headers = [];
    let rows = [];

    const qs = encodeURIComponent(searchState[key] || '');
    const sortBy = sortState[key] ? sortState[key].column : 'id';
    const sortDir = sortState[key] ? sortState[key].direction : 'DESC';
    
    let endpoint = '';
    if (key === 'products') endpoint = '/products';
    else if (key === 'companies') endpoint = '/companies';
    else if (key === 'customers') endpoint = '/customers';
    else if (key === 'bank_accounts') endpoint = '/bank-accounts';
    else if (key === 'transactions') endpoint = '/transactions';
    else if (key === 'sale_list' || key === 'sales') endpoint = '/transactions?type=sale';
    else if (key === 'purchase_list' || key === 'purchases') endpoint = '/transactions?type=advance_purchase';
    else if (key === 'pending_payments') endpoint = '/transactions?type=sale&remaining_only=1';
    else if (key === 'pending_purchases') endpoint = '/transactions?type=advance_purchase&remaining_only=1';
    else if (key === 'purchase_receipts') endpoint = '/transactions?type=advance_payment';

    if (endpoint) {
        const separator = endpoint.includes('?') ? '&' : '?';
        let extraParams = '';
        if (filterState[key]) {
            for (const [fKey, fVal] of Object.entries(filterState[key])) {
                if (fVal !== undefined && fVal !== null && fVal !== '') {
                    extraParams += `&${fKey}=${encodeURIComponent(fVal)}`;
                }
            }
        }
        const fullUrl = `${apiUrl}${endpoint}${separator}paginate=1&page=1&perPage=1000000&search=${qs}&sortBy=${sortBy}&sortDir=${sortDir}${extraParams}`;
        
        posToast('Exporting data, please wait...', 'info');
        try {
            const resp = await fetch(fullUrl, { headers: { 'Accept': 'application/json' } });
            const result = await resp.json();
            data = result.data || [];
        } catch (e) {
            posToast('Export failed: ' + e.message, 'error');
            return;
        }
    } else {
        if (key === 'report_sales' && currentReportData && currentReportData.salesRows) {
            data = currentReportData.salesRows;
        } else if (key === 'report_purchases' && currentReportData && currentReportData.purchaseRows) {
            data = currentReportData.purchaseRows;
        } else {
            posToast('Export not supported for this table.', 'error');
            return;
        }
    }

    if (!data.length) {
        posToast('No data to export.', 'warning');
        return;
    }

    if (key === 'products') {
        headers = ['ID', 'Barcode', 'Name', 'Category', 'Stock', 'Sale Rate'];
        rows = data.map(r => [r.id, r.barcode, r.name, r.category, r.stock, r.sale_rate]);
    } else if (key === 'companies') {
        headers = ['ID', 'Name', 'Contact', 'Address', 'Total Purchases', 'Total Paid', 'Balance'];
        rows = data.map(r => [r.id, r.name, r.contact, r.address, r.total_purchases, r.total_paid, r.balance]);
    } else if (key === 'customers') {
        headers = ['ID', 'Name', 'Mobile', 'Total Purchases', 'Total Paid', 'Balance'];
        rows = data.map(r => [r.id, r.name, r.mobile, r.total_purchases, r.total_paid, r.balance]);
    } else if (key === 'bank_accounts') {
        headers = ['ID', 'Name', 'Type', 'Account Number', 'Balance'];
        rows = data.map(r => [r.id, r.name, r.type, r.account_number, r.balance]);
    } else if (['transactions', 'sale_list', 'sales', 'purchase_list', 'purchases', 'pending_payments', 'pending_purchases', 'purchase_receipts'].includes(key)) {
        headers = ['ID', 'Date', 'Type', 'Party', 'Total', 'Paid', 'Remaining'];
        rows = data.map(r => [r.id, formatSiteDate(r.date), r.type, r.customer_name || r.company_name || 'N/A', r.total, r.paid, r.remaining]);
    } else if (key === 'report_sales' || key === 'report_purchases') {
        headers = ['Date', 'Txn #', 'Party', 'Items', 'Quantity', 'Total', 'Paid', 'Remaining'];
        rows = data.map(r => [r.date, r.count, r.parties.join(' | '), getItemNames(r.items), getItemQuantitySummary(r.items), r.total, r.paid, r.remaining]);
    } else {
        headers = Object.keys(data[0]);
        rows = data.map(r => Object.values(r));
    }

    const exportData = [headers, ...rows];

    if (format === 'csv') {
        const ws = XLSX.utils.aoa_to_sheet(exportData);
        const csv = XLSX.utils.sheet_to_csv(ws);
        downloadTextFile(`${key}_export.csv`, csv, 'text/csv;charset=utf-8');
    } else if (format === 'xls' || format === 'xlsx') {
        const ws = XLSX.utils.aoa_to_sheet(exportData);
        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, "Sheet1");
        XLSX.writeFile(wb, `${key}_export.${format}`);
    }
}

let currentImportKey = null;

function importTableData(key) {
    currentImportKey = key;
    let fileInput = document.getElementById('tableImportFile');
    if (!fileInput) {
        fileInput = document.createElement('input');
        fileInput.type = 'file';
        fileInput.id = 'tableImportFile';
        fileInput.style.display = 'none';
        fileInput.accept = '.csv, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel';
        fileInput.onchange = handleTableImportFile;
        document.body.appendChild(fileInput);
    }
    fileInput.value = '';
    fileInput.click();
}

async function handleTableImportFile(event) {
    const file = event.target.files[0];
    if (!file || !currentImportKey) return;

    posToast('Reading file, please wait...', 'info');

    const reader = new FileReader();
    reader.onload = async (e) => {
        try {
            const data = new Uint8Array(e.target.result);
            const workbook = XLSX.read(data, {type: 'array'});
            const firstSheet = workbook.SheetNames[0];
            const rows = XLSX.utils.sheet_to_json(workbook.Sheets[firstSheet]);
            
            if (!rows.length) {
                posToast('No data found in file.', 'warning');
                return;
            }
            
            posToast(`Importing ${rows.length} rows...`, 'info');
            let successCount = 0;
            let endpoint = '';
            if (currentImportKey === 'products') endpoint = '/products';
            else if (currentImportKey === 'companies') endpoint = '/companies';
            else if (currentImportKey === 'customers') endpoint = '/customers';
            else if (currentImportKey === 'bank_accounts') endpoint = '/bank-accounts';
            
            for (const row of rows) {
                let payload = {};
                if (currentImportKey === 'products') {
                    payload = {
                        name: row['Name'] || '',
                        barcode: row['Barcode'] || '',
                        category: row['Category'] || '',
                        unit: row['Unit'] || 'pcs',
                        stock: parseAmount(row['Stock']),
                        cost_rate: parseAmount(row['Cost Rate']),
                        sale_rate: parseAmount(row['Sale Rate'])
                    };
                } else if (currentImportKey === 'companies') {
                    payload = {
                        name: row['Name'] || '',
                        contact: row['Contact'] || '',
                        address: row['Address'] || '',
                        //opening_total: parseAmount(row['Opening Total']),
                        //opening_paid: parseAmount(row['Opening Paid'])
                    };
                } else if (currentImportKey === 'customers') {
                    payload = {
                        name: row['Name'] || '',
                        mobile: row['Mobile'] || '',
                        //opening_total: parseAmount(row['Opening Total']),
                        //opening_paid: parseAmount(row['Opening Paid'])
                    };
                } else if (currentImportKey === 'bank_accounts') {
                    payload = {
                        name: row['Name'] || '',
                        type: row['Type'] || 'bank',
                        account_number: row['Account Number'] || '',
                        balance: parseAmount(row['Balance'])
                    };
                }
                
                if (payload.name) {
                    if (currentImportKey === 'products') {
                        const formData = new FormData();
                        Object.keys(payload).forEach(k => formData.set(k, payload[k]));
                        await fetch(apiUrl + endpoint, { method: 'POST', body: formData });
                    } else {
                        await fetch(apiUrl + endpoint, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(payload)
                        });
                    }
                    successCount++;
                }
            }
            
            posToast(`Successfully imported ${successCount} items!`, 'success');
            await fetchAll();
            renderCurrentPanel(true);
            
        } catch (err) {
            posToast('Error processing file: ' + err.message, 'error');
        }
    };
    reader.readAsArrayBuffer(file);
}

function downloadImportTemplate(key) {
    let headers = [];
    if (key === 'products') {
        headers = ['Name', 'Barcode', 'Category', 'Unit', 'Stock', 'Cost Rate', 'Sale Rate'];
    } else if (key === 'companies') {
        headers = ['Name', 'Contact', 'Address', 'Opening Total', 'Opening Paid'];
    } else if (key === 'customers') {
        headers = ['Name', 'Mobile', 'Opening Total', 'Opening Paid'];
    } else if (key === 'bank_accounts') {
        headers = ['Name', 'Type', 'Account Number', 'Balance'];
    }
    
    if (headers.length) {
        const ws = XLSX.utils.aoa_to_sheet([headers]);
        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, "Template");
        XLSX.writeFile(wb, `${key}_template.xlsx`);
    }
}
