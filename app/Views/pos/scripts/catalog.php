async function renderDashboard() {
    const resp = await fetch(`${apiUrl}/dashboardSummary?t=${Date.now()}`);
    const summary = await resp.json();
    const lowStockProducts = summary.low_stock || [];
    const topSellingProducts = summary.top_sales || [];
    const topPurchasedProducts = summary.top_purchases || [];
    const cashInHand = parseFloat(summary.cash_in_hand || 0);
    const bankBalance = parseFloat(summary.bank_balance || 0);
    const bankAccounts = summary.bank_accounts || [];
    const lowStockCount = parseInt(summary.low_stock_count || 0, 10);
    const pendingPayCount = parseInt(summary.pending_payments_count || 0, 10);
    const pendingPurchCount = parseInt(summary.pending_purchases_count || 0, 10);

    const actionCard = (icon, label, count, panel, tone = 'primary') => {
        const badge = count > 0 ? `<span class="badge bg-${tone} rounded-pill ms-1">${count}</span>` : '';
        return `<button type="button" class="btn btn-outline-${tone} w-100 h-100 text-start pos-dash-action" onclick="posNavigate('${panel}')">
            <i class="fa ${icon} fa-lg me-2 opacity-75"></i><span class="fw-semibold">${label}</span>${badge}
        </button>`;
    };

    document.getElementById('posContent').innerHTML = `
        <div class="row g-2 mb-3 pos-dash-actions">
            ${can('pos.sale.create') ? `<div class="col-6 col-md-3">${actionCard('fa-cash-register', 'New sale', 0, 'sale', 'success')}</div>` : ''}
            ${can('pos.products.view') ? `<div class="col-6 col-md-3">${actionCard('fa-boxes-stacked', 'Low stock', lowStockCount, 'products', 'warning')}</div>` : ''}
            ${can('pos.sale.view') ? `<div class="col-6 col-md-3">${actionCard('fa-hand-holding-dollar', 'Pending payments', pendingPayCount, 'pending-payments', 'danger')}</div>` : ''}
            ${can('pos.purchase.view') ? `<div class="col-6 col-md-3">${actionCard('fa-truck', 'Pending purchases', pendingPurchCount, 'pending-purchases', 'info')}</div>` : ''}
        </div>
        <div class="row">
            <div class="col-md-12 mb-3">
                <div class="row">
                    <div class="col-md-6">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6 class="card-title text-muted">Cash in Hand</h6>
                                <h3 class="card-text text-success">Rs ${formatAmount(cashInHand)}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6 class="card-title text-muted">Bank Balance (Total)</h6>
                                <h3 class="card-text text-info">Rs ${formatAmount(bankBalance)}</h3>
                                ${bankAccounts.length > 0 ? `<small class="text-muted">${bankAccounts.map(a => a.name + ': Rs ' + formatAmount(a.balance || 0)).join(' | ')}</small>` : ''}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="mb-0">Low Stock</h5>
                    ${lowStockCount > 0 && can('pos.products.view') ? '<button type="button" class="btn btn-link btn-sm p-0" onclick="posNavigate(\'products\')">View all</button>' : ''}
                </div>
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
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0">Products</h5>
            ${can('pos.products.create') ? `<button class="btn btn-primary btn-sm" onclick="openProductForm()"><i class="fa fa-plus"></i> Add Product</button>` : ''}
        </div>
        <div class="alert alert-info border-0 py-2 px-3 small mb-2 text-info-emphasis bg-info bg-opacity-10 rounded-3"><i class="fa fa-info-circle me-1 text-info"></i><strong>Quick tip:</strong> search and pagination above; click column titles to sort. The form saves all fields in one step.</div>
        <div>
                ${renderTableControls('products')}
                <table class="table table-sm">
                    <thead><tr><th style="cursor:pointer" onclick="handleSort('products', 'id')">ID ${getSortIcon('products', 'id')}</th>${showBarcodeImage ? `<th style="cursor:pointer" onclick="handleSort('products', 'barcode')">Barcode ${getSortIcon('products', 'barcode')}</th>` : ''}<th style="cursor:pointer" onclick="handleSort('products', 'name')">Name ${getSortIcon('products', 'name')}</th><th style="cursor:pointer" onclick="handleSort('products', 'category')">Category ${getSortIcon('products', 'category')}</th><th style="cursor:pointer" onclick="handleSort('products', 'stock')">Stock ${getSortIcon('products', 'stock')}</th><th style="cursor:pointer" onclick="handleSort('products', 'sale_rate')">Sale Rate ${getSortIcon('products', 'sale_rate')}</th><th>Discount %</th><th>Tax %</th>${showBarcodeImage ? '<th>Image</th>' : ''}<th>Public shop</th><th>Actions</th></tr></thead>
                    <tbody>${result.data.map(product => `<tr><td>${product.id}</td>${showBarcodeImage ? `<td>${product.barcode || ''}</td>` : ''}<td>${product.name}</td><td>${product.category}</td><td>${product.stock}</td><td>${product.sale_rate}</td><td>${parseInt(product.is_discount_visible, 10) ? formatPercent(product.discount) : '<span class="text-muted">—</span>'}</td><td>${parseInt(product.is_tax_visible, 10) ? formatPercent(product.tax) : '<span class="text-muted">—</span>'}</td>${showBarcodeImage ? `<td>${product.image ? `<a href="${getProductImageUrl(product.image)}" target="_blank">View</a>` : ''}</td>` : ''}<td>${parseInt(product.show_on_storefront, 10) ? '<span class="badge bg-success">Listed</span>' : '<span class="text-muted">—</span>'}</td><td class="pos-table-actions text-nowrap">${can('pos.products.edit') ? `<button class="btn btn-primary btn-sm" onclick="loadProduct(${product.id})"><i class="fas fa-edit"></i>Edit</button>` : ''} ${can('pos.products.delete') ? `<button class="btn btn-primary btn-sm" onclick="deleteProduct(${product.id})"><i class="fa-solid fa-trash"></i>Del</button>` : ''}</td></tr>`).join('') || posEmptyRow(showBarcodeImage ? 11 : 9, 'fa-box-open', 'No products yet', can('pos.products.create') ? '<button type="button" class="btn btn-primary btn-sm" onclick="openProductForm()"><i class="fa fa-plus"></i> Add product</button>' : '')}</tbody>
                </table>
                ${buildPaginationHtml('products', result.pagination, result.data.length, 'products')}
        </div>
        <div class="modal" id="productModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form id="productForm" onsubmit="saveProduct(event)">
                        <div class="modal-header">
                            <h5 class="modal-title">${currentEditProductId ? 'Edit' : 'Add'} Product</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" id="productId">
                            ${showBarcodeImage ? `<div class="form-group mb-2"><label>Barcode / SKU</label><input type="text" class="form-control" id="productBarcode" placeholder="Scan or type barcode"></div>` : ''}
                            <div class="form-group mb-2"><label>Name</label><input type="text" class="form-control" id="productName" required></div>
                            <div class="form-group mb-2"><label>Category</label><input type="text" class="form-control" id="productCategory" required></div>
                            <div class="form-group mb-2"><label>Unit</label><input type="text" class="form-control" id="productUnit" required></div>
                            <div class="form-group mb-2"><label>Stock</label><input type="number" class="form-control" id="productStock" step="0.01" value="0"></div>
                            <div class="form-group mb-2"><label>Cost Rate</label><input type="number" class="form-control" id="productCost" step="0.01" value="0"></div>
                            <div class="form-group mb-2"><label>Sale Rate</label><input type="number" class="form-control" id="productSale" step="0.01" value="0"></div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-2"><label>Discount %</label><input type="number" class="form-control" id="productDiscount" step="0.01" value="0"></div>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="productDiscountVisible" value="1">
                                        <label class="form-check-label" for="productDiscountVisible">Show discount on sale and print</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-2"><label>Tax %</label><input type="number" class="form-control" id="productTax" step="0.01" value="0"></div>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="productTaxVisible" value="1">
                                        <label class="form-check-label" for="productTaxVisible">Show tax on sale and print</label>
                                    </div>
                                </div>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="productShowStorefront" value="1">
                                <label class="form-check-label" for="productShowStorefront">Show on public shop</label>
                                <div class="form-text small">Only visible when storefront is enabled under Settings → Storefront.</div>
                            </div>
                            ${showBarcodeImage ? `<div class="form-group mb-3"><label>Product Image</label><input type="file" class="form-control mb-1" id="productImage" accept="image/*" onchange="previewProductImage(event)"><div id="productImagePreview" style="max-height:100px;overflow:hidden;"></div></div>` : ''}
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">${currentEditProductId ? 'Update' : 'Save'} Product</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    `;
}


