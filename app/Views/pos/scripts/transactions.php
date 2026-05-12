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

async function renderSalesList() {
    const result = await fetchServerPage('/transactions?type=sale', 'sale_list');

    document.getElementById('posContent').innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0">Sales</h5>
            <button class="btn btn-success btn-sm" onclick="currentPanel='sale'; renderCurrentPanel()"><i class="fa fa-plus"></i> New Sale</button>
        </div>
        ${renderTableControls('sale_list')}
        <table class="table table-sm">
            <thead><tr><th style="cursor:pointer" onclick="handleSort('sale_list', 'date')">Date ${getSortIcon('sale_list', 'date')}</th><th style="cursor:pointer" onclick="handleSort('sale_list', 'customer_name')">Customer ${getSortIcon('sale_list', 'customer_name')}</th><th>Items</th><th style="cursor:pointer" onclick="handleSort('sale_list', 'total')">Total ${getSortIcon('sale_list', 'total')}</th><th style="cursor:pointer" onclick="handleSort('sale_list', 'paid')">Paid ${getSortIcon('sale_list', 'paid')}</th><th style="cursor:pointer" onclick="handleSort('sale_list', 'remaining')">Remaining ${getSortIcon('sale_list', 'remaining')}</th><th>Delivery</th><th>Actions</th></tr></thead>
            <tbody>${result.data.map(tx => {
                const items = getTransactionItems(tx);
                const deliveryInfo = tx.pre_booking ? `<span class="badge bg-info text-dark">Pre-Booking</span><br><small>${tx.delivery_date || 'N/A'}</small>` : 'N/A';
                return `<tr><td>${formatSiteDate(tx.date)}</td><td>${tx.customer_name || getCustomer(tx.customer_id)?.name || 'N/A'}</td><td>${getItemNames(items)}</td><td>${formatAmount(tx.total)}</td><td>${formatAmount(tx.paid)}</td><td>${formatAmount(tx.remaining)}</td><td>${deliveryInfo}</td><td><button class="btn btn-primary btn-sm" onclick="printTransaction(${tx.id})"><i class="fa-solid fa-print"></i>Print</button> <button class="btn btn-primary btn-sm" onclick="deleteTransaction(${tx.id}, 'sales-list')"><i class="fa-solid fa-trash"></i>Del</button></td></tr>`;
            }).join('') || '<tr><td colspan="8">No sales found</td></tr>'}</tbody>
        </table>
        ${buildPaginationHtml('sale_list', result.pagination, result.data.length, 'sales')}
    `;
}

async function renderPurchasesList() {
    const result = await fetchServerPage('/transactions?type=advance_purchase', 'purchase_list');

    document.getElementById('posContent').innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0">Purchases</h5>
            <button class="btn btn-success btn-sm" onclick="currentPanel='purchase'; renderCurrentPanel()"><i class="fa fa-plus"></i> New Purchase</button>
        </div>
        ${renderTableControls('purchase_list')}
        <table class="table table-sm">
            <thead><tr><th style="cursor:pointer" onclick="handleSort('purchase_list', 'date')">Date ${getSortIcon('purchase_list', 'date')}</th><th style="cursor:pointer" onclick="handleSort('purchase_list', 'company_name')">Supplier ${getSortIcon('purchase_list', 'company_name')}</th><th>Items</th><th style="cursor:pointer" onclick="handleSort('purchase_list', 'total')">Total ${getSortIcon('purchase_list', 'total')}</th><th style="cursor:pointer" onclick="handleSort('purchase_list', 'paid')">Paid ${getSortIcon('purchase_list', 'paid')}</th><th style="cursor:pointer" onclick="handleSort('purchase_list', 'remaining')">Remaining ${getSortIcon('purchase_list', 'remaining')}</th><th>Actions</th></tr></thead>
            <tbody>${result.data.map(tx => {
                const items = getTransactionItems(tx);
                return `<tr><td>${formatSiteDate(tx.date)}</td><td>${tx.company_name || getCompany(tx.company_id)?.name || 'N/A'}</td><td>${getItemNames(items)}</td><td>${formatAmount(tx.total)}</td><td>${formatAmount(tx.paid)}</td><td>${formatAmount(tx.remaining)}</td><td><button class="btn btn-primary btn-sm" onclick="printTransaction(${tx.id})"><i class="fa-solid fa-print"></i>Print</button> <button class="btn btn-primary btn-sm" onclick="deleteTransaction(${tx.id}, 'purchases-list')"><i class="fa-solid fa-trash"></i>Del</button></td></tr>`;
            }).join('') || '<tr><td colspan="7">No purchases found</td></tr>'}</tbody>
        </table>
        ${buildPaginationHtml('purchase_list', result.pagination, result.data.length, 'purchases')}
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

    if (panel === 'sales-list') {
        renderSalesList();
        return;
    }

    if (panel === 'purchases-list') {
        renderPurchasesList();
        return;
    }

    renderTransactions();
}
