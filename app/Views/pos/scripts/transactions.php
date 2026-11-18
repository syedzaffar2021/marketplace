async function renderTransactions() {
    const result = await fetchServerPage('/transactions', 'transactions');

    document.getElementById('posContent').innerHTML = `
        ${renderTableControls('transactions')}
        <table id="transactionsTable" class="table table-sm">
            <thead><tr><th style="cursor:pointer" onclick="handleSort('transactions', 'date')">Date ${getSortIcon('transactions', 'date')}</th><th>Customer/Supplier</th><th style="cursor:pointer" onclick="handleSort('transactions', 'type')">Type ${getSortIcon('transactions', 'type')}</th><th>Items</th><th style="cursor:pointer" onclick="handleSort('transactions', 'quantity')">Qty ${getSortIcon('transactions', 'quantity')}</th><th style="cursor:pointer" onclick="handleSort('transactions', 'total')">Total ${getSortIcon('transactions', 'total')}</th><th style="cursor:pointer" onclick="handleSort('transactions', 'paid')">Paid ${getSortIcon('transactions', 'paid')}</th><th style="cursor:pointer" onclick="handleSort('transactions', 'remaining')">Remaining ${getSortIcon('transactions', 'remaining')}</th><th>Action</th></tr></thead>
            <tbody>${result.data.map(tx => {
                const isSale = ['sale', 'payment_received'].includes(tx.type);
                const party = isSale ? (tx.customer_name || 'Walk-in') : (tx.company_name || 'N/A');
                const deliveryInfo = tx.pre_booking ? `<small class="text-info">Booking: ${tx.delivery_date || 'N/A'}</small>` : '';
                const deleteBtn = (isSale ? can('pos.sale.delete') : can('pos.purchase.delete')) 
                    ? `<button class="btn btn-primary btn-sm" onclick="deleteTransaction(${tx.id})"><i class="fa-solid fa-trash"></i></button>`
                    : '';
                const editBtn = (isSale ? can('pos.sale.edit') : can('pos.purchase.edit'))
                    ? `<button class="btn btn-warning btn-sm" onclick="editTransaction(${tx.id}, '${tx.type}')"><i class="fa-solid fa-edit"></i></button>`
                    : '';
                const storefrontBadge = parseInt(tx.storefront_order, 10) ? '<span class="badge bg-success">Online</span> ' : '';
                return `<tr><td>${formatSiteDate(tx.date)}</td><td>${storefrontBadge}${party}<br>${deliveryInfo}</td><td>${(tx.type || '').replace('_', ' ').toUpperCase()}</td><td>${getItemNames(getTransactionItems(tx))}</td><td>${formatAmount(tx.quantity)}</td><td>${formatAmount(tx.total)}</td><td>${formatAmount(tx.paid)} ${paymentMethodBadge(tx.payment_method)}</td><td>${formatAmount(tx.remaining)}</td><td><button class="btn btn-primary btn-sm" onclick="printTransaction(${tx.id})"><i class="fa-solid fa-print"></i></button> ${editBtn} ${deleteBtn}</td></tr>`;
            }).join('') || '<tr><td colspan="9">No transactions found</td></tr>'}</tbody>
        </table>
        ${buildPaginationHtml('transactions', result.pagination, result.data.length, 'transactions')}
    `;
}

