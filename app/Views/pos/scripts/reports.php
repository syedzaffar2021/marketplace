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
    
    // Update active button UI
    document.querySelectorAll('#reportPeriodButtons button').forEach(btn => {
        btn.classList.toggle('active', btn.getAttribute('onclick')?.includes(`'${period}'`));
    });
    const display = document.getElementById('reportPeriodDisplay');
    if (display) display.innerText = period;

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
                        <p class="mb-2">Transactions: ${(data.purchase || []).length} | Paid: Rs ${formatAmount(totalPurchasesPaid)} | Pending: Rs ${formatAmount(totalPurchasesPending)}</p>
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