async function renderCompanies() {
    const result = await fetchServerPage('/companies', 'companies');

    document.getElementById('posContent').innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0">Supplier List</h5>
            ${can('pos.suppliers.create') ? `<button class="btn btn-primary btn-sm" onclick="openCompanyForm()"><i class="fa fa-plus"></i> Add Supplier</button>` : ''}
        </div>
        <div>
                ${renderTableControls('companies')}
                <table class="table table-sm">
                    <thead><tr><th style="cursor:pointer" onclick="handleSort('companies', 'id')">ID ${getSortIcon('companies', 'id')}</th><th style="cursor:pointer" onclick="handleSort('companies', 'name')">Name ${getSortIcon('companies', 'name')}</th><th style="cursor:pointer" onclick="handleSort('companies', 'contact')">Contact ${getSortIcon('companies', 'contact')}</th><th style="cursor:pointer" onclick="handleSort('companies', 'total_purchases')">Total Purchase ${getSortIcon('companies', 'total_purchases')}</th><th style="cursor:pointer" onclick="handleSort('companies', 'total_paid')">Paid ${getSortIcon('companies', 'total_paid')}</th><th style="cursor:pointer" onclick="handleSort('companies', 'balance')">Balance ${getSortIcon('companies', 'balance')}</th><th>Action</th></tr></thead>
                    <tbody>${result.data.map(company => `<tr><td>${company.id}</td><td>${company.name}</td><td>${company.contact}</td><td>${formatAmount(company.total_purchases)}</td><td>${formatAmount(company.total_paid)}</td><td>${formatAmount(company.balance)}</td><td class="pos-table-actions text-nowrap">${can('pos.suppliers.edit') ? `<button class="btn btn-primary btn-sm" onclick="loadCompany(${company.id})"><i class="fas fa-edit"></i>Edit</button>` : ''} <button class="btn btn-info btn-sm" onclick="showEntityHistory('supplier', ${company.id})"><i class="fa-solid fa-list text-white"></i> History</button> ${can('pos.suppliers.delete') ? `<button class="btn btn-primary btn-sm" onclick="deleteCompany(${company.id})"><i class="fa-solid fa-trash text-white"></i> Del</button>` : ''}</td></tr>`).join('') || posEmptyRow(7, 'fa-truck', 'No suppliers yet', can('pos.suppliers.create') ? '<button type="button" class="btn btn-primary btn-sm" onclick="openCompanyForm()"><i class="fa fa-plus"></i> Add supplier</button>' : '')}</tbody>
                </table>
                ${buildPaginationHtml('companies', result.pagination, result.data.length, 'suppliers')}
        </div>
        <div class="modal" id="companyModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form id="companyForm" onsubmit="saveCompany(event)">
                        <div class="modal-header">
                            <h5 class="modal-title">${currentEditCompanyId ? 'Edit' : 'Add'} Supplier</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" id="companyId">
                            <div class="form-group mb-2"><label>Company Name</label><input type="text" class="form-control" id="companyName" required></div>
                            <div class="form-group mb-2"><label>Contact</label><input type="text" class="form-control" id="companyContact"></div>
                            <div class="form-group mb-2"><label>Address</label><input type="text" class="form-control" id="companyAddress"></div>
                            <!--div class="row">
                                <div class="col-md-4">
                                    <div class="form-group mb-2"><label>Opening Total</label><input type="number" step="0.01" class="form-control" id="companyOpeningTotal" value="0" oninput="calculateCompanyOpeningBalance()"></div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group mb-2"><label>Opening Paid</label><input type="number" step="0.01" class="form-control" id="companyOpeningPaid" value="0" oninput="calculateCompanyOpeningBalance()"></div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group mb-2"><label>Opening Balance</label><input type="number" step="0.01" class="form-control" id="companyOpeningBalance" value="0" readonly></div>
                                </div>
                            </div-->
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">${currentEditCompanyId ? 'Update' : 'Save'} Supplier</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    `;
}
async function renderCustomers() {
    const result = await fetchServerPage('/customers', 'customers');
    document.getElementById('posContent').innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0">Customer List</h5>
            ${can('pos.customers.create') ? `<button class="btn btn-primary btn-sm" onclick="openCustomerForm()"><i class="fa fa-plus"></i> Add Customer</button>` : ''}
        </div>
        <div>
                ${renderTableControls('customers')}
                <table class="table table-sm">
                    <thead><tr><th style="cursor:pointer" onclick="handleSort('customers', 'name')">Name ${getSortIcon('customers', 'name')}</th><th style="cursor:pointer" onclick="handleSort('customers', 'mobile')">Mobile ${getSortIcon('customers', 'mobile')}</th><th style="cursor:pointer" onclick="handleSort('customers', 'total_purchases')">Total ${getSortIcon('customers', 'total_purchases')}</th><th style="cursor:pointer" onclick="handleSort('customers', 'total_paid')">Paid ${getSortIcon('customers', 'total_paid')}</th><th style="cursor:pointer" onclick="handleSort('customers', 'balance')">Balance ${getSortIcon('customers', 'balance')}</th><th>Action</th></tr></thead>
                    <tbody>${result.data.map(customer => `<tr><td>${customer.name}</td><td>${customer.mobile}</td><td>${formatAmount(customer.total_purchases)}</td><td>${formatAmount(customer.total_paid)}</td><td>${formatAmount(customer.balance)}</td><td class="pos-table-actions text-nowrap">${can('pos.customers.edit') ? `<button class="btn btn-primary btn-sm" onclick="loadCustomer(${customer.id})"><i class="fas fa-edit"></i>Edit</button>` : ''} <button class="btn btn-info btn-sm" onclick="showEntityHistory('customer', ${customer.id})"><i class="fa-solid fa-list text-white"></i> History</button> ${can('pos.sale.create') ? `<button class="btn btn-warning btn-sm" onclick="openCustomerReceivePaymentForm(${customer.id}, '${(customer.name || '').replace(/'/g, "\\'")}', ${customer.balance})"><i class="fa-solid fa-hand-holding-dollar"></i> Receive</button>` : ''} <button class="btn btn-success btn-sm" onclick="sendCustomerHistoryWhatsapp(${customer.id}, '${customer.name}', '${customer.mobile}', ${customer.opening_total || 0}, ${customer.opening_paid || 0})"><i class="fa-brands fa-whatsapp text-white"></i>WhatsApp</button> ${can('pos.customers.delete') ? `<button class="btn btn-primary btn-sm" onclick="deleteCustomer(${customer.id})"><i class="fa-solid fa-trash text-white"></i> Del</button>` : ''}</td></tr>`).join('') || posEmptyRow(6, 'fa-users', 'No customers yet', can('pos.customers.create') ? '<button type="button" class="btn btn-primary btn-sm" onclick="openCustomerForm()"><i class="fa fa-plus"></i> Add customer</button>' : '')}</tbody>
                </table>
                ${buildPaginationHtml('customers', result.pagination, result.data.length, 'customers')}
        </div>
        <div class="modal" id="customerModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form id="customerForm" onsubmit="saveCustomer(event)">
                        <div class="modal-header">
                            <h5 class="modal-title">${currentEditCustomerId ? 'Edit' : 'Add'} Customer</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" id="custId">
                            <div class="form-group mb-3"><label>Name</label><input class="form-control" id="custName" placeholder="Name" required></div>
                            <div class="form-group mb-3"><label>Mobile</label><input class="form-control" id="custMobile" placeholder="Mobile"></div>
                            <!--div class="row">
                                <div class="col-md-4">
                                    <div class="form-group mb-3"><label>Opening Total</label><input type="number" step="1" class="form-control" id="custOpeningTotal" value="0" oninput="calculateOpeningBalance()"></div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group mb-3"><label>Opening Paid</label><input type="number" step="1" class="form-control" id="custOpeningPaid" value="0" oninput="calculateOpeningBalance()"></div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group mb-3"><label>Opening Balance</label><input type="number" step="1" class="form-control" id="custOpeningBalance" value="0" readonly></div>
                                </div>
                            </div-->
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button class="btn btn-primary" type="submit">${currentEditCustomerId ? 'Update' : 'Save'} Customer</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    `;
}

async function renderBankAccounts() {
    const result = await fetchServerPage('/bank-accounts', 'bank_accounts');
    document.getElementById('posContent').innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0">Bank Accounts</h5>
            ${can('pos.bank-accounts.create') ? `<button class="btn btn-primary btn-sm" onclick="openBankAccountForm()"><i class="fa fa-plus"></i> Add Account</button>` : ''}
        </div>
        <div>
            ${renderTableControls('bank_accounts')}
            <table class="table table-sm">
                <thead><tr><th style="cursor:pointer" onclick="handleSort('bank_accounts', 'name')">Name ${getSortIcon('bank_accounts', 'name')}</th><th style="cursor:pointer" onclick="handleSort('bank_accounts', 'type')">Type ${getSortIcon('bank_accounts', 'type')}</th><th>Account No</th><th style="cursor:pointer" onclick="handleSort('bank_accounts', 'balance')">Balance ${getSortIcon('bank_accounts', 'balance')}</th><th>Action</th></tr></thead>
                <tbody>${result.data.map(account => `<tr><td>${account.name}</td><td>${account.type}</td><td>${account.account_number || 'N/A'}</td><td>${formatAmount(account.balance)}</td><td class="pos-table-actions text-nowrap">${can('pos.bank-accounts.edit') ? `<button class="btn btn-primary btn-sm" onclick="loadBankAccount(${account.id})"><i class="fas fa-edit"></i>Edit</button>` : ''} ${can('pos.bank-accounts.delete') ? `<button class="btn btn-primary btn-sm" onclick="deleteBankAccount(${account.id})"><i class="fa-solid fa-trash text-white"></i>Del</button>` : ''}</td></tr>`).join('') || posEmptyRow(5, 'fa-building-columns', 'No bank accounts yet', can('pos.bank-accounts.create') ? '<button type="button" class="btn btn-primary btn-sm" onclick="openBankAccountForm()"><i class="fa fa-plus"></i> Add account</button>' : '')}</tbody>
            </table>
            ${buildPaginationHtml('bank_accounts', result.pagination, result.data.length, 'accounts')}
        </div>
        <div class="modal" id="bankAccountModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form id="bankAccountForm" onsubmit="saveBankAccount(event)">
                        <div class="modal-header">
                            <h5 class="modal-title">Add Bank Account</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" id="bankAccountId">
                            <div class="form-group mb-3"><label>Name</label><input type="text" class="form-control" id="bankAccountName" required></div>
                            <div class="form-group mb-3"><label>Type</label><select class="form-control" id="bankAccountType"><option value="bank">Bank</option><option value="easypaisa">Easypaisa</option><option value="jazzcash">JazzCash</option></select></div>
                            <div class="form-group mb-3"><label>Account Number</label><input type="text" class="form-control" id="bankAccountNumber" placeholder="Optional"></div>
                            <div class="form-group mb-3"><label>Balance</label><input type="number" step="0.01" class="form-control" id="bankAccountBalance" value="0"></div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button class="btn btn-primary" type="submit">Save Account</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    `;
}

function showPosModal(id) {
    const element = document.getElementById(id);
    if (!element) return;
    if (window.bootstrap?.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(element).show();
        return;
    }
    element.style.display = 'block';
    element.classList.add('show');
}

function hidePosModal(id) {
    const element = document.getElementById(id);
    if (!element) return;
    if (window.bootstrap?.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(element).hide();
        return;
    }
    element.classList.remove('show');
    element.style.display = 'none';
}

function openProductForm() {
    currentEditProductId = null;
    document.getElementById('productForm')?.reset();
    document.getElementById('productId').value = '';
    updateProductImagePreview('');
    document.querySelector('#productModal .modal-title').textContent = 'Add Product';
    document.querySelector('#productModal button[type="submit"]').textContent = 'Save Product';
    showPosModal('productModal');
}

function openCompanyForm() {
    currentEditCompanyId = null;
    document.getElementById('companyForm')?.reset();
    document.getElementById('companyId').value = '';
    document.querySelector('#companyModal .modal-title').textContent = 'Add Supplier';
    document.querySelector('#companyModal button[type="submit"]').textContent = 'Save Supplier';
    showPosModal('companyModal');
}

function openCustomerForm() {
    currentEditCustomerId = null;
    document.getElementById('customerForm')?.reset();
    document.getElementById('custId').value = '';
    document.querySelector('#customerModal .modal-title').textContent = 'Add Customer';
    document.querySelector('#customerModal button[type="submit"]').textContent = 'Save Customer';
    showPosModal('customerModal');
}

function openBankAccountForm() {
    document.getElementById('bankAccountForm')?.reset();
    document.getElementById('bankAccountId').value = '';
    document.querySelector('#bankAccountModal .modal-title').textContent = 'Add Bank Account';
    document.querySelector('#bankAccountModal button[type="submit"]').textContent = 'Save Account';
    showPosModal('bankAccountModal');
}

function loadBankAccount(id) {
    const account = getBankAccount(id);
    if (!account) return;
    document.querySelector('#bankAccountModal .modal-title').textContent = 'Edit Bank Account';
    document.querySelector('#bankAccountModal button[type="submit"]').textContent = 'Update Account';
    document.getElementById('bankAccountId').value = account.id;
    document.getElementById('bankAccountName').value = account.name;
    document.getElementById('bankAccountType').value = account.type;
    document.getElementById('bankAccountNumber').value = account.account_number || '';
    document.getElementById('bankAccountBalance').value = formatAmount(account.balance);
    showPosModal('bankAccountModal');
}

async function saveBankAccount(event) {
    event.preventDefault();
    const payload = {
        id: document.getElementById('bankAccountId').value,
        name: document.getElementById('bankAccountName').value,
        type: document.getElementById('bankAccountType').value,
        account_number: document.getElementById('bankAccountNumber').value,
        balance: parseAmount(document.getElementById('bankAccountBalance').value),
    };

    const response = await fetch(apiUrl + '/bank-accounts', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(payload)
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok || result.success === false) {
        posToast(result.message || 'Failed to save bank account.', 'error');
        return;
    }

    hidePosModal('bankAccountModal');
    await loadData();
    renderBankAccounts();
}

async function deleteBankAccount(id) {
    if (!(await posConfirm('Delete this bank account?'))) return;
    const response = await fetch(apiUrl + '/bank-accounts/delete/' + id, {
        method: 'POST',
        headers: { 'Accept': 'application/json' }
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok || result.success === false) {
        posToast(result.message || 'Failed to delete bank account.', 'error');
        return;
    }
    await loadData();
    renderBankAccounts();
}

async function saveCustomer(event) {
    event.preventDefault();
    const payload = {
        id: document.getElementById('custId').value,
        name: document.getElementById('custName').value,
        mobile: document.getElementById('custMobile').value,
        opening_total: 0, //parseAmount(document.getElementById('custOpeningTotal').value),
        opening_paid: 0 //parseAmount(document.getElementById('custOpeningPaid').value)
    };

    const response = await fetch(apiUrl + '/customers', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(payload)
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok || result.success === false) {
        posToast(result.message || 'Failed to save customer.', 'error');
        return;
    }

    currentEditCustomerId = null;
    hidePosModal('customerModal');
    await loadData();
    renderCustomers();
}

function loadCustomer(id) {
    const customer = getCustomer(id);
    if (!customer) return;
    currentEditCustomerId = customer.id;
    document.querySelector('#customerModal .modal-title').textContent = 'Edit Customer';
    document.querySelector('#customerModal button[type="submit"]').textContent = 'Update Customer';
    document.getElementById('custId').value = customer.id;
    document.getElementById('custName').value = customer.name;
    document.getElementById('custMobile').value = customer.mobile;
    //document.getElementById('custOpeningTotal').value = formatAmount(customer.opening_total || 0);
    //document.getElementById('custOpeningPaid').value = formatAmount(customer.opening_paid || 0);
    calculateOpeningBalance();
    showPosModal('customerModal');
}

async function deleteCustomer(id) {
    if (!(await posConfirm('Delete this customer?'))) return;
    const response = await fetch(apiUrl + '/customers/delete/' + id, {
        method: 'POST',
        headers: { 'Accept': 'application/json' }
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok || result.success === false) {
        posToast(result.message || 'Failed to delete customer.', 'error');
        return;
    }
    await loadData();
    renderCustomers();
}

async function saveProduct(event) {
    event.preventDefault();
    const formData = new FormData();
    formData.set('id', document.getElementById('productId').value);
    formData.set('barcode', document.getElementById('productBarcode')?.value || '');
    formData.set('name', document.getElementById('productName').value);
    formData.set('category', document.getElementById('productCategory').value);
    formData.set('unit', document.getElementById('productUnit').value);
    formData.set('stock', document.getElementById('productStock').value);
    formData.set('cost_rate', document.getElementById('productCost').value || '0');
    formData.set('sale_rate', document.getElementById('productSale').value);
    formData.set('discount', document.getElementById('productDiscount').value || '0');
    formData.set('is_discount_visible', document.getElementById('productDiscountVisible')?.checked ? '1' : '0');
    formData.set('tax', document.getElementById('productTax').value || '0');
    formData.set('is_tax_visible', document.getElementById('productTaxVisible')?.checked ? '1' : '0');
    formData.set('show_on_storefront', document.getElementById('productShowStorefront')?.checked ? '1' : '0');

    const imageFile = document.getElementById('productImage')?.files?.[0];
    if (imageFile) {
        formData.set('image_file', imageFile);
    }
    const pid = document.getElementById('productId').value;
    const existing = getProduct(parseInt(pid, 10) || 0);
    if (existing?.image) {
        formData.set('existing_image', existing.image);
    }

    const response = await fetch(apiUrl + '/products', {
        method: 'POST',
        headers: { 'Accept': 'application/json' },
        body: formData
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok || result.success === false) {
        posToast(result.message || 'Failed to save product.', 'error');
        return;
    }

    currentEditProductId = null;
    hidePosModal('productModal');
    await loadData();
    renderProducts();
}

function loadProduct(id) {
    const product = getProduct(id);
    if (!product) return;
    currentEditProductId = product.id;
    document.querySelector('#productModal .modal-title').textContent = 'Edit Product';
    document.querySelector('#productModal button[type="submit"]').textContent = 'Update Product';
    document.getElementById('productId').value = product.id;
    if (document.getElementById('productBarcode')) document.getElementById('productBarcode').value = product.barcode || '';
    document.getElementById('productName').value = product.name;
    document.getElementById('productCategory').value = product.category;
    document.getElementById('productUnit').value = product.unit;
    document.getElementById('productStock').value = product.stock;
    document.getElementById('productCost').value = product.cost_rate;
    document.getElementById('productSale').value = product.sale_rate;
    document.getElementById('productDiscount').value = product.discount || 0;
    document.getElementById('productDiscountVisible').checked = !!parseInt(product.is_discount_visible, 10);
    document.getElementById('productTax').value = product.tax || 0;
    document.getElementById('productTaxVisible').checked = !!parseInt(product.is_tax_visible, 10);
    if (document.getElementById('productShowStorefront')) {
        document.getElementById('productShowStorefront').checked = !!parseInt(product.show_on_storefront, 10);
    }
    if (document.getElementById('productImage')) document.getElementById('productImage').value = '';
    updateProductImagePreview(getProductImageUrl(product.image || ''));
    showPosModal('productModal');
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
    if (!(await posConfirm('Delete this product?'))) return;
    const response = await fetch(apiUrl + '/products/delete/' + id, {
        method: 'POST',
        headers: { 'Accept': 'application/json' }
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok || result.success === false) {
        posToast(result.message || 'Failed to delete product.', 'error');
        return;
    }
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
        address: document.getElementById('companyAddress').value,
        opening_total: 0, //parseAmount(document.getElementById('companyOpeningTotal').value),
        opening_paid: 0, //parseAmount(document.getElementById('companyOpeningPaid').value)
    };

    const response = await fetch(apiUrl + '/companies', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(payload)
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok || result.success === false) {
        posToast(result.message || 'Failed to save supplier.', 'error');
        return;
    }

    currentEditCompanyId = null;
    hidePosModal('companyModal');
    await loadData();
    renderCompanies();
}

function loadCompany(id) {
    const company = getCompany(id);
    if (!company) return;
    currentEditCompanyId = company.id;
    document.querySelector('#companyModal .modal-title').textContent = 'Edit Supplier';
    document.querySelector('#companyModal button[type="submit"]').textContent = 'Update Supplier';
    document.getElementById('companyId').value = company.id;
    document.getElementById('companyName').value = company.name;
    document.getElementById('companyContact').value = company.contact;
    document.getElementById('companyAddress').value = company.address;
    // document.getElementById('companyOpeningTotal').value = formatAmount(company.opening_total || 0);
    //document.getElementById('companyOpeningPaid').value = formatAmount(company.opening_paid || 0);
    calculateCompanyOpeningBalance();
    showPosModal('companyModal');
}

function resetCompanyForm() {
    currentEditCompanyId = null;
    renderCompanies();
}

async function deleteCompany(id) {
    if (!(await posConfirm('Delete this supplier?'))) return;
    const response = await fetch(apiUrl + '/companies/delete/' + id, {
        method: 'POST',
        headers: { 'Accept': 'application/json' }
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok || result.success === false) {
        posToast(result.message || 'Failed to delete supplier.', 'error');
        return;
    }
    await loadData();
    renderCompanies();
}

function calculateOpeningBalance() {
    const total = 0; //parseAmount(document.getElementById('custOpeningTotal').value || 0);
    const paid = 0; //parseAmount(document.getElementById('custOpeningPaid').value || 0);
    //document.getElementById('custOpeningBalance').value = formatAmount(total - paid);
}

function calculateCompanyOpeningBalance() {
    //const total = parseAmount(document.getElementById('companyOpeningTotal').value || 0);
    //const paid = parseAmount(document.getElementById('companyOpeningPaid').value || 0);
    //document.getElementById('companyOpeningBalance').value = formatAmount(total - paid);
}