async function renderSalesList() {
    const result = await fetchServerPage('/transactions?type=sale', 'sale_list');
    const preBookingOnly = !!(filterState['sale_list'] && filterState['sale_list'].pre_booking);

    // Filter if pre-booking only
    const filteredData = preBookingOnly ? result.data.filter(tx => parseInt(tx.pre_booking, 10) === 1) : result.data;

    document.getElementById('posContent').innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0">Sales</h5>
            <div>
                <button class="btn btn-info btn-sm" onclick="togglePreBookingFilter('sale_list')"><i class="fa fa-filter"></i> ${preBookingOnly ? 'All' : 'Pre-Booking'}</button>
                ${can('pos.sale.create') ? `<button class="btn btn-primary btn-sm" onclick="currentPanel='sale'; renderCurrentPanel()"><i class="fa fa-plus"></i> New Sale</button>` : ''}
            </div>
        </div>
        ${renderTableControls('sale_list')}
        <table class="table table-sm">
            <thead><tr><th style="cursor:pointer" onclick="handleSort('sale_list', 'date')">Date ${getSortIcon('sale_list', 'date')}</th><th style="cursor:pointer" onclick="handleSort('sale_list', 'customer_name')">Customer ${getSortIcon('sale_list', 'customer_name')}</th><th>Items</th><th style="cursor:pointer" onclick="handleSort('sale_list', 'total')">Total ${getSortIcon('sale_list', 'total')}</th><th style="cursor:pointer" onclick="handleSort('sale_list', 'paid')">Paid ${getSortIcon('sale_list', 'paid')}</th><th style="cursor:pointer" onclick="handleSort('sale_list', 'remaining')">Remaining ${getSortIcon('sale_list', 'remaining')}</th><th>Booking Status</th><th>Actions</th></tr></thead>
            <tbody>${filteredData.map(tx => {
                const items = getTransactionItems(tx);
                let deliveryBadge = 'N/A';
                let completeBtn = '';
                if (tx.pre_booking) {
                    const status = tx.delivery_status || 'pending';
                    const statusBadge = status === 'completed' ? '<span class="badge bg-success">Completed</span>' : '<span class="badge bg-warning text-dark">Pending</span>';
                    deliveryBadge = `${statusBadge}<br><small>${tx.delivery_date || 'N/A'}</small>`;
                    if (status === 'pending' && can('pos.sale.edit')) {
                        completeBtn = `<button class="btn btn-primary btn-sm" onclick="completePreBooking(${tx.id})"><i class="fa-solid fa-check"></i>Complete</button> `;
                    }
                }
                const delBtn = can('pos.sale.delete') ? `<button class="btn btn-primary btn-sm" onclick="deleteTransaction(${tx.id}, 'sales-list')"><i class="fa-solid fa-trash"></i>Del</button>` : '';
                const editBtn = can('pos.sale.edit') ? `<button class="btn btn-warning btn-sm" onclick="editTransaction(${tx.id}, 'sale')"><i class="fa-solid fa-edit"></i>Edit</button>` : '';
                const storefrontBadge = parseInt(tx.storefront_order, 10) ? '<span class="badge bg-success">Online</span> ' : '';
                return `<tr><td>${formatSiteDate(tx.date)}</td><td>${storefrontBadge}${tx.customer_name || getCustomer(tx.customer_id)?.name || 'Walk-in'}</td><td>${getItemNames(items)}</td><td>${formatAmount(tx.total)}</td><td>${formatAmount(tx.paid)} ${paymentMethodBadge(tx.payment_method)}</td><td>${formatAmount(tx.remaining)}</td><td>${deliveryBadge}</td><td>${completeBtn}<button class="btn btn-primary btn-sm" onclick="printTransaction(${tx.id})"><i class="fa-solid fa-print"></i>Print</button> <button class="btn btn-success btn-sm" onclick="sendSaleWhatsapp(${tx.id})"><i class="fa-brands fa-whatsapp"></i>WhatsApp</button> ${editBtn} ${delBtn}</td></tr>`;
            }).join('') || '<tr><td colspan="8">No sales found</td></tr>'}</tbody>
        </table>
        ${buildPaginationHtml('sale_list', result.pagination, filteredData.length, 'sales')}
    `;
}

function togglePreBookingFilter(tableId) {
    if (!filterState[tableId]) {
        filterState[tableId] = {};
    }
    if (filterState[tableId].pre_booking) {
        delete filterState[tableId].pre_booking;
    } else {
        filterState[tableId].pre_booking = 1;
    }
    paginationState[tableId] = 1;
    renderSalesList();
}

async function completePreBooking(txId) {
    if (!(await posConfirm('Mark this pre-booking as complete?'))) return;
    const resp = await fetch(apiUrl + '/transactions/complete/' + txId, {
        method: 'POST',
        headers: { 'Accept': 'application/json' }
    });
    const result = await resp.json().catch(() => ({}));
    if (!resp.ok || result.success === false) {
        posToast('Error: ' + (result.message || 'Failed to complete pre-booking'), 'error');
        return;
    }
    await loadData();
    renderSalesList();
}

async function editTransaction(id, type) {
    currentEditTxId = id;
    if (type === 'sale') {
        currentPanel = 'sale';
    } else if (type === 'purchase' || type === 'advance_purchase') {
        currentPanel = 'purchase';
    } else {
        posToast('This transaction type cannot be edited directly.', 'error');
        currentEditTxId = null;
        return;
    }
    renderCurrentPanel();
}

async function renderPurchasesList() {
    const result = await fetchServerPage('/transactions?type=advance_purchase', 'purchase_list');

    document.getElementById('posContent').innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0">Purchases</h5>
            ${can('pos.purchase.create') ? `<button class="btn btn-primary btn-sm" onclick="currentPanel='purchase'; renderCurrentPanel()"><i class="fa fa-plus"></i> New Purchase</button>` : ''}
        </div>
        ${renderTableControls('purchase_list')}
        <table class="table table-sm">
            <thead><tr><th style="cursor:pointer" onclick="handleSort('purchase_list', 'date')">Date ${getSortIcon('purchase_list', 'date')}</th><th style="cursor:pointer" onclick="handleSort('purchase_list', 'company_name')">Supplier ${getSortIcon('purchase_list', 'company_name')}</th><th>Items</th><th style="cursor:pointer" onclick="handleSort('purchase_list', 'total')">Total ${getSortIcon('purchase_list', 'total')}</th><th style="cursor:pointer" onclick="handleSort('purchase_list', 'paid')">Paid ${getSortIcon('purchase_list', 'paid')}</th><th style="cursor:pointer" onclick="handleSort('purchase_list', 'remaining')">Remaining ${getSortIcon('purchase_list', 'remaining')}</th><th>Actions</th></tr></thead>
            <tbody>${result.data.map(tx => {
                const items = getTransactionItems(tx);
                const delBtn = can('pos.purchase.delete') ? `<button class="btn btn-primary btn-sm" onclick="deleteTransaction(${tx.id}, 'purchases-list')"><i class="fa-solid fa-trash"></i>Del</button>` : '';
                const editBtn = can('pos.purchase.edit') ? `<button class="btn btn-warning btn-sm" onclick="editTransaction(${tx.id}, 'purchase')"><i class="fa-solid fa-edit"></i>Edit</button>` : '';
                return `<tr><td>${formatSiteDate(tx.date)}</td><td>${tx.company_name || getCompany(tx.company_id)?.name || 'N/A'}</td><td>${getItemNames(items)}</td><td>${formatAmount(tx.total)}</td><td>${formatAmount(tx.paid)} ${paymentMethodBadge(tx.payment_method)}</td><td>${formatAmount(tx.remaining)}</td><td><button class="btn btn-primary btn-sm" onclick="printTransaction(${tx.id})"><i class="fa-solid fa-print"></i>Print</button> ${editBtn} ${delBtn}</td></tr>`;
            }).join('') || '<tr><td colspan="7">No purchases found</td></tr>'}</tbody>
        </table>
        ${buildPaginationHtml('purchase_list', result.pagination, result.data.length, 'purchases')}
    `;
}

