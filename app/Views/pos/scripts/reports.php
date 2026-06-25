function renderReports() {
    document.getElementById('posContent').innerHTML = `
        <div class="mb-3 d-flex justify-content-between align-items-center">
            <div class="btn-group" id="reportPeriodButtons">
                <button class="btn btn-sm btn-outline-secondary ${currentReportPeriod === 'today' ? 'active' : ''}" onclick="loadReport('today')">Today</button>
                <button class="btn btn-sm btn-outline-secondary ${currentReportPeriod === 'week' ? 'active' : ''}" onclick="loadReport('week')">Week</button>
                <button class="btn btn-sm btn-outline-secondary ${currentReportPeriod === 'month' ? 'active' : ''}" onclick="loadReport('month')">Month</button>
                <button class="btn btn-sm btn-outline-secondary ${currentReportPeriod === 'year' ? 'active' : ''}" onclick="loadReport('year')">Year</button>
            </div>
            <div class="small text-muted">Current Period: <span id="reportPeriodDisplay" class="text-capitalize">${currentReportPeriod}</span></div>
        </div>
        <div class="card mb-3">
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-md-4">
                        <label class="small text-muted">Filter by Customer (Search & Select)</label>
                        <input type="text" class="form-control form-control-sm mb-1" placeholder="Type to search customer..." oninput="filterReportSelect(this, 'reportCustomer')">
                        <select class="form-control form-control-sm" id="reportCustomer" onchange="loadReport(currentReportPeriod)">
                            <option value="">All Customers</option>
                            ${state.customers.map(c => `<option value="${c.id}">${c.name}</option>`).join('')}
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="small text-muted">Filter by Supplier (Search & Select)</label>
                        <input type="text" class="form-control form-control-sm mb-1" placeholder="Type to search supplier..." oninput="filterReportSelect(this, 'reportSupplier')">
                        <select class="form-control form-control-sm" id="reportSupplier" onchange="loadReport(currentReportPeriod)">
                            <option value="">All Suppliers</option>
                            ${state.companies.map(c => `<option value="${c.id}">${c.name}</option>`).join('')}
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="small text-muted">Filter by Product (Search & Select)</label>
                        <input type="text" class="form-control form-control-sm mb-1" placeholder="Type to search product..." oninput="filterReportSelect(this, 'reportProduct')">
                        <select class="form-control form-control-sm" id="reportProduct" onchange="loadReport(currentReportPeriod)">
                            <option value="">All Products</option>
                            ${state.products.map(p => `<option value="${p.id}">${p.name}</option>`).join('')}
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="small text-muted">Filter by Date Range</label>
                        <div class="input-group input-group-sm">
                            <input type="date" class="form-control" id="reportDateFrom" onchange="loadReport(currentReportPeriod)">
                            <input type="date" class="form-control" id="reportDateTo" onchange="loadReport(currentReportPeriod)">
                            <button class="btn btn-outline-secondary" type="button" onclick="clearReportDateRange()" title="Clear date range"><i class="fa fa-times"></i></button>
                        </div>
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

function clearReportDateRange() {
    const fromEl = document.getElementById('reportDateFrom');
    const toEl = document.getElementById('reportDateTo');
    if (fromEl) fromEl.value = '';
    if (toEl) toEl.value = '';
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
    try {
        localStorage.setItem('posReportPeriod', period);
    } catch (e) { /* ignore */ }

    // Update active button UI
    document.querySelectorAll('#reportPeriodButtons button').forEach(btn => {
        btn.classList.toggle('active', btn.getAttribute('onclick')?.includes(`'${period}'`));
    });
    const display = document.getElementById('reportPeriodDisplay');
    if (display) display.innerText = period;

    const customerId = document.getElementById('reportCustomer')?.value || '';
    const companyId = document.getElementById('reportSupplier')?.value || '';
    const productId = document.getElementById('reportProduct')?.value || '';
    const dateFrom = document.getElementById('reportDateFrom')?.value || '';
    const dateTo = document.getElementById('reportDateTo')?.value || '';
    
    let url = `${apiUrl}/report/${period}?api=1`;
    if (customerId) url += `&customer_id=${customerId}`;
    if (companyId) url += `&company_id=${companyId}`;
    if (productId) url += `&product_id=${productId}`;
    if (dateFrom) url += `&date_from=${dateFrom}`;
    if (dateTo) url += `&date_to=${dateTo}`;
    
    const data = await fetch(url, { headers: { 'Accept': 'application/json' } }).then(response => response.json());
    const salesRows = buildGroupedRows(data.sale || [], 'sale');
    const purchaseRows = buildGroupedRows(data.purchase || [], 'purchase');
    const saleProductRows = buildProductSummaryRows(data.sale || []);
    const purchaseProductRows = buildProductSummaryRows(data.purchase || []);
    
    currentReportData = {
        ...data,
        salesRows,
        purchaseRows,
        saleProductRows,
        purchaseProductRows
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
    const saleProductPage = getClientPaginatedRows(data.saleProductRows || [], 'report_sale_product_summary');
    const purchaseProductPage = getClientPaginatedRows(data.purchaseProductRows || [], 'report_purchase_product_summary');
    const totalSales = (data.sale || []).reduce((carry, item) => carry + parseAmount(item.total), 0);
    const totalSalesPaid = (data.sale || []).reduce((carry, item) => carry + parseAmount(item.paid), 0);
    const totalPurchases = (data.purchase || []).reduce((carry, item) => carry + parseAmount(item.total), 0);
    const totalPurchasesPaid = (data.purchase || []).reduce((carry, item) => carry + parseAmount(item.paid), 0);
    const totalPayments = (data.payments || []).reduce((carry, item) => carry + parseAmount(item.paid), 0);
    const totalSalesPending = (data.sale || []).reduce((carry, item) => carry + parseAmount(item.remaining), 0);
    const totalPurchasesPending = (data.purchase || []).reduce((carry, item) => carry + parseAmount(item.remaining), 0);

    document.getElementById('reportArea').innerHTML = `
        <div class="row mb-3">
            <div class="col-md-3"><div class="alert alert-info"><small>Sales Total</small><br>Rs ${formatAmount(totalSales)}</div></div>
            <div class="col-md-3"><div class="alert alert-success"><small>Purchases Total</small><br>Rs ${formatAmount(totalPurchases)}</div></div>
            <div class="col-md-3"><div class="alert alert-warning"><small>Payments Received</small><br>Rs ${formatAmount(totalPayments)}</div></div>
            <div class="col-md-3"><div class="alert alert-danger"><small>Pending (Credit)</small><br>Rs ${formatAmount(totalSalesPending + totalPurchasesPending)}</div></div>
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
                        <p class="mb-2">Transactions: ${(data.sale || []).length} | Paid: Rs ${formatAmount(totalSalesPaid)} | Pending: Rs ${formatAmount(totalSalesPending)}</p>
                        <table class="table table-sm">
                            <thead><tr><th>Date</th><th>Txn #</th><th>Customer</th><th>Items</th><th>Quantity</th><th>Total</th><th>Paid</th><th>Remaining</th></tr></thead>
                            <tbody>${salesPage.rows.map(row => `<tr><td>${row.date}</td><td>${row.count}</td><td>${row.parties.join(', ') || 'N/A'}</td><td>${getItemNames(row.items)}</td><td>${getItemQuantitySummary(row.items)}</td><td>${formatAmount(row.total)}</td><td>${formatAmount(row.paid)}</td><td>${formatAmount(row.remaining)}</td></tr>`).join('') || '<tr><td colspan="8">No sales found for this period</td></tr>'}</tbody>
                            <tfoot>
                                <tr class="fw-bold bg-light">
                                    <td colspan="5" class="text-end">Total</td>
                                    <td>${formatAmount(totalSales)}</td>
                                    <td>${formatAmount(totalSalesPaid)}</td>
                                    <td>${formatAmount(totalSalesPending)}</td>
                                </tr>
                            </tfoot>
                        </table>
                        ${buildPaginationHtml('report_sales', salesPage.pagination, salesPage.rows.length, 'rows')}
                    </div>
                </div>
            </div>
            
            <div class="col-md-12">
                <div class="card mb-5">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h5 class="mb-0">Purchase Report</h5>
                            <div>
                                <button class="btn btn-sm btn-outline-primary" onclick="printReportSection('purchase')"><i class="fa-solid fa-print"></i>Print</button>
                                <button class="btn btn-sm btn-outline-success" onclick="downloadReportSection('purchase')"><i class="fa-solid fa-download"></i>Download CSV</button>
                            </div>
                        </div>
                        <p class="mb-2">Transactions: ${(data.purchase || []).length} | Paid: Rs ${formatAmount(totalPurchasesPaid)} | Pending: Rs ${formatAmount(totalPurchasesPending)}</p>
                        <table class="table table-sm">
                            <thead><tr><th>Date</th><th>Txn #</th><th>Supplier</th><th>Items</th><th>Quantity</th><th>Total</th><th>Paid</th><th>Remaining</th></tr></thead>
                            <tbody>${purchasePage.rows.map(row => `<tr><td>${row.date}</td><td>${row.count}</td><td>${row.parties.join(', ') || 'N/A'}</td><td>${getItemNames(row.items)}</td><td>${getItemQuantitySummary(row.items)}</td><td>${formatAmount(row.total)}</td><td>${formatAmount(row.paid)}</td><td>${formatAmount(row.remaining)}</td></tr>`).join('') || '<tr><td colspan="8">No purchases found for this period</td></tr>'}</tbody>
                            <tfoot>
                                <tr class="fw-bold bg-light">
                                    <td colspan="5" class="text-end">Total</td>
                                    <td>${formatAmount(totalPurchases)}</td>
                                    <td>${formatAmount(totalPurchasesPaid)}</td>
                                    <td>${formatAmount(totalPurchasesPending)}</td>
                                </tr>
                            </tfoot>
                        </table>
                        ${buildPaginationHtml('report_purchases', purchasePage.pagination, purchasePage.rows.length, 'rows')}
                    </div>
                </div>
            </div>

            <div class="col-md-12">
                <div class="card mb-5">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h5 class="mb-0">Sale Report by Products</h5>
                            <div>
                                <button class="btn btn-sm btn-outline-primary" onclick="printReportSection('sale_product')"><i class="fa-solid fa-print"></i>Print</button>
                                <button class="btn btn-sm btn-outline-success" onclick="downloadReportSection('sale_product')"><i class="fa-solid fa-download"></i>Download CSV</button>
                            </div>
                        </div>
                        <p class="mb-2">Unique Products Sold: ${(data.saleProductRows || []).length}</p>
                        <table class="table table-sm">
                            <thead><tr><th>Product Name</th><th>Quantity</th><th>Unit</th><th>Total Amount</th></tr></thead>
                            <tbody>${saleProductPage.rows.map(row => `<tr><td>${row.product_name}</td><td>${formatAmount(row.quantity)}</td><td>${row.unit}</td><td>${formatAmount(row.total)}</td></tr>`).join('') || '<tr><td colspan="4">No product sales found for this period</td></tr>'}</tbody>
                        </table>
                        ${buildPaginationHtml('report_sale_product_summary', saleProductPage.pagination, saleProductPage.rows.length, 'rows')}
                    </div>
                </div>
            </div>

            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h5 class="mb-0">Purchase Report by Products</h5>
                            <div>
                                <button class="btn btn-sm btn-outline-primary" onclick="printReportSection('purchase_product')"><i class="fa-solid fa-print"></i>Print</button>
                                <button class="btn btn-sm btn-outline-success" onclick="downloadReportSection('purchase_product')"><i class="fa-solid fa-download"></i>Download CSV</button>
                            </div>
                        </div>
                        <p class="mb-2">Unique Products Purchased: ${(data.purchaseProductRows || []).length}</p>
                        <table class="table table-sm">
                            <thead><tr><th>Product Name</th><th>Quantity</th><th>Unit</th><th>Total Amount</th></tr></thead>
                            <tbody>${purchaseProductPage.rows.map(row => `<tr><td>${row.product_name}</td><td>${formatAmount(row.quantity)}</td><td>${row.unit}</td><td>${formatAmount(row.total)}</td></tr>`).join('') || '<tr><td colspan="4">No product purchases found for this period</td></tr>'}</tbody>
                        </table>
                        ${buildPaginationHtml('report_purchase_product_summary', purchaseProductPage.pagination, purchaseProductPage.rows.length, 'rows')}
                    </div>
                </div>
            </div>
        </div>
    `;
}

// --- Product Methods ---

function buildProductSummaryRows(transactions) {
    const totals = new Map();
    transactions.forEach(tx => {
        getTransactionItems(tx).forEach(item => {
            const key = String(item.product_id || item.product_name);
            const current = totals.get(key) || {
                product_id: item.product_id,
                product_name: item.product_name,
                quantity: 0,
                unit: item.unit || '',
                total: 0
            };
            current.quantity += parseAmount(item.quantity);
            current.total += parseAmount(item.total);
            totals.set(key, current);
        });
    });

    return Array.from(totals.values()).sort((a, b) => b.total - a.total);
}

function printReportSection(type) {
    if (!currentReportData) return;

    let rows = [];
    let title = '';
    let headers = '';
    let rowMapper = null;

    if (type === 'sale_product' || type === 'purchase_product') {
        rows = type === 'sale_product' ? currentReportData.saleProductRows : currentReportData.purchaseProductRows;
        title = type === 'sale_product' ? 'Sale Report by Products' : 'Purchase Report by Products';
        headers = '<tr><th>Product Name</th><th>Quantity</th><th>Unit</th><th>Total Amount</th></tr>';
        rowMapper = row => `<tr><td>${row.product_name}</td><td>${formatAmount(row.quantity)}</td><td>${row.unit}</td><td>${formatAmount(row.total)}</td></tr>`;
    } else {
        rows = type === 'sale' ? currentReportData.salesRows : currentReportData.purchaseRows;
        title = type === 'sale' ? 'Sales Report' : 'Purchase Report';
        const partyHeader = type === 'sale' ? 'Customer' : 'Supplier';
        headers = `<tr><th>Date</th><th>Txn #</th><th>${partyHeader}</th><th>Items</th><th>Quantity</th><th>Total</th><th>Paid</th><th>Remaining</th></tr>`;
        rowMapper = row => `<tr><td>${row.date}</td><td>${row.count}</td><td>${row.parties.join(', ') || 'N/A'}</td><td>${getItemNames(row.items)}</td><td>${getItemQuantitySummary(row.items)}</td><td>${formatAmount(row.total)}</td><td>${formatAmount(row.paid)}</td><td>${formatAmount(row.remaining)}</td></tr>`;
    }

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
            <thead>${headers}</thead>
            <tbody>${rows.map(rowMapper).join('')}</tbody>
        </table>
    </body>
    </html>
    `;

    printHtml(html);
}

function downloadReportSection(type) {
    if (!currentReportData) return;

    let rows = [];
    let title = '';
    let csv = '';

    if (type === 'sale_product' || type === 'purchase_product') {
        rows = type === 'sale_product' ? currentReportData.saleProductRows : currentReportData.purchaseProductRows;
        title = type === 'sale_product' ? 'sale-product-summary' : 'purchase-product-summary';
        const lines = [['Product Name', 'Quantity', 'Unit', 'Total Amount'].join(',')];
        rows.forEach(row => {
            lines.push([
                `"${row.product_name.replace(/"/g, '""')}"`,
                formatAmount(row.quantity),
                `"${row.unit.replace(/"/g, '""')}"`,
                formatAmount(row.total)
            ].join(','));
        });
        csv = lines.join('\n');
    } else {
        rows = type === 'sale' ? currentReportData.salesRows : currentReportData.purchaseRows;
        title = type === 'sale' ? 'sales' : 'purchases';
        csv = buildReportCsv(rows, title, true);
    }

    downloadTextFile(`${title}-${currentReportPeriod}.csv`, csv, 'text/csv;charset=utf-8');
}
