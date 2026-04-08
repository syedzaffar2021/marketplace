<?= $this->extend('layouts/main') ?>
<?= $this->section('pageTitle') ?>Construction POS<?= $this->endSection() ?>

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
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const apiUrl = '<?= site_url('pos') ?>';
const initialPanel = '<?= esc($initialPanel ?? 'dashboard') ?>';
const posType = '<?= esc($posType ?? (string) (setting('Site.posType') ?? 'construction')) ?>';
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
let _focusedSearchId = null;
let _focusedSearchCaret = 0;

function handleTableSearch(event, key) {
    searchState[key] = (event.target.value || '').toLowerCase();
    _focusedSearchId = event.target.id;
    _focusedSearchCaret = event.target.selectionStart;
    paginationState[key] = 1;
    renderCurrentPanel();
    
    // restore focus
    const el = document.getElementById(_focusedSearchId);
    if (el) {
        el.focus();
        el.setSelectionRange(_focusedSearchCaret, _focusedSearchCaret);
    }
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

function getPageSize(key) {
    return pageSizeMap[key] || defaultPageSize;
}

function getPaginatedRows(items, key) {
    let rows = Array.isArray(items) ? [...items] : [];

    const qs = searchState[key] || '';
    if (qs) {
        const term = qs.toLowerCase();
        rows = rows.filter(item => {
            if (!item || typeof item !== 'object') return false;
            let text = Object.values(item).map(v => typeof v === 'object' ? JSON.stringify(v) : String(v)).join(' ').toLowerCase();

            if (item.customer_id) {
                const c = getCustomer(item.customer_id);
                if (c) text += ' ' + (c.name || '').toLowerCase() + ' ' + (c.mobile || '').toLowerCase();
            }
            if (item.company_id) {
                const c = getCompany(item.company_id);
                if (c) text += ' ' + (c.name || '').toLowerCase() + ' ' + (c.contact || '').toLowerCase();
            }
            if (item.items || item.product_id) {
                text += ' ' + getItemNames(getTransactionItems(item)).toLowerCase();
            }

            return text.includes(term);
        });
    }

    const perPage = getPageSize(key);
    const totalPages = Math.max(1, Math.ceil(rows.length / perPage));
    const currentPage = Math.min(Math.max(parseInt(paginationState[key] || 1, 10), 1), totalPages);
    const start = (currentPage - 1) * perPage;

    paginationState[key] = currentPage;

    return {
        rows: rows.slice(start, start + perPage),
        currentPage,
        perPage,
        totalItems: rows.length,
        totalPages,
        startItem: rows.length ? start + 1 : 0,
        endItem: Math.min(start + perPage, rows.length),
    };
}

function renderTablePagination(key, totalItems, label = 'records') {
    const { currentPage, totalPages, startItem, endItem } = getPaginatedRows(new Array(totalItems).fill(null), key);

    if (totalItems <= getPageSize(key)) {
        return '';
    }

    return `
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 px-2 py-3 border-top">
            <div class="small text-muted">Showing ${startItem}-${endItem} of ${totalItems} ${label}</div>
            <div class="btn-group btn-group-sm" role="group" aria-label="Pagination">
                <button type="button" class="btn btn-outline-primary" onclick="setTablePage('${key}', ${currentPage - 1})" ${currentPage <= 1 ? 'disabled' : ''}>Prev</button>
                <button type="button" class="btn btn-outline-primary disabled">Page ${currentPage} / ${totalPages}</button>
                <button type="button" class="btn btn-outline-primary" onclick="setTablePage('${key}', ${currentPage + 1})" ${currentPage >= totalPages ? 'disabled' : ''}>Next</button>
            </div>
        </div>
    `;
}

function setTablePage(key, page) {
    paginationState[key] = Math.max(1, parseInt(page, 10) || 1);
    renderCurrentPanel();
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
    const receiptDate = new Date().toLocaleDateString();
    const html = `
    <html>
    <head>
        <title>${title}</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; font-size: 12px; }
            h2, h3, p { margin: 0 0 10px; }
            table { width: 100%; border-collapse: collapse; margin-top: 12px; }
            th, td { border: 1px solid #000; padding: 6px; text-align: left; vertical-align: top; }
        </style>
    </head>
    <body>
        <h2>Construction POS</h2>
        <h3>${title}</h3>
        <p>Period: ${currentReportPeriod}</p>
        <p>Printed: ${receiptDate}</p>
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
    const [products, companies, customers, transactions] = await Promise.all([
        fetch(apiUrl + '/products?api=1', { headers: { 'Accept': 'application/json' } }).then(response => response.json()),
        fetch(apiUrl + '/companies?api=1', { headers: { 'Accept': 'application/json' } }).then(response => response.json()),
        fetch(apiUrl + '/customers?api=1', { headers: { 'Accept': 'application/json' } }).then(response => response.json()),
        fetch(apiUrl + '/transactions?api=1', { headers: { 'Accept': 'application/json' } }).then(response => response.json()),
    ]);

    state.products = products;
    state.companies = companies;
    state.customers = customers;
    state.transactions = transactions;
}

function renderDashboard() {
    const todayTransactions = state.transactions.filter(tx => isToday(tx.date));
    const todaySales = todayTransactions.filter(tx => tx.type === 'sale');
    const todayPurchases = todayTransactions.filter(tx => tx.type === 'purchase' || tx.type === 'advance_purchase');
    const todayPayments = todayTransactions.filter(tx => tx.type === 'payment_received');

    const totalSale = todaySales.reduce((carry, tx) => carry + parseAmount(tx.total), 0);
    const totalPurchase = todayPurchases.reduce((carry, tx) => carry + parseAmount(tx.total), 0);
    const totalPayments = todayPayments.reduce((carry, tx) => carry + parseAmount(tx.paid), 0);
    const lowStockProducts = getLowStockProducts();
    const topSellingProducts = getTopProducts(state.transactions.filter(tx => tx.type === 'sale'));
    const topPurchasedProducts = getTopProducts(state.transactions.filter(tx => tx.type === 'purchase' || tx.type === 'advance_purchase'));
    const lowStockPage = getPaginatedRows(lowStockProducts, 'dashboard_low_stock');
    const topSellingPage = getPaginatedRows(topSellingProducts, 'dashboard_top_sales');
    const topPurchasedPage = getPaginatedRows(topPurchasedProducts, 'dashboard_top_purchases');

    document.getElementById('posContent').innerHTML = `
        <div class="row mb-3">
            <div class="col"><div class="alert alert-info">Today Sales: Rs ${totalSale.toLocaleString()}</div></div>
            <div class="col"><div class="alert alert-success">Today Purchases: Rs ${totalPurchase.toLocaleString()}</div></div>
            <div class="col"><div class="alert alert-warning">Today Payments: Rs ${totalPayments.toLocaleString()}</div></div>
        </div>
        <div class="row">
            <div class="col-md-4">
                <h5>Low Stock Products</h5>
                <table class="table table-sm">
                    <thead><tr><th>Name</th><th>Stock</th><th>Unit</th></tr></thead>
                    <tbody>${lowStockPage.rows.map(product => `<tr><td>${product.name}</td><td>${formatAmount(product.stock)}</td><td>${product.unit}</td></tr>`).join('') || '<tr><td colspan="3">No low stock products</td></tr>'}</tbody>
                </table>
                ${renderTablePagination('dashboard_low_stock', lowStockProducts.length, 'products')}
            </div>
            <div class="col-md-4">
                <h5>Top Selling Products</h5>
                <table class="table table-sm">
                    <thead><tr><th>Name</th><th>Qty</th><th>Total</th></tr></thead>
                    <tbody>${topSellingPage.rows.map(item => `<tr><td>${item.product_name}</td><td>${formatAmount(item.quantity)}</td><td>Rs ${formatAmount(item.total)}</td></tr>`).join('') || '<tr><td colspan="3">No sales yet</td></tr>'}</tbody>
                </table>
                ${renderTablePagination('dashboard_top_sales', topSellingProducts.length, 'products')}
            </div>
            <div class="col-md-4">
                <h5>Top Purchases</h5>
                <table class="table table-sm">
                    <thead><tr><th>Name</th><th>Qty</th><th>Total</th></tr></thead>
                    <tbody>${topPurchasedPage.rows.map(item => `<tr><td>${item.product_name}</td><td>${formatAmount(item.quantity)}</td><td>Rs ${formatAmount(item.total)}</td></tr>`).join('') || '<tr><td colspan="3">No purchases yet</td></tr>'}</tbody>
                </table>
                ${renderTablePagination('dashboard_top_purchases', topPurchasedProducts.length, 'products')}
            </div>
        </div>
    `;
}

function renderProducts() {
    const showBarcodeImage = supportsBarcodeMediaFields();
    const productsPage = getPaginatedRows(state.products, 'products');
    document.getElementById('posContent').innerHTML = `
        <div class="row mb-3">
            <div class="col-md-3">
                <h5>Add / Edit Product</h5>
                <form id="productForm">
                    <input type="hidden" id="prodId" />
                    <input type="hidden" id="prodExistingImage" />
                    ${usesScanFirstProductFlow() ? '<div class="form-group mb-3"><label>Barcode</label><input class="form-control" id="prodBarcode" placeholder="Scan barcode" autocomplete="off" /></div>' : ''}
                    <div class="form-group mb-3"><label>Product Name</label><input class="form-control" id="prodName" placeholder="Name" required /></div>
                    ${showBarcodeImage && !usesScanFirstProductFlow() ? '<div class="form-group mb-3"><label>Barcode</label><input class="form-control" id="prodBarcode" placeholder="Barcode" autocomplete="off" /></div>' : ''}
                    <div class="form-group mb-3"><label>Category</label><select class="form-control" id="prodCategory"><option value="steel">Steel</option><option value="cement">Cement</option><option value="other">Other</option></select></div>
                    <div class="form-group mb-3"><label>Unit</label><input class="form-control" id="prodUnit" placeholder="Unit" value="kg" required /></div>
                    <div class="form-group mb-3"><label>Stock</label><input type="number" step="0.01" class="form-control" id="prodStock" placeholder="Stock" required /></div>
                    <div class="form-group mb-3"><label>Cost Rate</label><input type="number" step="0.01" class="form-control" id="prodCost" placeholder="Cost Rate" required /></div>
                    <div class="form-group mb-3"><label>Sale Rate</label><input type="number" step="0.01" class="form-control" id="prodSale" placeholder="Sale Rate" required /></div>
                    ${showBarcodeImage ? `
                    <div class="form-group mb-3">
                        <label>Product Image</label>
                        <input type="file" class="form-control" id="prodImageFile" accept="image/*" onchange="previewProductImage(event)">
                        <div class="mt-2">
                            <img id="prodImagePreview" src="" alt="Preview" style="display:none; max-width:100%; max-height:160px; object-fit:contain; border:1px solid #ddd; padding:4px;">
                        </div>
                    </div>` : ''}
                    <button class="btn btn-primary btn-sm"><i class="fa-solid fa-floppy-disk"></i>Save</button>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="resetProductForm()">Clear</button>
                </form>
            </div>
            <div class="col-md-9">
                <h5>Products</h5>
                ${renderTableControls('products')}
                <table class="table table-sm">
                    <thead><tr><th>ID</th>${showBarcodeImage ? '<th>Barcode</th>' : ''}<th>Name</th><th>Category</th><th>Stock</th><th>Sale Rate</th>${showBarcodeImage ? '<th>Image</th>' : ''}<th>Actions</th></tr></thead>
                    <tbody>${productsPage.rows.map(product => `<tr><td>${product.id}</td>${showBarcodeImage ? `<td>${product.barcode || ''}</td>` : ''}<td>${product.name}</td><td>${product.category}</td><td>${product.stock}</td><td>${product.sale_rate}</td>${showBarcodeImage ? `<td>${product.image ? `<a href="${getProductImageUrl(product.image)}" target="_blank">View</a>` : ''}</td>` : ''}<td><button class="btn btn-primary btn-sm" onclick="loadProduct(${product.id})"><i class="fas fa-edit"></i>Edit</button> <button class="btn btn-primary btn-sm" onclick="deleteProduct(${product.id})"><i class="fa-solid fa-trash"></i>Del</button></td></tr>`).join('') || '<tr><td colspan="' + (showBarcodeImage ? '8' : '6') + '">No products found</td></tr>'}</tbody>
                </table>
                ${renderTablePagination('products', state.products.length, 'products')}
            </div>
        </div>
    `;

    document.getElementById('productForm').addEventListener('submit', async event => {
        event.preventDefault();
        const formData = new FormData();
        formData.set('id', document.getElementById('prodId').value);
        formData.set('barcode', document.getElementById('prodBarcode')?.value || '');
        formData.set('name', document.getElementById('prodName').value);
        formData.set('category', document.getElementById('prodCategory').value);
        formData.set('unit', document.getElementById('prodUnit').value);
        formData.set('stock', document.getElementById('prodStock').value);
        formData.set('cost_rate', document.getElementById('prodCost').value);
        formData.set('sale_rate', document.getElementById('prodSale').value);
        formData.set('existing_image', document.getElementById('prodExistingImage')?.value || '');

        const imageFile = document.getElementById('prodImageFile')?.files?.[0];
        if (imageFile) {
            formData.set('image_file', imageFile);
        }

        await fetch(apiUrl + '/products', {
            method: 'POST',
            body: formData
        });

        await loadData();
        renderProducts();
    });

    if (usesScanFirstProductFlow()) {
        document.getElementById('prodBarcode')?.focus();
    }
}

function loadProduct(id) {
    const product = getProduct(id);
    if (!product) return;
    document.getElementById('prodId').value = product.id;
    if (document.getElementById('prodBarcode')) document.getElementById('prodBarcode').value = product.barcode || '';
    document.getElementById('prodName').value = product.name;
    document.getElementById('prodCategory').value = product.category;
    document.getElementById('prodUnit').value = product.unit;
    document.getElementById('prodStock').value = product.stock;
    document.getElementById('prodCost').value = product.cost_rate;
    document.getElementById('prodSale').value = product.sale_rate;
    if (document.getElementById('prodExistingImage')) document.getElementById('prodExistingImage').value = product.image || '';
    if (document.getElementById('prodImageFile')) document.getElementById('prodImageFile').value = '';
    updateProductImagePreview(getProductImageUrl(product.image || ''));
}

function resetProductForm() {
    document.getElementById('prodId').value = '';
    if (document.getElementById('prodBarcode')) document.getElementById('prodBarcode').value = '';
    document.getElementById('prodName').value = '';
    document.getElementById('prodCategory').value = 'steel';
    document.getElementById('prodUnit').value = 'kg';
    document.getElementById('prodStock').value = '';
    document.getElementById('prodCost').value = '';
    document.getElementById('prodSale').value = '';
    if (document.getElementById('prodExistingImage')) document.getElementById('prodExistingImage').value = '';
    if (document.getElementById('prodImageFile')) document.getElementById('prodImageFile').value = '';
    updateProductImagePreview('');
    if (usesScanFirstProductFlow()) document.getElementById('prodBarcode')?.focus();
}

function updateProductImagePreview(src) {
    const preview = document.getElementById('prodImagePreview');
    if (!preview) return;

    if (!src) {
        preview.style.display = 'none';
        preview.src = '';
        return;
    }

    preview.src = src;
    preview.style.display = 'block';
}

function previewProductImage(event) {
    const file = event.target.files?.[0];
    if (!file) {
        updateProductImagePreview(getProductImageUrl(document.getElementById('prodExistingImage')?.value || ''));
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

function renderCompanies() {
    const companiesPage = getPaginatedRows(state.companies, 'companies');
    document.getElementById('posContent').innerHTML = `
        <div class="row">
            <div class="col-md-4">
                <h5>Supplier</h5>
                <form id="companyForm">
                    <input type="hidden" id="compId" />
                    <div class="form-group mb-3"><label>Company Name</label><input class="form-control" id="compName" placeholder="Name" required></div>
                    <div class="form-group mb-3"><label>Contact</label><input class="form-control" id="compContact" placeholder="Contact"></div>
                    <div class="form-group mb-3"><label>Address</label><input class="form-control" id="compAddress" placeholder="Address"></div>
                    <button class="btn btn-primary btn-sm"><i class="fa-solid fa-floppy-disk"></i>Save</button>
                </form>
            </div>
            <div class="col-md-8">
                <h5>Supplier List</h5>
                ${renderTableControls('companies')}
                <table class="table table-sm">
                    <thead><tr><th>ID</th><th>Name</th><th>Contact</th><th>Address</th><th>Action</th></tr></thead>
                    <tbody>${companiesPage.rows.map(company => `<tr><td>${company.id}</td><td>${company.name}</td><td>${company.contact}</td><td>${company.address}</td><td><button class="btn btn-primary btn-sm" onclick="loadCompany(${company.id})"><i class="fas fa-edit"></i>Edit</button> <button class="btn btn-primary btn-sm" onclick="deleteCompany(${company.id})"><i class="fa-solid fa-trash"></i>Del</button></td></tr>`).join('') || '<tr><td colspan="5">No suppliers found</td></tr>'}</tbody>
                </table>
                ${renderTablePagination('companies', state.companies.length, 'suppliers')}
            </div>
        </div>
    `;

    document.getElementById('companyForm').addEventListener('submit', async event => {
        event.preventDefault();
        const payload = {
            id: document.getElementById('compId').value,
            name: document.getElementById('compName').value,
            contact: document.getElementById('compContact').value,
            address: document.getElementById('compAddress').value
        };

        await fetch(apiUrl + '/companies', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });

        await loadData();
        renderCompanies();
    });
}

function loadCompany(id) {
    const company = getCompany(id);
    if (!company) return;
    document.getElementById('compId').value = company.id;
    document.getElementById('compName').value = company.name;
    document.getElementById('compContact').value = company.contact;
    document.getElementById('compAddress').value = company.address;
}

async function deleteCompany(id) {
    if (!confirm('Delete supplier?')) return;
    await fetch(apiUrl + '/companies/delete/' + id, { method: 'POST' });
    await loadData();
    renderCompanies();
}

function renderCustomers() {
    const customersPage = getPaginatedRows(state.customers, 'customers');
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
                    <thead><tr><th>Name</th><th>Mobile</th><th>Total</th><th>Paid</th><th>Balance</th><th>Action</th></tr></thead>
                    <tbody>${customersPage.rows.map(customer => `<tr><td>${customer.name}</td><td>${customer.mobile}</td><td>${customer.total_purchases}</td><td>${customer.total_paid}</td><td>${customer.balance}</td><td><button class="btn btn-primary btn-sm" onclick="loadCustomer(${customer.id})"><i class="fas fa-edit"></i>Edit</button> <button class="btn btn-primary btn-sm" onclick="deleteCustomer(${customer.id})"><i class="fa-solid fa-trash"></i>Del</button></td></tr>`).join('') || '<tr><td colspan="6">No customers found</td></tr>'}</tbody>
                </table>
                ${renderTablePagination('customers', state.customers.length, 'customers')}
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

function renderSale(type = 'sale') {
    if (type === 'purchase') {
        const advancePurchases = state.transactions.filter(tx => tx.type === 'advance_purchase');
        const advancePurchasesPage = getPaginatedRows(advancePurchases, 'purchase_pending');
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
                                <thead><tr><th>Date</th><th>Company</th><th>Items</th><th>Total</th><th>Paid</th><th>Remaining</th><th>Actions</th></tr></thead>
                                <tbody>${advancePurchasesPage.rows.map(tx => {
                                    const items = getTransactionItems(tx);
                                    return `<tr><td>${new Date(tx.date).toLocaleDateString()}</td><td>${getCompany(tx.company_id)?.name || 'N/A'}</td><td>${getItemNames(items)}</td><td>${formatAmount(tx.total)}</td><td>${formatAmount(tx.paid)}</td><td>${formatAmount(tx.remaining)}</td><td><button class="btn btn-primary btn-sm" onclick="printTransaction(${tx.id})"><i class="fa-solid fa-print"></i>Print</button> <button class="btn btn-primary btn-sm" onclick="deleteTransaction(${tx.id}, 'purchase')"><i class="fa-solid fa-trash"></i>Del</button></td></tr>`;
                                }).join('') || '<tr><td colspan="7">No pending advance purchases</td></tr>'}</tbody>
                            </table>
                            ${renderTablePagination('purchase_pending', advancePurchases.length, 'records')}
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

    const recentSales = state.transactions.filter(tx => tx.type === 'sale');
    const recentSalesPage = getPaginatedRows(recentSales, 'sale_recent');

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
                        <button class="btn btn-primary" onclick="saveSale()"><i class="fa-solid fa-floppy-disk"></i>Save Sale</button>
                        <button class="btn btn-primary" onclick="printSale('sale')"><i class="fa-solid fa-print"></i>Print Receipt</button>
                    </div>
                    <div class="col-lg-8">
                        <h6>Sale Cart</h6>
                        <div id="saleCartArea" class="mb-4"></div>
                        <h6>Recent Sales</h6>
                        ${renderTableControls('sale_recent')}
                        <table class="table table-sm">
                            <thead><tr><th>Date</th><th>Customer</th><th>Items</th><th>Total</th><th>Paid</th><th>Remaining</th><th>Actions</th></tr></thead>
                            <tbody>${recentSalesPage.rows.map(tx => {
                                const items = getTransactionItems(tx);
                                return `<tr><td>${new Date(tx.date).toLocaleDateString()}</td><td>${getCustomer(tx.customer_id)?.name || 'N/A'}</td><td>${getItemNames(items)}</td><td>${formatAmount(tx.total)}</td><td>${formatAmount(tx.paid)}</td><td>${formatAmount(tx.remaining)}</td><td><button class="btn btn-primary btn-sm" onclick="printTransaction(${tx.id})"><i class="fa-solid fa-print"></i>Print</button></td></tr>`;
                            }).join('') || '<tr><td colspan="7">No sales yet</td></tr>'}</tbody>
                        </table>
                        ${renderTablePagination('sale_recent', recentSales.length, 'sales')}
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

function renderRestaurantSale() {
    const groupedProducts = {
        steel: state.products.filter(product => product.category === 'steel'),
        cement: state.products.filter(product => product.category === 'cement'),
        other: state.products.filter(product => product.category === 'other'),
    };

    document.getElementById('posContent').innerHTML = `
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <h4 class="mb-3">Restaurant Menu</h4>
                        ${Object.entries(groupedProducts).map(([category, products]) => `
                            <div class="mb-4">
                                <h6 class="text-uppercase">${category}</h6>
                                <div class="row g-3">
                                    ${products.map(product => `
                                        <div class="col-md-4">
                                            <div class="card h-100 border">
                                                    ${product.image ? `<img src="${getProductImageUrl(product.image)}" alt="${product.name}" class="card-img-top" style="height: 150px; object-fit: cover;">` : ''}
                                                <div class="card-body d-flex flex-column">
                                                    <h6 class="card-title">${product.name}</h6>
                                                    <p class="text-muted mb-2">${product.unit}</p>
                                                    <div class="mt-auto d-flex justify-content-between align-items-center">
                                                        <strong>Rs ${formatAmount(product.sale_rate)}</strong>
                                                        <button class="btn btn-sm btn-primary" onclick="addRestaurantMenuItem(${product.id})">Add</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    `).join('') || '<div class="col-12"><div class="alert alert-light border">No items in this category.</div></div>'}
                                </div>
                            </div>
                        `).join('')}
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body">
                        <h5>Order</h5>
                        <div class="form-group mb-3">
                            <label>Customer / Table</label>
                            <input type="text" class="form-control" id="saleCustomer" placeholder="Walk-in / Table name">
                        </div>
                        <div class="form-group mb-3">
                            <label>Mobile</label>
                            <input type="text" class="form-control" id="saleMobile" placeholder="Optional mobile">
                        </div>
                        <div id="saleCartArea" class="mb-3"></div>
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
                        <button class="btn btn-primary" onclick="saveSale()"><i class="fa-solid fa-floppy-disk"></i>Save Order</button>
                        <button class="btn btn-primary" onclick="printSale('sale')"><i class="fa-solid fa-print"></i>Print Receipt</button>
                    </div>
                </div>
            </div>
        </div>
    `;

    renderSaleCart();
    updateSaleTotals();
}

function addRestaurantMenuItem(productId) {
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
        remaining: parseAmount(document.getElementById('saleRemaining').value)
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
    const receiptDate = date ? new Date(date).toLocaleDateString() : new Date().toLocaleDateString();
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
        </style>
    </head>
    <body>
        <div class="center">
            <h2>Construction POS</h2>
            <p>${data.title}</p>
            <p>Date: ${receiptDate}</p>
        </div>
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

function renderTransactions() {
    const transactionsPage = getPaginatedRows(state.transactions, 'transactions');

    document.getElementById('posContent').innerHTML = `
        ${renderTableControls('transactions')}
        <table id="transactionsTable" class="table table-sm">
            <thead><tr><th>Date</th><th>Customer/Supplier</th><th>Type</th><th>Items</th><th>Qty</th><th>Total</th><th>Paid</th><th>Remaining</th><th>Action</th></tr></thead>
            <tbody>${transactionsPage.rows.map(tx => {
                const name = tx.type === 'sale' || tx.type === 'payment_received' ? getCustomer(tx.customer_id)?.name || 'N/A' : (getCompany(tx.company_id)?.name || 'N/A');
                const items = getTransactionItems(tx);
                return `<tr><td>${new Date(tx.date).toLocaleDateString()}</td><td>${name}</td><td>${tx.type}</td><td>${getItemNames(items)}</td><td>${getItemQuantitySummary(items)}</td><td>${formatAmount(tx.total)}</td><td>${formatAmount(tx.paid)}</td><td>${formatAmount(tx.remaining)}</td><td><button class="btn btn-primary btn-sm" onclick="printTransaction(${tx.id})"><i class="fa-solid fa-print"></i>Print</button> <button class="btn btn-primary btn-sm" onclick="deleteTransaction(${tx.id}, 'transactions')"><i class="fa-solid fa-trash"></i>Del</button></td></tr>`;
            }).join('') || '<tr><td colspan="8">No transactions found</td></tr>'}</tbody>
        </table>
        ${renderTablePagination('transactions', state.transactions.length, 'transactions')}
    `;
}

async function deleteTransaction(id, panel = 'transactions') {
    if (!confirm('Delete record?')) return;
    await fetch(apiUrl + '/transactions/delete/' + id, { method: 'POST' });
    await loadData();

    if (panel === 'purchase') {
        renderSale('purchase');
        return;
    }

    renderTransactions();
}

function renderPendingPayments() {
    const pendingSales = state.transactions.filter(tx => tx.type === 'sale' && parseAmount(tx.remaining) > 0);
    const pendingSalesPage = getPaginatedRows(pendingSales, 'pending_payments');
    document.getElementById('posContent').innerHTML = `
        <h5>Pending Payments</h5>
        ${renderTableControls('pending_payments')}
        <table class="table table-sm">
            <thead><tr><th>Date</th><th>Customer</th><th>Mobile</th><th>Items</th><th>Total</th><th>Paid</th><th>Remaining</th><th>Actions</th></tr></thead>
            <tbody>${pendingSalesPage.rows.map(tx => {
                const customer = getCustomer(tx.customer_id);
                return `<tr><td>${new Date(tx.date).toLocaleDateString()}</td><td>${customer?.name || 'N/A'}</td><td>${customer?.mobile || 'N/A'}</td><td>${getItemNames(getTransactionItems(tx))}</td><td>${formatAmount(tx.total)}</td><td>${formatAmount(tx.paid)}</td><td>${formatAmount(tx.remaining)}</td><td><button class="btn btn-sm btn-success" onclick="openReceivePaymentForm(${tx.id})"><i class="fa-solid fa-receipt"></i>Receive</button> <button class="btn btn-primary btn-sm" onclick="printTransaction(${tx.id})"><i class="fa-solid fa-print"></i>Print</button> <button class="btn btn-sm btn-success" onclick="openPendingPaymentWhatsapp(${tx.id})"><i class="fa-brands fa-whatsapp"></i>WhatsApp</button></td></tr>`;
            }).join('') || '<tr><td colspan="8">No pending payments found</td></tr>'}</tbody>
        </table>
        ${renderTablePagination('pending_payments', pendingSales.length, 'records')}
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

function renderPendingPurchases() {
    const pendingPurchases = state.transactions.filter(tx => tx.type === 'advance_purchase');
    const paymentReceipts = state.transactions.filter(tx => tx.type === 'advance_payment');
    const pendingPurchasesPage = getPaginatedRows(pendingPurchases, 'pending_purchases');
    const paymentReceiptsPage = getPaginatedRows(paymentReceipts, 'purchase_receipts');
    document.getElementById('posContent').innerHTML = `
        <h5>Pending Purchases</h5>
        ${renderTableControls('pending_purchases')}
        <table class="table table-sm">
            <thead><tr><th>Date</th><th>Supplier</th><th>Items</th><th>Total</th><th>Paid</th><th>Remaining</th><th>Actions</th></tr></thead>
            <tbody>${pendingPurchasesPage.rows.map(tx => {
                const company = getCompany(tx.company_id);
                const payButton = parseAmount(tx.remaining) > 0
                    ? `<button class="btn btn-sm btn-success" onclick="openPurchasePaymentForm(${tx.id})">Pay</button>`
                    : `<button class="btn btn-sm btn-secondary" disabled>Paid</button>`;
                return `<tr><td>${new Date(tx.date).toLocaleDateString()}</td><td>${company?.name || 'N/A'}</td><td>${getItemNames(getTransactionItems(tx))}</td><td>${formatAmount(tx.total)}</td><td>${formatAmount(tx.paid)}</td><td>${formatAmount(tx.remaining)}</td><td>${payButton} <button class="btn btn-primary btn-sm" onclick="printTransaction(${tx.id})"><i class="fa-solid fa-print"></i>Print</button></td></tr>`;
            }).join('') || '<tr><td colspan="7">No pending purchases</td></tr>'}</tbody>
        </table>
        ${renderTablePagination('pending_purchases', pendingPurchases.length, 'records')}
        <h5 class="mt-4">Purchase Payment Receipts</h5>
        ${renderTableControls('purchase_receipts')}
        <table class="table table-sm">
            <thead><tr><th>Date</th><th>Supplier</th><th>Items</th><th>Paid</th><th>Remaining</th><th>Action</th></tr></thead>
            <tbody>${paymentReceiptsPage.rows.map(tx => `<tr><td>${new Date(tx.date).toLocaleDateString()}</td><td>${getCompany(tx.company_id)?.name || 'N/A'}</td><td>${getItemNames(getTransactionItems(tx))}</td><td>${formatAmount(tx.paid)}</td><td>${formatAmount(tx.remaining)}</td><td><button class="btn btn-primary btn-sm" onclick="printTransaction(${tx.id})"><i class="fa-solid fa-print"></i>Print Receipt</button></td></tr>`).join('') || '<tr><td colspan="6">No purchase payment receipts yet</td></tr>'}</tbody>
        </table>
        ${renderTablePagination('purchase_receipts', paymentReceipts.length, 'receipts')}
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
    const receiptDate = date ? new Date(date).toLocaleDateString() : new Date().toLocaleDateString();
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
        </style>
    </head>
    <body>
        <div class="center">
            <h2>Construction POS</h2>
            <p>Payment Receipt</p>
            <p>Date: ${receiptDate}</p>
        </div>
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
    const receiptDate = date ? new Date(date).toLocaleDateString() : new Date().toLocaleDateString();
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
        </style>
    </head>
    <body>
        <div class="center">
            <h2>Construction POS</h2>
            <p>Purchase Payment Receipt</p>
            <p>Date: ${receiptDate}</p>
        </div>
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
        <div class="mb-3">
            <button class="btn btn-sm btn-secondary" onclick="loadReport('today')">Today</button>
            <button class="btn btn-sm btn-secondary" onclick="loadReport('week')">Week</button>
            <button class="btn btn-sm btn-secondary" onclick="loadReport('month')">Month</button>
            <button class="btn btn-sm btn-secondary" onclick="loadReport('year')">Year</button>
        </div>
        <div id="reportArea" class="mt-3"></div>
    `;

    if (currentReportData) {
        renderReportArea();
        return;
    }

    loadReport('week');
}

async function loadReport(period) {
    currentReportPeriod = period;
    const data = await fetch(apiUrl + '/report/' + period + '?api=1', { headers: { 'Accept': 'application/json' } }).then(response => response.json());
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
    const salesPage = getPaginatedRows(data.salesRows || [], 'report_sales');
    const purchasePage = getPaginatedRows(data.purchaseRows || [], 'report_purchases');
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
            <div class="col-md-6">
                <div class="card">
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
                        ${renderTablePagination('report_sales', (data.salesRows || []).length, 'rows')}
                    </div>
                </div>
            </div>
            <div class="col-md-6">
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
                        ${renderTablePagination('report_purchases', (data.purchaseRows || []).length, 'rows')}
                    </div>
                </div>
            </div>
        </div>
    `;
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

function renderCurrentPanel() {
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
        case 'products': renderProducts(); break;
        case 'companies': renderCompanies(); break;
        case 'customers': renderCustomers(); break;
        case 'sale': renderSale('sale'); break;
        case 'purchase': renderSale('purchase'); break;
        case 'transactions': renderTransactions(); break;
        case 'pending-payments': renderPendingPayments(); break;
        case 'pending-purchases': renderPendingPurchases(); break;
        case 'report': renderReports(); break;
        default: renderDashboard();
    }

    const activeId = activeMap[currentPanel] || 'navDashboard';
    document.querySelectorAll('#posTabs .nav-link').forEach(link => link.classList.remove('active'));
    document.getElementById(activeId)?.classList.add('active');
}

init();
</script>
<?= $this->endSection() ?>