async function renderPendingPayments() {
    const result = await fetchServerPage('/transactions?type=sale&remaining_only=1', 'pending_payments');

    // Cache tx rows so openReceivePaymentForm can access them without state.transactions
    result.data.forEach(tx => { _pendingTxCache[tx.id] = tx; });

    document.getElementById('posContent').innerHTML = `
        <h5>Pending Payments</h5>
        ${renderTableControls('pending_payments')}
        <table class="table table-sm">
            <thead><tr><th style="cursor:pointer" onclick="handleSort('pending_payments', 'date')">Date ${getSortIcon('pending_payments', 'date')}</th><th style="cursor:pointer" onclick="handleSort('pending_payments', 'customer_name')">Customer ${getSortIcon('pending_payments', 'customer_name')}</th><th style="cursor:pointer" onclick="handleSort('pending_payments', 'customer_mobile')">Mobile ${getSortIcon('pending_payments', 'customer_mobile')}</th><th>Items</th><th style="cursor:pointer" onclick="handleSort('pending_payments', 'total')">Total ${getSortIcon('pending_payments', 'total')}</th><th style="cursor:pointer" onclick="handleSort('pending_payments', 'paid')">Paid ${getSortIcon('pending_payments', 'paid')}</th><th style="cursor:pointer" onclick="handleSort('pending_payments', 'remaining')">Remaining ${getSortIcon('pending_payments', 'remaining')}</th><th>Actions</th></tr></thead>
            <tbody>${result.data.map(tx => {
                let payButton = '';
                if (can('pos.sale.create')) {
                    payButton = parseAmount(tx.remaining) > 0
                        ? `<button class="btn btn-sm btn-primary" onclick="openReceivePaymentForm(${tx.id})">Receive</button>`
                        : `<button class="btn btn-sm btn-secondary" disabled>Paid</button>`;
                }
                return `<tr><td>${formatSiteDate(tx.date)}</td><td>${tx.customer_name || 'Walk-in'}</td><td>${tx.customer_mobile || '—'}</td><td>${getItemNames(getTransactionItems(tx))}</td><td>${formatAmount(tx.total)}</td><td>${formatAmount(tx.paid)} ${paymentMethodBadge(tx.payment_method)}</td><td>${formatAmount(tx.remaining)}</td><td>${payButton} <button class="btn btn-primary btn-sm" onclick="printTransaction(${tx.id})"><i class="fa-solid fa-print"></i>Print</button><button class="btn btn-sm btn-success" onclick="openPendingPaymentWhatsapp(${tx.id})"><i class="fa-brands fa-whatsapp"></i>WhatsApp</button></td></tr>`;
            }).join('') || '<tr><td colspan="8">No pending payments</td></tr>'}</tbody>
        </table>
        ${buildPaginationHtml('pending_payments', result.pagination, result.data.length, 'records')}
    `;
}

function openPendingPaymentWhatsapp(txId) {
    const tx = _pendingTxCache[txId];
    if (!tx) {
        posToast('Transaction data not loaded. Please refresh the page.', 'error');
        return;
    }

    const mobile = normalizeWhatsappNumber(tx.customer_mobile || '');
    if (!mobile) {
        posToast('Customer mobile number is missing or invalid.', 'error');
        return;
    }

    const customerName = tx.customer_name || 'Customer';
    const remaining = formatAmount(tx.remaining);
    const total = formatAmount(tx.total);
    const message = `Assalam o Alaikum ${customerName}, this is a reminder from ${posType === 'restaurant' ? 'our restaurant' : 'our POS'}. Your pending amount is Rs ${remaining} against invoice total Rs ${total}. Please clear the balance at your earliest convenience.`;
    const whatsappUrl = `https://web.whatsapp.com/send?phone=${encodeURIComponent(mobile)}&text=${encodeURIComponent(message)}`;
    window.open(whatsappUrl, '_blank', 'noopener');
}

async function sendCustomerHistoryWhatsapp(customerId, customerName, mobile, openingTotal = 0, openingPaid = 0) {
    const normalizedMobile = normalizeWhatsappNumber(mobile);
    if (!normalizedMobile) {
        posToast('Customer mobile number is missing or invalid.', 'error');
        return;
    }

    // Fetch all customer transactions from server
    let totalPurchases = parseAmount(openingTotal), totalPaid = parseAmount(openingPaid);
    try {
        // Force pagination branch by adding paginate=1 and use camelCase perPage
        const url = apiUrl + '/transactions?api=1&paginate=1&customer_id=' + customerId + '&perPage=10000';
        const resp = await fetch(url, { headers: { 'Accept': 'application/json' } });
        const data = await resp.json();
        if (!data) throw new Error('No data');
        const txList = Array.isArray(data.data) ? data.data : (Array.isArray(data) ? data : []);
        
        txList.forEach(tx => {
            // Extra safety: double check customer_id match in case server filter failed
            if (String(tx.customer_id) !== String(customerId)) return;

            // Only count total from original sales (to avoid double counting in payment records)
            if (tx.type === 'sale') {
                totalPurchases += parseAmount(tx.total);
            }
            // Count all payments made towards this customer's account
            totalPaid += parseAmount(tx.paid);
        });
    } catch (e) {
        console.error('WhatsApp history error:', e);
        posToast('Failed to load customer history.', 'error');
        return;
    }

    const balance = (totalPurchases - totalPaid).toFixed(2);
    const message = `Assalam o Alaikum ${customerName}, your account summary:\n\nTotal Purchases: Rs ${formatAmount(totalPurchases)}\nTotal Paid: Rs ${formatAmount(totalPaid)}\nCurrent Balance: Rs ${formatAmount(balance)}\n\nThank you for your business!`;

    const whatsappUrl = `https://web.whatsapp.com/send?phone=${encodeURIComponent(normalizedMobile)}&text=${encodeURIComponent(message)}`;
    window.open(whatsappUrl, '_blank', 'noopener');
}

async function renderPendingPurchases() {
    const pendingPurchasesPage = await fetchServerPage('/transactions?type=advance_purchase&remaining_only=1', 'pending_purchases');
    const paymentReceiptsPage = await fetchServerPage('/transactions?type=advance_payment', 'purchase_receipts');

    // Cache tx rows so openPurchasePaymentForm can access them
    pendingPurchasesPage.data.forEach(tx => { _pendingTxCache[tx.id] = tx; });

    document.getElementById('posContent').innerHTML = `
        <h5>Pending Purchases</h5>
        ${renderTableControls('pending_purchases')}
        <table class="table table-sm">
            <thead><tr><th style="cursor:pointer" onclick="handleSort('pending_purchases', 'date')">Date ${getSortIcon('pending_purchases', 'date')}</th><th style="cursor:pointer" onclick="handleSort('pending_purchases', 'company_name')">Supplier ${getSortIcon('pending_purchases', 'company_name')}</th><th>Items</th><th style="cursor:pointer" onclick="handleSort('pending_purchases', 'total')">Total ${getSortIcon('pending_purchases', 'total')}</th><th style="cursor:pointer" onclick="handleSort('pending_purchases', 'paid')">Paid ${getSortIcon('pending_purchases', 'paid')}</th><th style="cursor:pointer" onclick="handleSort('pending_purchases', 'remaining')">Remaining ${getSortIcon('pending_purchases', 'remaining')}</th><th>Actions</th></tr></thead>
            <tbody>${pendingPurchasesPage.data.map(tx => {
                const companyName = tx.company_name || getCompany(tx.company_id)?.name;
                let payButton = '';
                if (can('pos.purchase.create')) {
                    payButton = parseAmount(tx.remaining) > 0
                        ? `<button class="btn btn-sm btn-primary" onclick="openPurchasePaymentForm(${tx.id})">Pay</button>`
                        : `<button class="btn btn-sm btn-secondary" disabled>Paid</button>`;
                }
                return `<tr><td>${formatSiteDate(tx.date)}</td><td>${companyName || 'N/A'}</td><td>${getItemNames(getTransactionItems(tx))}</td><td>${formatAmount(tx.total)}</td><td>${formatAmount(tx.paid)} ${paymentMethodBadge(tx.payment_method)}</td><td>${formatAmount(tx.remaining)}</td><td>${payButton} <button class="btn btn-primary btn-sm" onclick="printTransaction(${tx.id})"><i class="fa-solid fa-print"></i>Print</button></td></tr>`;
            }).join('') || '<tr><td colspan="7">No pending purchases</td></tr>'}</tbody>
        </table>
        ${buildPaginationHtml('pending_purchases', pendingPurchasesPage.pagination, pendingPurchasesPage.data.length, 'records')}
        <h5 class="mt-4">Purchase Payment Receipts</h5>
        ${renderTableControls('purchase_receipts')}
        <table class="table table-sm">
            <thead><tr><th style="cursor:pointer" onclick="handleSort('purchase_receipts', 'date')">Date ${getSortIcon('purchase_receipts', 'date')}</th><th style="cursor:pointer" onclick="handleSort('purchase_receipts', 'company_name')">Supplier ${getSortIcon('purchase_receipts', 'company_name')}</th><th>Items</th><th style="cursor:pointer" onclick="handleSort('purchase_receipts', 'paid')">Paid ${getSortIcon('purchase_receipts', 'paid')}</th><th style="cursor:pointer" onclick="handleSort('purchase_receipts', 'remaining')">Remaining ${getSortIcon('purchase_receipts', 'remaining')}</th><th>Action</th></tr></thead>
            <tbody>${paymentReceiptsPage.data.map(tx => `<tr><td>${formatSiteDate(tx.date)}</td><td>${tx.company_name || getCompany(tx.company_id)?.name || 'N/A'}</td><td>${getItemNames(getTransactionItems(tx))}</td><td>${formatAmount(tx.paid)} ${paymentMethodBadge(tx.payment_method)}</td><td>${formatAmount(tx.remaining)}</td><td><button class="btn btn-primary btn-sm" onclick="printTransaction(${tx.id})"><i class="fa-solid fa-print"></i>Print Receipt</button></td></tr>`).join('') || '<tr><td colspan="6">No purchase payment receipts yet</td></tr>'}</tbody>
        </table>
        ${buildPaginationHtml('purchase_receipts', paymentReceiptsPage.pagination, paymentReceiptsPage.data.length, 'receipts')}
    `;
}

function toggleRpBankAccount() {
    const method = document.getElementById('rpPaymentMethod')?.value || 'cash';
    const area = document.getElementById('rpBankAccountArea');
    const select = document.getElementById('rpBankAccount');
    if (!area || !select) return;
    if (method === 'cash') { area.style.display = 'none'; return; }
    const accounts = getBankAccountsByType(method);
    select.innerHTML = `<option value="">Select Account</option>${accounts.map(a => `<option value="${a.id}">${a.name}${a.account_number ? ' (' + a.account_number + ')' : ''}</option>`).join('')}`;
    area.style.display = 'block';
}

function togglePpBankAccount() {
    const method = document.getElementById('ppPaymentMethod')?.value || 'cash';
    const area = document.getElementById('ppBankAccountArea');
    const select = document.getElementById('ppBankAccount');
    if (!area || !select) return;
    if (method === 'cash') { area.style.display = 'none'; return; }
    const accounts = getBankAccountsByType(method);
    select.innerHTML = `<option value="">Select Account</option>${accounts.map(a => `<option value="${a.id}">${a.name}${a.account_number ? ' (' + a.account_number + ')' : ''}</option>`).join('')}`;
    area.style.display = 'block';
}

// Cached pending tx rows (server-paginated — state.transactions is not used)
let _pendingTxCache = {};

function setReceivePaymentFull() {
    const rem = document.getElementById('rpRemaining');
    const amt = document.getElementById('rpAmount');
    if (rem && amt) amt.value = rem.value;
}

function setPurchasePaymentFull() {
    const rem = document.getElementById('ppRemaining');
    const amt = document.getElementById('ppAmount');
    if (rem && amt) amt.value = rem.value;
}

function openReceivePaymentForm(txId) {
    const tx = _pendingTxCache[txId];
    if (!tx) {
        posToast('Transaction data not loaded. Please refresh the page.', 'error');
        return;
    }

    document.getElementById('rpTxId').value = tx.id;
    document.getElementById('rpCustomer').value = tx.customer_name || 'Walk-in';
    document.getElementById('rpRemaining').value = formatAmount(parseAmount(tx.remaining));
    document.getElementById('rpAmount').value = '';
    document.getElementById('rpPaymentMethod').value = 'cash';
    toggleRpBankAccount();
    const modal = document.getElementById('receivePaymentModal');
    if (modal) showPosModal('receivePaymentModal');
    setTimeout(() => document.getElementById('rpAmount')?.focus(), 300);
}

function closeReceivePaymentForm() {
    hidePosModal('receivePaymentModal');
}

function openCustomerReceivePaymentForm(customerId, customerName, balance) {
    document.getElementById('rpTxId').value = '';
    document.getElementById('rpCustomerId').value = customerId;
    document.getElementById('rpCustomer').value = customerName || 'Customer';
    document.getElementById('rpRemaining').value = formatAmount(balance);
    document.getElementById('rpAmount').value = '';
    document.getElementById('rpPaymentMethod').value = 'cash';
    toggleRpBankAccount();
    if (document.getElementById('receivePaymentModal')) showPosModal('receivePaymentModal');
    setTimeout(() => document.getElementById('rpAmount')?.focus(), 300);
}

async function saveCustomerDirectPayment() {
    const customerId = parseInt(document.getElementById('rpCustomerId').value, 10);
    const amount     = parseAmount(document.getElementById('rpAmount').value);
    const paymentMethod   = document.getElementById('rpPaymentMethod')?.value || 'cash';
    const bankAccountId   = document.getElementById('rpBankAccount')?.value || null;

    if (!customerId) {
        posToast('Customer not identified. Please reopen the form.', 'error');
        return;
    }
    if (amount <= 0) {
        posToast('Please enter a valid amount.', 'error');
        return;
    }

    const response = await fetch(apiUrl + '/transactions', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({
            type: 'payment_received',
            customer_id: customerId,
            paid: amount,
            payment_method: paymentMethod,
            bank_account_id: bankAccountId || null
        })
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok || result.success === false) {
        posToast(result.message || 'Failed to record payment.', 'error');
        return;
    }

    closeReceivePaymentForm();
    await loadData();
    renderCustomers();
    posToast('Payment recorded successfully.');
}

function openPurchasePaymentForm(txId) {
    const tx = _pendingTxCache[txId];
    if (!tx) {
        posToast('Transaction data not loaded. Please refresh the page.', 'error');
        return;
    }

    document.getElementById('ppTxId').value = tx.id;
    document.getElementById('ppCompany').value = tx.company_name || getCompany(tx.company_id)?.name || 'N/A';
    document.getElementById('ppRemaining').value = formatAmount(parseAmount(tx.remaining));
    document.getElementById('ppAmount').value = '';
    document.getElementById('ppPaymentMethod').value = 'cash';
    togglePpBankAccount();
    if (document.getElementById('receivePurchaseModal')) showPosModal('receivePurchaseModal');
    setTimeout(() => document.getElementById('ppAmount')?.focus(), 300);
}

function closePurchasePaymentForm() {
    hidePosModal('receivePurchaseModal');
}

function handleReceivePaymentSave() {
    const txId = document.getElementById('rpTxId')?.value;
    if (txId) {
        savePaymentReceipt();
    } else {
        saveCustomerDirectPayment();
    }
}

async function savePaymentReceipt() {
    const txId = parseInt(document.getElementById('rpTxId').value, 10);
    const amount = parseAmount(document.getElementById('rpAmount').value);
    const paymentMethod = document.getElementById('rpPaymentMethod')?.value || 'cash';
    const bankAccountId = document.getElementById('rpBankAccount')?.value || null;
    const tx = _pendingTxCache[txId];

    if (!tx) {
        posToast('Transaction not found. Please reopen the receive payment form.', 'error');
        return;
    }

    if (amount <= 0) {
        posToast('Please enter a valid amount.', 'error');
        return;
    }

    if (amount > parseAmount(tx.remaining)) {
        posToast('Amount cannot be greater than remaining balance', 'error');
        return;
    }

    const response = await fetch(apiUrl + '/transactions', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({
            type: 'payment_received',
            transaction_id: txId,
            paid: amount,
            payment_method: paymentMethod,
            bank_account_id: bankAccountId || null
        })
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok || result.success === false) {
        posToast(result.message || 'Failed to record payment.', 'error');
        return;
    }

    const items = getTransactionItems(tx);
    const newRemaining = parseAmount(tx.remaining) - amount;

    await loadData();
    printHtml(generatePaymentReceiptHTML({
        customer: tx.customer_name || 'Walk-in',
        items,
        total: tx.total,
        paid: amount,
        remaining: newRemaining,
        paymentMethod: paymentMethod
    }));

    closeReceivePaymentForm();
    renderPendingPayments();
    posToast('Payment recorded.');
}

async function savePurchasePaymentReceipt() {
    const txId = parseInt(document.getElementById('ppTxId').value, 10);
    const amount = parseAmount(document.getElementById('ppAmount').value);
    const paymentMethod = document.getElementById('ppPaymentMethod')?.value || 'cash';
    const bankAccountId = document.getElementById('ppBankAccount')?.value || null;
    const tx = _pendingTxCache[txId];

    if (!tx) {
        posToast('Transaction not found. Please reopen the purchase payment form.', 'error');
        return;
    }

    if (amount <= 0) {
        posToast('Please enter a valid amount.', 'error');
        return;
    }

    if (amount > parseAmount(tx.remaining)) {
        posToast('Amount cannot be greater than remaining balance', 'error');
        return;
    }

    const response = await fetch(apiUrl + '/transactions', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({
            type: 'advance_payment',
            transaction_id: txId,
            paid: amount,
            payment_method: paymentMethod,
            bank_account_id: bankAccountId || null
        })
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok || result.success === false) {
        posToast(result.message || 'Failed to record payment.', 'error');
        return;
    }

    const items = getTransactionItems(tx);
    const newRemaining = parseAmount(tx.remaining) - amount;

    await loadData();
    printHtml(generatePurchasePaymentReceiptHTML({
        supplier: tx.company_name || getCompany(tx.company_id)?.name || 'N/A',
        items,
        total: tx.total,
        paid: amount,
        remaining: newRemaining,
        paymentMethod: paymentMethod
    }));

    closePurchasePaymentForm();
    renderPendingPurchases();
    posToast('Purchase payment recorded.');
}

function generatePaymentReceiptHTML(data, date = null) {
const receiptDate = formatSiteDate(date ? date : new Date());
    const paymentLine = `<p><strong>Payment Method:</strong> ${paymentMethodLabel(data.paymentMethod)}</p>`;
    const discountHeader = itemsShowDiscount(data.items) ? '<th>Discount %</th>' : '';
    const taxHeader = itemsShowTax(data.items) ? '<th>Tax %</th>' : '';
    return `
    <html>
    <head>
        <title>Payment Receipt</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; font-size: 12px; }
            .center { text-align: center; }
            table { width: 100%; border-collapse: collapse; margin-top: 10px; }
            th, td { border: 1px solid #000; padding: 5px; text-align: left; }
            .total { font-weight: bold; }
            .receipt-logo { max-height: 70px; max-width: 180px; margin-bottom: 8px; object-fit: contain; }
        </style>
    </head>
    <body>
        ${renderReceiptBranding('Payment Receipt', receiptDate)}
        <p><b>Customer: ${data.customer}</b></p>
        <table>
            <tr><th>Product</th><th>Qty</th><th>Unit</th><th>Rate</th>${discountHeader}${taxHeader}<th>Total</th></tr>
            ${getItemsTableRows(data.items)}
        </table>
        <p class="total">Original Total: Rs ${formatAmount(data.total)}</p>
        <p class="total">Amount Paid Today: Rs ${formatAmount(data.paid)}</p>
        <p class="total">Remaining Balance: Rs ${formatAmount(data.remaining)}</p>
        ${paymentLine}
        <div class="center"><p>Thank you for your payment!</p></div>
    </body>
    </html>
    `;
}

function generatePurchasePaymentReceiptHTML(data, date = null) {
const receiptDate = formatSiteDate(date ? date : new Date());
    const paymentLine = `<p><strong>Payment Method:</strong> ${paymentMethodLabel(data.paymentMethod)}</p>`;
    const discountHeader = itemsShowDiscount(data.items) ? '<th>Discount %</th>' : '';
    const taxHeader = itemsShowTax(data.items) ? '<th>Tax %</th>' : '';
    return `
    <html>
    <head>
        <title>Purchase Payment Receipt</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; font-size: 12px; }
            .center { text-align: center; }
            table { width: 100%; border-collapse: collapse; margin-top: 10px; }
            th, td { border: 1px solid #000; padding: 5px; text-align: left; }
            .total { font-weight: bold; }
            .receipt-logo { max-height: 70px; max-width: 180px; margin-bottom: 8px; object-fit: contain; }
        </style>
    </head>
    <body>
        ${renderReceiptBranding('Purchase Payment Receipt', receiptDate)}
        <p><b>Supplier: ${data.supplier}</b></p>
        <table>
            <tr><th>Product</th><th>Qty</th><th>Unit</th><th>Rate</th>${discountHeader}${taxHeader}<th>Total</th></tr>
            ${getItemsTableRows(data.items)}
        </table>
        <p class="total">Original Total: Rs ${formatAmount(data.total)}</p>
        <p class="total">Amount Paid Today: Rs ${formatAmount(data.paid)}</p>
        <p class="total">Remaining Balance: Rs ${formatAmount(data.remaining)}</p>
        ${paymentLine}
        <div class="center"><p>Thank you!</p></div>
    </body>
    </html>
    `;
}

async function deleteTransaction(id, panel = 'transactions') {
    if (!(await posConfirm('Delete this record? This cannot be undone.'))) return;
    const response = await fetch(apiUrl + '/transactions/delete/' + id, {
        method: 'POST',
        headers: { 'Accept': 'application/json' }
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok || result.success === false) {
        posToast(result.message || 'Failed to delete transaction.', 'error');
        return;
    }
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
