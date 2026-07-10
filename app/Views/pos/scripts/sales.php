let saleTabs = [];
let activeSaleTabId = null;

function initSaleTabs() {
    try {
        const storedTabs = localStorage.getItem('pos_sale_tabs');
        const storedActiveTabId = localStorage.getItem('pos_active_sale_tab_id');
        if (storedTabs) {
            saleTabs = JSON.parse(storedTabs);
        }
        if (storedActiveTabId) {
            activeSaleTabId = storedActiveTabId;
        }
    } catch (e) {
        console.error('Error loading sale tabs from localStorage', e);
    }

    if (!saleTabs || !saleTabs.length) {
        saleTabs = [];
        createNewSaleTab(false);
    } else if (!activeSaleTabId || !saleTabs.some(t => t.id === activeSaleTabId)) {
        activeSaleTabId = saleTabs[0].id;
    }
}

function generateTabId() {
    return 'tab_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
}

function createNewSaleTab(shouldRender = true) {
    if (activeSaleTabId && saleTabs.length > 0) {
        saveActiveTabState();
    }

    const newId = generateTabId();
    let maxNum = 0;
    saleTabs.forEach(t => {
        const match = t.defaultLabel.match(/^Tab\s+(\d+)$/);
        if (match) {
            const num = parseInt(match[1], 10);
            if (num > maxNum) maxNum = num;
        }
    });

    const newTab = {
        id: newId,
        defaultLabel: `Tab ${maxNum + 1}`,
        customerName: "",
        customerMobile: "",
        paymentMethod: "cash",
        bankAccountId: "",
        remarks: "",
        preBooking: false,
        deliveryDate: "",
        cart: [],
        received: ""
    };

    saleTabs.push(newTab);
    activeSaleTabId = newId;
    saveTabsToStorage();

    if (shouldRender) {
        renderSale('sale');
    }
}

function saveTabsToStorage() {
    try {
        localStorage.setItem('pos_sale_tabs', JSON.stringify(saleTabs));
        localStorage.setItem('pos_active_sale_tab_id', activeSaleTabId);
    } catch (e) {
        console.error('Error saving sale tabs to localStorage', e);
    }
}

function saveActiveTabState() {
    if (currentEditTxId) return;

    const activeTab = saleTabs.find(t => t.id === activeSaleTabId);
    if (!activeTab) return;

    const customerEl = document.getElementById('saleCustomer');
    const mobileEl = document.getElementById('saleMobile');
    const paymentMethodEl = document.getElementById('salePaymentMethod');
    const bankAccountEl = document.getElementById('saleBankAccount');
    const remarksEl = document.getElementById('saleRemarks');
    const preBookingEl = document.getElementById('salePreBooking');
    const deliveryDateEl = document.getElementById('saleDeliveryDate');
    const receivedEl = document.getElementById('saleReceived');

    if (customerEl) activeTab.customerName = customerEl.value;
    if (mobileEl) activeTab.customerMobile = mobileEl.value;
    if (paymentMethodEl) activeTab.paymentMethod = paymentMethodEl.value;
    if (bankAccountEl) activeTab.bankAccountId = bankAccountEl.value;
    if (remarksEl) activeTab.remarks = remarksEl.value;
    if (preBookingEl) activeTab.preBooking = preBookingEl.checked;
    if (deliveryDateEl) activeTab.deliveryDate = deliveryDateEl.value;
    if (receivedEl) activeTab.received = receivedEl.value;

    activeTab.cart = JSON.parse(JSON.stringify(saleCart || []));

    saveTabsToStorage();
    updateTabLabelsInUI();
}

function updateTabLabelsInUI() {
    saleTabs.forEach(tab => {
        const tabBtn = document.getElementById(`btn-${tab.id}`);
        if (tabBtn) {
            const labelTextSpan = tabBtn.querySelector('.tab-label-text');
            if (labelTextSpan) {
                const label = tab.customerName.trim() ? tab.customerName.trim() : tab.defaultLabel;
                labelTextSpan.textContent = label.length > 15 ? label.substring(0, 12) + '...' : label;
                labelTextSpan.title = label;
            }

            const badgeSpan = tabBtn.querySelector('.tab-cart-badge');
            if (badgeSpan) {
                const count = tab.cart ? tab.cart.length : 0;
                badgeSpan.textContent = count;
                badgeSpan.style.display = count > 0 ? 'inline-block' : 'none';
            }
        }
    });

    const activeTab = saleTabs.find(t => t.id === activeSaleTabId);
    const activeTabNameDisplay = document.getElementById('activeTabNameDisplay');
    if (activeTabNameDisplay && activeTab) {
        activeTabNameDisplay.textContent = activeTab.customerName.trim() ? activeTab.customerName.trim() : activeTab.defaultLabel;
    }
}

function renderSaleTabsHeader() {
    const container = document.getElementById('saleTabsBarContainer');
    if (!container) return;

    if (currentEditTxId) {
        container.innerHTML = '';
        return;
    }

    const tabsHtml = saleTabs.map(tab => {
        const isActive = tab.id === activeSaleTabId;
        const btnClass = isActive ? 'btn-primary' : 'btn-outline-secondary';
        const label = tab.customerName.trim() ? tab.customerName.trim() : tab.defaultLabel;
        const truncatedLabel = label.length > 15 ? label.substring(0, 12) + '...' : label;
        const count = tab.cart ? tab.cart.length : 0;
        const badgeStyle = count > 0 ? 'display: inline-block;' : 'display: none;';

        return `
            <div class="btn-group btn-group-sm me-1 mb-2" role="group" id="group-${tab.id}">
                <button type="button" class="btn ${btnClass} d-flex align-items-center gap-2" id="btn-${tab.id}" onclick="switchSaleTab('${tab.id}')" style="border-top-right-radius: 0; border-bottom-right-radius: 0;">
                    <span class="tab-label-text" title="${escapeHtml(label)}">${escapeHtml(truncatedLabel)}</span>
                    <span class="badge bg-danger tab-cart-badge" style="${badgeStyle}">${count}</span>
                </button>
                <button type="button" class="btn ${btnClass} px-2" onclick="closeSaleTab(event, '${tab.id}')" title="Close Tab" style="border-top-left-radius: 0; border-bottom-left-radius: 0; border-left: 1px solid rgba(255,255,255,0.2);">
                    <i class="fa fa-times" style="font-size: 0.85em;"></i>
                </button>
            </div>
        `;
    }).join('');

    container.innerHTML = `
        <div class="d-flex flex-wrap align-items-center mb-3 pb-2 border-bottom justify-content-between gap-2">
            <div class="d-flex flex-wrap align-items-center gap-1">
                ${tabsHtml}
                <button type="button" class="btn btn-sm btn-outline-primary mb-2" onclick="createNewSaleTab()" title="New Tab">
                    <i class="fa fa-plus me-1"></i> New Tab
                </button>
            </div>
            <div class="text-muted small mb-2">
                Active tab: <strong id="activeTabNameDisplay"></strong>
            </div>
        </div>
    `;

    const activeTab = saleTabs.find(t => t.id === activeSaleTabId);
    const activeTabNameDisplay = document.getElementById('activeTabNameDisplay');
    if (activeTabNameDisplay && activeTab) {
        activeTabNameDisplay.textContent = activeTab.customerName.trim() ? activeTab.customerName.trim() : activeTab.defaultLabel;
    }
}

function switchSaleTab(tabId) {
    if (tabId === activeSaleTabId) return;
    saveActiveTabState();
    activeSaleTabId = tabId;
    saveTabsToStorage();
    renderSale('sale');
}

async function closeSaleTab(event, tabId) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }

    const tabIndex = saleTabs.findIndex(t => t.id === tabId);
    if (tabIndex === -1) return;

    const tab = saleTabs[tabIndex];
    const hasItems = tab.cart && tab.cart.length > 0;

    if (hasItems) {
        const confirmed = await posConfirm('Are you sure you want to close "' + (tab.customerName.trim() || tab.defaultLabel) + '"? The cart items will be lost.');
        if (!confirmed) return;
    }

    saleTabs.splice(tabIndex, 1);

    if (activeSaleTabId === tabId) {
        if (saleTabs.length > 0) {
            const nextActiveIndex = Math.min(tabIndex, saleTabs.length - 1);
            activeSaleTabId = saleTabs[nextActiveIndex].id;
        } else {
            createNewSaleTab(false);
        }
    }

    saveTabsToStorage();
    renderSale('sale');
}

async function renderSale(type = 'sale') {
    let editTx = null;
    if (currentEditTxId) {
        const resp = await fetch(apiUrl + '/transactions/get/' + currentEditTxId);
        editTx = await resp.json();
        if (editTx && editTx.items) {
            const items = JSON.parse(editTx.items);
            if (type === 'purchase') {
                advanceCart = items.map(normalizeItem);
            } else {
                saleCart = items.map(item => {
                    const normalized = normalizeItem(item);
                    normalized.total = calculateItemPercentTotal(
                        normalized.quantity,
                        normalized.rate,
                        normalized.discount,
                        normalized.is_discount_visible,
                        normalized.tax,
                        normalized.is_tax_visible
                    );
                    return normalized;
                });
            }
        }
    } else {
        // Reset carts for new transaction if not editing
        if (type === 'purchase') {
            advanceCart = [];
        } else {
            if (!saleTabs || !saleTabs.length) {
                initSaleTabs();
            }
            const activeTab = saleTabs.find(t => t.id === activeSaleTabId) || saleTabs[0];
            saleCart = activeTab.cart || [];
        }
    }

    if (type === 'purchase') {
        document.getElementById('posContent').innerHTML = `
            <div class="card border-0 shadow-sm pos-sale-card">
                <div class="card-body pb-2">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <h5 class="mb-0">${currentEditTxId ? 'Edit' : 'New'} Purchase ${currentEditTxId ? `(#${currentEditTxId})` : ''}</h5>
                        <span class="text-muted small">Save purchase below</span>
                    </div>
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
                                    ${getProductCategoryOptions()}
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
                            <button class="btn btn-outline-primary mb-3 w-100" onclick="addAdvanceItem()"><i class="fa-solid fa-cart-plus"></i> Add to cart</button>
                            <div class="form-group mb-3">
                                <label>Payment Type</label>
                                <select class="form-control" id="advPaymentMethod" onchange="togglePurchaseBankAccount()">
                                    <option value="cash">Cash</option>
                                    <option value="bank">Bank</option>
                                    <option value="easypaisa">Easypaisa</option>
                                    <option value="jazzcash">JazzCash</option>
                                </select>
                            </div>
                            <div class="form-group mb-3" id="advBankAccountArea" style="display:none;">
                                <label>Payment Account</label>
                                <select class="form-control" id="advBankAccount"><option value="">Select Account</option></select>
                            </div>
                            <div class="form-group mb-3">
                                <label>Amount Paid (Advance)</label>
                                <input type="number" class="form-control" id="advAmount" placeholder="Amount paid now" step="0.01" oninput="updateAdvanceTotals()">
                            </div>
                            <div class="form-group mb-3">
                                <label>Expected Delivery Date</label>
                                <input type="date" class="form-control" id="advDelivery">
                            </div>
                            <div class="form-group mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="advTransportFeePaid">
                                    <label class="form-check-label" for="advTransportFeePaid">Transport Fee Paid</label>
                                </div>
                            </div>
                            <div class="form-group mb-3">
                                <label>Notes</label>
                                <textarea class="form-control" id="advRemarks" placeholder="Additional notes..." rows="2"></textarea>
                            </div>
                            <div class="form-group mb-3">
                                <label>Cart Total</label>
                                <input type="number" class="form-control" id="advCartTotal" readonly step="0.01">
                            </div>
                            <div class="form-group mb-3">
                                <label>Remaining</label>
                                <input type="number" class="form-control" id="advRemaining" readonly step="0.01">
                            </div>
                        </div>
                        <div class="col-lg-8">
                            <h6 class="mb-2">Purchase cart</h6>
                            <div id="advanceCartArea" class="mb-2"></div>
                        </div>
                    </div>
                </div>
            <div class="pos-sale-action-bar border-top bg-white px-3 py-3">
                <div class="row g-2 align-items-center">
                    <div class="col-4 col-md-3">
                        <span class="text-muted small d-block">Total</span>
                        <span class="fw-bold fs-5" id="advTotalDisplay">Rs 0</span>
                    </div>
                    <div class="col-4 col-md-3">
                        <span class="text-muted small d-block">Remaining</span>
                        <span class="fw-semibold" id="advRemainingDisplay">Rs 0</span>
                    </div>
                        <div class="col-12 col-md-6 d-flex flex-wrap gap-2 justify-content-md-end align-items-center">
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="purchasePayFullAmount()">Pay full</button>
                        ${currentEditTxId ? '<button type="button" class="btn btn-outline-secondary btn-lg" onclick="currentEditTxId=null; renderSale(\'purchase\')">Cancel</button>' : ''}
                        <button type="button" class="btn btn-outline-secondary btn-lg" onclick="printSale('purchase')" aria-label="Print"><i class="fa-solid fa-print "></i></button>
                        <button type="button" class="btn btn-primary btn-lg flex-grow-1" id="btnSavePurchase" onclick="saveAdvancePurchase()"><i class="fa-solid fa-floppy-disk me-1"></i>${currentEditTxId ? 'Update' : 'Save'} purchase</button>
                    </div>
                </div>
            </div>
            </div>
        `;

        loadAdvProducts();
        renderAdvanceCart();
        updateAdvanceTotals();
        togglePurchaseBankAccount();
        return;
    }

    if (isRestaurantPos()) {
        renderRestaurantSale();
        return;
    }

    document.getElementById('posContent').innerHTML = `
        <div class="card border-0 shadow-sm pos-sale-card">
            <div class="card-body pb-2">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <h5 class="mb-0">${currentEditTxId ? 'Edit' : 'New'} Sale ${currentEditTxId ? `(#${currentEditTxId})` : ''}</h5>
                    <span class="text-muted small">${showSaleBarcodeField() ? '<i class="fa fa-barcode me-1"></i>Scan → Enter adds line · ' : ''}Save sale below</span>
                </div>
                <div id="saleTabsBarContainer"></div>
                <div class="row">
                    <div class="col-lg-4">
                        ${showSaleBarcodeField() ? `
                        <div class="form-group mb-3">
                            <label class="fw-semibold">Scan barcode</label>
                            <input type="text" class="form-control form-control-lg" id="saleBarcode" placeholder="Scan or type, press Enter" autocomplete="off" onkeydown="handleSaleBarcodeScan(event)">
                        </div>` : ''}
                        <div class="form-group mb-3">
                            <label>Customer Name</label>
                            <input list="saleCustomerList" type="text" class="form-control" id="saleCustomer" placeholder="Customer name">
                            <datalist id="saleCustomerList">
                                ${state.customers.map(customer => `<option value="${customer.name}"></option>`).join('')}
                            </datalist>
                        </div>
                        <div class="form-group mb-3">
                            <label>Mobile</label>
                            <input type="text" class="form-control" id="saleMobile" placeholder="03XXXXXXXXX">
                        </div>
                        <div class="form-group mb-3">
                            <label>Payment Type</label>
                            <select class="form-control" id="salePaymentMethod" onchange="toggleSaleBankAccount()">
                                <option value="cash">Cash</option>
                                <option value="bank">Bank</option>
                                <option value="easypaisa">Easypaisa</option>
                                <option value="jazzcash">JazzCash</option>
                            </select>
                        </div>
                        <div class="form-group mb-3" id="saleBankAccountArea" style="display:none;">
                            <label>Payment Account</label>
                            <select class="form-control" id="saleBankAccount"><option value="">Select Account</option></select>
                        </div>
                        <div class="form-group mb-3">
                            <label>Category</label>
                            <select class="form-control" id="saleCategory" onchange="loadSaleProducts()">
                                ${getProductCategoryOptions()}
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
                        <div class="row" id="saleProductCharges" style="display:none;">
                            <div class="col-md-6" id="saleDiscountArea" style="display:none;">
                                <div class="form-group mb-3">
                                    <label>Discount</label>
                                    <input type="text" class="form-control" id="saleDiscount" readonly>
                                </div>
                            </div>
                            <div class="col-md-6" id="saleTaxArea" style="display:none;">
                                <div class="form-group mb-3">
                                    <label>Tax</label>
                                    <input type="text" class="form-control" id="saleTax" readonly>
                                </div>
                            </div>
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
                        <div class="form-group mb-3">
                            <label>Notes</label>
                            <textarea class="form-control" id="saleRemarks" placeholder="Additional notes..." rows="2"></textarea>
                        </div>
                    </div>
                    <div class="col-lg-8">
                        <h6 class="mb-2">Sale cart</h6>
                        <div id="saleCartArea" class="mb-2"></div>
                    </div>
                </div>
            </div>
            <div class="pos-sale-action-bar border-top bg-white px-3 py-3">
                <div class="row g-2 align-items-center">
                    <div class="col-4 col-md-3">
                        <span class="text-muted small d-block">Total</span>
                        <span class="fw-bold fs-5" id="saleTotalDisplay">Rs 0</span>
                    </div>
                    <div class="col-4 col-md-3">
                        <span class="text-muted small d-block">Remaining</span>
                        <span class="fw-semibold" id="saleRemainingDisplay">Rs 0</span>
                    </div>
                    <div class="col-12 col-md-6 d-flex flex-wrap gap-2 justify-content-md-end align-items-center">
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="salePayFullAmount()" title="Received = total">Pay full</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="salePayCredit()" title="On credit">Credit</button>
                        ${currentEditTxId ? '<button type="button" class="btn btn-outline-secondary btn-lg" onclick="currentEditTxId=null; renderSale(\'sale\')">Cancel</button>' : ''}
                        <button type="button" class="btn btn-outline-secondary btn-lg" onclick="printSale('sale')" title="Print receipt" aria-label="Print receipt"><i class="fa-solid fa-print"></i></button>
                        <button type="button" class="btn btn-primary btn-lg flex-grow-1" id="btnSaveSale" onclick="saveSale()"><i class="fa-solid fa-floppy-disk me-1"></i>${currentEditTxId ? 'Update' : 'Save'} sale</button>
                    </div>
                </div>
            </div>
        </div>
    `;

    if (editTx) {
        const category = editTx.product_category || '';
        if (type === 'purchase') {
            if (category) {
                document.getElementById('advCategory').value = category;
            } else if (editTx.items) {
                try {
                    const items = JSON.parse(editTx.items);
                    if (items.length > 0 && items[0].category) {
                        document.getElementById('advCategory').value = items[0].category;
                    }
                } catch(e) {}
            }
            setTimeout(() => {
                const select = document.getElementById('advCompany');
                if (select) select.value = String(editTx.company_id || '');
            }, 0);
            document.getElementById('advAmount').value = parseAmount(editTx.paid);
            document.getElementById('advDelivery').value = editTx.delivery_date ? editTx.delivery_date.split(' ')[0] : '';
            document.getElementById('advTransportFeePaid').checked = !!editTx.transport_fee_paid;
            document.getElementById('advPaymentMethod').value = editTx.payment_method || 'cash';
            togglePurchaseBankAccount();
            if (editTx.bank_account_id) document.getElementById('advBankAccount').value = editTx.bank_account_id;
            if (document.getElementById('advRemarks')) {
                document.getElementById('advRemarks').value = editTx.remarks || '';
            }
        } else {
            if (category) {
                document.getElementById('saleCategory').value = category;
            } else if (editTx.items) {
                try {
                    const items = JSON.parse(editTx.items);
                    if (items.length > 0 && items[0].category) {
                        document.getElementById('saleCategory').value = items[0].category;
                    }
                } catch(e) {}
            }
            document.getElementById('saleCustomer').value = editTx.customer_name || '';
            document.getElementById('saleMobile').value = editTx.customer_mobile || '';
            document.getElementById('saleReceived').value = parseAmount(editTx.paid);
            document.getElementById('salePreBooking').checked = !!editTx.pre_booking;
            toggleSaleDeliveryDate();
            if (editTx.pre_booking) document.getElementById('saleDeliveryDate').value = editTx.delivery_date ? editTx.delivery_date.split(' ')[0] : '';
            document.getElementById('salePaymentMethod').value = editTx.payment_method || 'cash';
            toggleSaleBankAccount();
            if (editTx.bank_account_id) document.getElementById('saleBankAccount').value = editTx.bank_account_id;
            if (document.getElementById('saleRemarks')) {
                document.getElementById('saleRemarks').value = editTx.remarks || '';
            }
        }
    }

    if (type === 'purchase') {
        loadAdvProducts();
        renderAdvanceCart();
        updateAdvanceTotals();
        togglePurchaseBankAccount();
    } else {
        renderSaleTabsHeader();

        if (!currentEditTxId) {
            const activeTab = saleTabs.find(t => t.id === activeSaleTabId) || saleTabs[0];

            const customerEl = document.getElementById('saleCustomer');
            const mobileEl = document.getElementById('saleMobile');
            const paymentMethodEl = document.getElementById('salePaymentMethod');
            const remarksEl = document.getElementById('saleRemarks');
            const preBookingEl = document.getElementById('salePreBooking');
            const deliveryDateEl = document.getElementById('saleDeliveryDate');
            const receivedEl = document.getElementById('saleReceived');

            if (customerEl) customerEl.value = activeTab.customerName || '';
            if (mobileEl) mobileEl.value = activeTab.customerMobile || '';
            if (paymentMethodEl) paymentMethodEl.value = activeTab.paymentMethod || 'cash';
            if (remarksEl) remarksEl.value = activeTab.remarks || '';
            if (preBookingEl) preBookingEl.checked = !!activeTab.preBooking;
            if (deliveryDateEl) deliveryDateEl.value = activeTab.deliveryDate || '';
            if (receivedEl) receivedEl.value = activeTab.received || '';

            toggleSaleBankAccount();
            if (activeTab.bankAccountId && document.getElementById('saleBankAccount')) {
                document.getElementById('saleBankAccount').value = activeTab.bankAccountId;
            }
            toggleSaleDeliveryDate();
        }

        if (!currentEditTxId) {
            const inputsToTrack = [
                'saleCustomer', 'saleMobile', 'salePaymentMethod', 'saleBankAccount',
                'saleRemarks', 'salePreBooking', 'saleDeliveryDate', 'saleReceived'
            ];
            inputsToTrack.forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    const eventType = el.tagName === 'SELECT' || el.type === 'checkbox' || el.type === 'date' ? 'change' : 'input';
                    el.removeEventListener(eventType, saveActiveTabState);
                    el.addEventListener(eventType, saveActiveTabState);
                }
            });
        }

        loadSaleProducts();
        renderSaleCart();
        calcRemaining();
        updateCustomerAutoFill();
        toggleSaleBankAccount();
        if (showSaleBarcodeField()) {
            document.getElementById('saleBarcode')?.focus();
        }
        updateSaleTotals();
    }
}

function toggleSaleDeliveryDate() {
    const isChecked = document.getElementById('salePreBooking').checked;
    document.getElementById('saleDeliveryArea').style.display = isChecked ? 'block' : 'none';
}

function updateCustomerAutoFill() {
    const input = document.getElementById('saleCustomer');
    const mobileInput = document.getElementById('saleMobile');
    if (!input) return;
    //if (!input || !mobileInput) return;

    input.addEventListener('change', () => {
        const value = input.value.trim().toLowerCase();
        const customer = state.customers.find(c => c.name.trim().toLowerCase() === value || (c.mobile || '').trim() === value);
        if (customer) {
            input.value = customer.name || input.value;
            mobileInput.value = customer.mobile || '';
        }
        if (typeof saveActiveTabState === 'function') saveActiveTabState();
    });

    mobileInput.addEventListener('change', () => {
        const mobile = mobileInput.value.trim();
        const customer = state.customers.find(c => (c.mobile || '').trim() === mobile);
        if (customer) {
            input.value = customer.name || '';
        }
        if (typeof saveActiveTabState === 'function') saveActiveTabState();
    });
}

function toggleSaleBankAccount() {
    const method = document.getElementById('salePaymentMethod')?.value || 'cash';
    const area = document.getElementById('saleBankAccountArea');
    const select = document.getElementById('saleBankAccount');
    if (!area || !select) return;
    if (method === 'cash') {
        area.style.display = 'none';
        return;
    }
    const accounts = getBankAccountsByType(method);
    select.innerHTML = `<option value="">Select Account</option>${accounts.map(a => `<option value="${a.id}">${a.name}${a.account_number ? ' (' + a.account_number + ')' : ''}</option>`).join('')}`;
    area.style.display = 'block';
}

function togglePurchaseBankAccount() {
    const method = document.getElementById('advPaymentMethod')?.value || 'cash';
    const area = document.getElementById('advBankAccountArea');
    const select = document.getElementById('advBankAccount');
    if (!area || !select) return;
    if (method === 'cash') {
        area.style.display = 'none';
        return;
    }
    const accounts = getBankAccountsByType(method);
    select.innerHTML = `<option value="">Select Account</option>${accounts.map(a => `<option value="${a.id}">${a.name}${a.account_number ? ' (' + a.account_number + ')' : ''}</option>`).join('')}`;
    area.style.display = 'block';
}

async function renderRestaurantSale() {
    const menuProducts = [...state.products].sort((a, b) => String(a.name || '').localeCompare(String(b.name || '')));
    const categories = [...new Set(menuProducts.map(product => (product.category || '').trim()).filter(Boolean))]
        .sort((a, b) => a.localeCompare(b));
    const tabDefinitions = [
        { id: 'all', label: 'All Menu', products: menuProducts },
        ...categories.map(category => ({
            id: restaurantMenuTabId(category),
            label: category,
            products: menuProducts.filter(product => (product.category || '').trim() === category),
        })),
    ];
    const renderRestaurantProductCard = (product) => `
        <div class="col-4 col-md-3">
            <div class="card h-100 text-center cursor-pointer product-card-btn border-primary shadow-sm hover-elevate transition-all" onclick="addRestaurantItem(${parseInt(product.id, 10) || 0})">
                <div class="card-body p-2 d-flex flex-column justify-content-center align-items-center">
                    ${product.image ? `<img src="${getProductImageUrl(product.image)}" class="img-fluid mb-2 rounded" style="max-height:60px; object-fit:cover;" alt="${escapeHtml(product.name || '')}">` : '<div class="mb-2 bg-light rounded d-flex align-items-center justify-content-center" style="width:100%; height:60px;"><i class="fa fa-utensils text-muted fs-4"></i></div>'}
                    <h6 class="card-title text-truncate w-100 mb-1" style="font-size:0.8rem;" title="${escapeHtml(product.name || '')}">${escapeHtml(product.name || '')}</h6>
                    <p class="card-text text-success fw-bold mb-0" style="font-size:0.85rem;">Rs${formatAmount(product.sale_rate)}</p>
                </div>
            </div>
        </div>
    `;

    document.getElementById('posContent').innerHTML = `
        <div id="saleTabsBarContainer"></div>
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
                        <div class="mb-3">
                            <label class="small text-muted mb-1">Notes</label>
                            <textarea class="form-control form-control-sm" id="saleRemarks" placeholder="Additional notes..." rows="2"></textarea>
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
                            ${tabDefinitions.map((tab, index) => `
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link ${index === 0 ? 'active' : ''} fw-bold" id="tab-${tab.id}" data-bs-toggle="tab" data-bs-target="#menu-${tab.id}" type="button" role="tab">${escapeHtml(tab.label)}</button>
                                </li>
                            `).join('')}
                        </ul>
                        <div class="tab-content" id="menuTabsContent">
                            ${tabDefinitions.map((tab, index) => `
                                <div class="tab-pane fade ${index === 0 ? 'show active' : ''}" id="menu-${tab.id}" role="tabpanel">
                                    <div class="row g-2">
                                        ${tab.products.map(renderRestaurantProductCard).join('') || '<p class="text-muted small">No menu items found.</p>'}
                                    </div>
                                </div>
                            `).join('')}
                        </div>

                    </div>
                </div>
            </div>
        </div>
    `;

    // 1. Render the tabs header
    renderSaleTabsHeader();
    
    // 2. If NOT editing, populate the inputs from the active tab
    if (!currentEditTxId) {
        const activeTab = saleTabs.find(t => t.id === activeSaleTabId) || saleTabs[0];
        
        const customerEl = document.getElementById('saleCustomer');
        const mobileEl = document.getElementById('saleMobile');
        const remarksEl = document.getElementById('saleRemarks');
        const receivedEl = document.getElementById('saleReceived');
        
        if (customerEl) customerEl.value = activeTab.customerName || '';
        if (mobileEl) mobileEl.value = activeTab.customerMobile || '';
        if (remarksEl) remarksEl.value = activeTab.remarks || '';
        if (receivedEl) receivedEl.value = activeTab.received || '';
    }
    
    // 3. Attach event listeners to auto-save tab state on inputs
    if (!currentEditTxId) {
        const inputsToTrack = ['saleCustomer', 'saleMobile', 'saleRemarks', 'saleReceived'];
        inputsToTrack.forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                const eventType = el.tagName === 'SELECT' || el.type === 'checkbox' || el.type === 'date' ? 'change' : 'input';
                el.removeEventListener(eventType, saveActiveTabState);
                el.addEventListener(eventType, saveActiveTabState);
            }
        });
    }

    renderSaleCart();
    calcRemaining();
}

function restaurantMenuTabId(category) {
    const slug = String(category || '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');

    return slug ? `cat-${slug}` : 'cat-uncategorized';
}

function addRestaurantItem(productId) {
    const product = getProduct(productId);
    if (!product) return;

    const existing = saleCart.find(item => String(item.product_id) === String(product.id));
    if (existing) {
        existing.quantity += 1;
        existing.total = calculateItemPercentTotal(existing.quantity, existing.rate, existing.discount, existing.is_discount_visible, existing.tax, existing.is_tax_visible);
    } else {
        saleCart.push(normalizeItem({
            product_id: product.id,
            product_name: product.name,
            category: product.category,
            quantity: 1,
            unit: product.unit,
            rate: product.sale_rate,
            discount: product.discount,
            is_discount_visible: product.is_discount_visible,
            tax: product.tax,
            is_tax_visible: product.is_tax_visible,
            total: calculateItemPercentTotal(1, product.sale_rate, product.discount, product.is_discount_visible, product.tax, product.is_tax_visible)
        }));
    }

    renderSaleCart();
    updateSaleTotals();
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
                <thead><tr><th>Item</th><th>Qty</th>${saleCartShowsDiscount() ? '<th>Discount %</th>' : ''}${saleCartShowsTax() ? '<th>Tax %</th>' : ''}<th>Total</th><th>Action</th></tr></thead>
                <tbody>${saleCart.map((item, index) => `<tr><td>${item.product_name}</td><td><button class="btn btn-sm btn-light" onclick="decreaseSaleCartItem(${index})">-</button> <span class="mx-2">${formatAmount(item.quantity)}</span> <button class="btn btn-sm btn-light" onclick="increaseSaleCartItem(${index})">+</button></td>${saleCartShowsDiscount() ? `<td>${itemShowsDiscount(item) ? formatPercent(item.discount) : ''}</td>` : ''}${saleCartShowsTax() ? `<td>${itemShowsTax(item) ? formatPercent(item.tax) : ''}</td>` : ''}<td>${formatAmount(item.total)}</td><td><button class="btn btn-primary btn-sm" onclick="removeSaleItem(${index})"><i class="fa-solid fa-trash"></i>Remove</button></td></tr>`).join('')}</tbody>
            </table>
        `;
        return;
    }

    container.innerHTML = `
        <table class="table table-sm">
            <thead><tr><th>Product</th><th>Qty</th><th>Unit</th><th>Rate</th>${saleCartShowsDiscount() ? '<th>Discount %</th>' : ''}${saleCartShowsTax() ? '<th>Tax %</th>' : ''}<th>Total</th><th>Action</th></tr></thead>
            <tbody>${saleCart.map((item, index) => `<tr><td>${item.product_name}</td><td>${formatAmount(item.quantity)}</td><td>${item.unit}</td><td>${formatAmount(item.rate)}</td>${saleCartShowsDiscount() ? `<td>${itemShowsDiscount(item) ? formatPercent(item.discount) : ''}</td>` : ''}${saleCartShowsTax() ? `<td>${itemShowsTax(item) ? formatPercent(item.tax) : ''}</td>` : ''}<td>${formatAmount(item.total)}</td><td><button class="btn btn-primary btn-sm" onclick="removeSaleItem(${index})"><i class="fa-solid fa-trash"></i>Remove</button></td></tr>`).join('')}</tbody>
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

    const products = state.products.filter(product => {
        if (product.category !== category) return false;
        return currentEditTxId || parseAmount(product.stock) > 0;
    });

    select.innerHTML = products.length
        ? products.map(product => `<option value="${product.id}" data-rate="${product.sale_rate}" data-unit="${product.unit}" data-barcode="${product.barcode || ''}" data-discount="${product.discount || 0}" data-discount-visible="${parseInt(product.is_discount_visible || 0, 10) ? '1' : '0'}" data-tax="${product.tax || 0}" data-tax-visible="${parseInt(product.is_tax_visible || 0, 10) ? '1' : '0'}">${product.name} - stock: ${formatAmount(product.stock)}</option>`).join('')
        : '<option value="">No in-stock products</option>';
    updateSaleProductDetails();
}

function updateSaleProductDetails() {
    const select = document.getElementById('saleProduct');
    const option = select?.selectedOptions?.[0];
    if (!option) {
        document.getElementById('saleRate').value = '';
        document.getElementById('saleUnit').value = '';
        updateSaleChargeFields(null);
        document.getElementById('saleLineTotal').value = '';
        return;
    }

    document.getElementById('saleRate').value = option.dataset.rate || '';
    document.getElementById('saleUnit').value = option.dataset.unit || '';
    updateSaleChargeFields(option);
    calcSaleLineTotal();
}

function updateSaleChargeFields(option) {
    const discountVisible = option?.dataset.discountVisible === '1';
    const taxVisible = option?.dataset.taxVisible === '1';
    const discountArea = document.getElementById('saleDiscountArea');
    const taxArea = document.getElementById('saleTaxArea');
    const chargesArea = document.getElementById('saleProductCharges');
    const discountField = document.getElementById('saleDiscount');
    const taxField = document.getElementById('saleTax');

    if (discountField) discountField.value = discountVisible ? formatPercent(option?.dataset.discount || 0) : '';
    if (taxField) taxField.value = taxVisible ? formatPercent(option?.dataset.tax || 0) : '';
    if (discountArea) discountArea.style.display = discountVisible ? 'block' : 'none';
    if (taxArea) taxArea.style.display = taxVisible ? 'block' : 'none';
    if (chargesArea) chargesArea.style.display = (discountVisible || taxVisible) ? 'flex' : 'none';
}

function handleSaleBarcodeScan(event) {
    if (event.key !== 'Enter') return;
    event.preventDefault();

    const barcodeField = document.getElementById('saleBarcode');
    const product = getProductByBarcode(barcodeField?.value);
    if (!product) {
        posToast('No product found for this barcode.', 'error');
        return;
    }
    if (!currentEditTxId && parseAmount(product.stock) <= 0) {
        posToast('This product is out of stock.', 'error');
        barcodeField.value = '';
        barcodeField.focus();
        return;
    }

    document.getElementById('saleCategory').value = product.category;
    loadSaleProducts();
    document.getElementById('saleProduct').value = product.id;
    updateSaleProductDetails();
    document.getElementById('saleQty').value = parseAmount(document.getElementById('saleQty').value) || 1;
    calcSaleLineTotal();
    addSaleItem();
    barcodeField.value = '';
    barcodeField.focus();
}

function calcSaleLineTotal() {
    const quantity = parseAmount(document.getElementById('saleQty')?.value);
    const rate = parseAmount(document.getElementById('saleRate')?.value);
    const product = getProduct(document.getElementById('saleProduct')?.value);
    const total = calculateItemPercentTotal(
        quantity,
        rate,
        product?.discount || 0,
        product?.is_discount_visible || 0,
        product?.tax || 0,
        product?.is_tax_visible || 0
    );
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
        posToast('Select a product and enter a valid quantity and rate.', 'error');
        return;
    }
    if (!currentEditTxId && parseAmount(product.stock) <= 0) {
        posToast('This product is out of stock.', 'error');
        return;
    }

    saleCart.push(normalizeItem({
        product_id: product.id,
        product_name: product.name,
        category: product.category,
        quantity,
        unit,
        rate,
        discount: product.discount,
        is_discount_visible: product.is_discount_visible,
        tax: product.tax,
        is_tax_visible: product.is_tax_visible,
        total: calculateItemPercentTotal(quantity, rate, product.discount, product.is_discount_visible, product.tax, product.is_tax_visible)
    }));

    document.getElementById('saleQty').value = '';
    calcSaleLineTotal();
    renderSaleCart();
    updateSaleTotals();
    if (showSaleBarcodeField()) {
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
    const totalDisplay = document.getElementById('saleTotalDisplay');
    if (totalDisplay) totalDisplay.textContent = 'Rs ' + formatAmount(total);

    // Support restaurant POS total display element
    const totalText = document.getElementById('saleTotalText');
    if (totalText) totalText.textContent = formatAmount(total);

    calcRemaining();

    if (typeof saveActiveTabState === 'function') {
        saveActiveTabState();
    }
}

function calcRemaining() {
    const total = parseAmount(document.getElementById('saleTotal')?.value);
    const paid = parseAmount(document.getElementById('saleReceived')?.value);
    const remaining = total - paid;
    const field = document.getElementById('saleRemaining');
    if (field) field.value = formatAmount(remaining);
    const remDisplay = document.getElementById('saleRemainingDisplay');
    if (remDisplay) remDisplay.textContent = 'Rs ' + formatAmount(remaining);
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
        posToast('Select a product and enter a valid quantity and rate.', 'error');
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
    item.total = calculateItemPercentTotal(item.quantity, item.rate, item.discount, item.is_discount_visible, item.tax, item.is_tax_visible);
    renderSaleCart();
    updateSaleTotals();
}

function decreaseSaleCartItem(index) {
    const item = saleCart[index];
    if (!item) return;
    item.quantity = Math.max(1, parseAmount(item.quantity) - 1);
    item.total = calculateItemPercentTotal(item.quantity, item.rate, item.discount, item.is_discount_visible, item.tax, item.is_tax_visible);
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
    const totalDisplay = document.getElementById('advTotalDisplay');
    const remDisplay = document.getElementById('advRemainingDisplay');
    if (totalDisplay) totalDisplay.textContent = 'Rs ' + formatAmount(total);
    if (remDisplay) remDisplay.textContent = 'Rs ' + formatAmount(remaining);
}

async function saveSale() {
    if (!saleCart.length) {
        posToast('Add at least one product to the cart.', 'error');
        return;
    }
    if (!posBeginSave()) return;
    const btn = document.getElementById('btnSaveSale');
    if (btn) btn.disabled = true;

    const payload = {
        type: 'sale',
        customer_name: document.getElementById('saleCustomer').value,
        customer_mobile: document.getElementById('saleMobile').value,
        items: saleCart,
        total: parseAmount(document.getElementById('saleTotal').value),
        paid: parseAmount(document.getElementById('saleReceived').value),
        remaining: parseAmount(document.getElementById('saleRemaining').value),
        payment_method: document.getElementById('salePaymentMethod')?.value || 'cash',
        bank_account_id: document.getElementById('saleBankAccount')?.value || null,
        pre_booking: document.getElementById('salePreBooking')?.checked ? 1 : 0,
        delivery_date: document.getElementById('salePreBooking')?.checked ? document.getElementById('saleDeliveryDate').value : null,
        remarks: document.getElementById('saleRemarks')?.value || ''
    };

    const url = currentEditTxId 
        ? apiUrl + '/transactions/update/' + currentEditTxId 
        : apiUrl + '/transactions';

    const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(payload)
    });
    const result = await res.json().catch(() => ({}));
    if (!res.ok || result.success === false) {
        posToast(result.message || 'Could not save sale.', 'error');
        posEndSave();
        if (btn) btn.disabled = false;
        return;
    }

    const isEdit = !!currentEditTxId;
    posToast(isEdit ? 'Sale updated.' : 'Sale saved.');
    saleCart = [];
    currentEditTxId = null;

    if (!isEdit) {
        const savedTabId = activeSaleTabId;
        const tabIndex = saleTabs.findIndex(t => t.id === savedTabId);
        if (tabIndex !== -1) {
            saleTabs.splice(tabIndex, 1);
            if (saleTabs.length > 0) {
                const nextActiveIndex = Math.min(tabIndex, saleTabs.length - 1);
                activeSaleTabId = saleTabs[nextActiveIndex].id;
            } else {
                createNewSaleTab(false);
            }
            saveTabsToStorage();
        }
    }

    posEndSave();
    await loadData();
    if (document.getElementById('navSalesList')) {
        document.getElementById('navSalesList').click();
    } else {
        renderSale('sale');
    }
}

async function saveAdvancePurchase() {
    if (!advanceCart.length) {
        posToast('Add at least one product to the cart.', 'error');
        return;
    }
    if (!posBeginSave()) return;
    const pbtn = document.getElementById('btnSavePurchase');
    if (pbtn) pbtn.disabled = true;

    const companyId = document.getElementById('advCompany').value;
    if (!companyId) {
        posToast('Select a supplier first.', 'error');
        posEndSave();
        if (pbtn) pbtn.disabled = false;
        return;
    }

    const payload = {
        type: 'advance_purchase',
        company_id: companyId,
        items: advanceCart,
        paid: parseAmount(document.getElementById('advAmount').value),
        total: parseAmount(document.getElementById('advCartTotal').value),
        remaining: parseAmount(document.getElementById('advRemaining').value),
        delivery_date: document.getElementById('advDelivery').value || null,
        payment_method: document.getElementById('advPaymentMethod').value || 'cash',
        bank_account_id: document.getElementById('advBankAccount').value || null,
        transport_fee_paid: document.getElementById('advTransportFeePaid').checked ? 1 : 0,
        remarks: document.getElementById('advRemarks')?.value || ''
    };

    const url = currentEditTxId 
        ? apiUrl + '/transactions/update/' + currentEditTxId 
        : apiUrl + '/transactions';

    const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(payload)
    });
    const result = await res.json().catch(() => ({}));
    if (!res.ok || result.success === false) {
        posToast(result.message || 'Could not save purchase.', 'error');
        posEndSave();
        if (pbtn) pbtn.disabled = false;
        return;
    }

    posToast(currentEditTxId ? 'Purchase updated.' : 'Purchase saved.');
    advanceCart = [];
    currentEditTxId = null;
    posEndSave();
    await loadData();
    if (document.getElementById('navPurchasesList')) {
        document.getElementById('navPurchasesList').click();
    } else {
        renderSale('purchase');
    }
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
            paymentMethod: source.paymentMethod || 'cash',
            remarks: source.remarks || '',
            footer: 'Thank you for your business!'
        };
    }

    return {
        title: 'Purchase Receipt',
        partyLabel: 'Supplier',
        partyName: source.supplier || 'N/A',
        items: source.items || [],
        total: parseAmount(source.total),
        paid: parseAmount(source.paid),
        remaining: parseAmount(source.remaining),
        paymentMethod: source.paymentMethod || 'cash',
        delivery: source.delivery || 'N/A',
        remarks: source.remarks || '',
        transport_fee_paid: source.transport_fee_paid ? 'Yes' : 'No',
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
            posToast('Add items to the sale cart first.', 'error');
            return;
        }

        const data = buildReceiptData('sale', {
            customer: document.getElementById('saleCustomer').value,
            items: saleCart,
            total: document.getElementById('saleTotal').value,
            paid: document.getElementById('saleReceived').value,
            remaining: document.getElementById('saleRemaining').value,
            paymentMethod: document.getElementById('salePaymentMethod')?.value || 'cash',
            remarks: document.getElementById('saleRemarks')?.value || ''
        });

        printHtml(generateReceiptHTML(data, 'sale'));
        return;
    }

    if (!advanceCart.length) {
        posToast('Add items to the purchase cart first.', 'error');
        return;
    }

    const data = buildReceiptData('purchase', {
        supplier: getCompany(document.getElementById('advCompany').value)?.name || '',
        items: advanceCart,
        total: document.getElementById('advCartTotal').value,
        paid: document.getElementById('advAmount').value,
        remaining: document.getElementById('advRemaining').value,
        delivery: document.getElementById('advDelivery').value || 'N/A',
        paymentMethod: document.getElementById('advPaymentMethod')?.value || 'cash',
        remarks: document.getElementById('advRemarks')?.value || ''
    });

    printHtml(generateReceiptHTML(data, 'purchase'));
}

function escapeHtml(value) {
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function generateReceiptHTML(data, type, date = null) {
    const receiptDate = type === 'sale'
        ? formatSiteDateTime(date ? date : new Date())
        : formatSiteDate(date ? date : new Date());
    const discountHeader = itemsShowDiscount(data.items) ? '<th>Discount %</th>' : '';
    const taxHeader = itemsShowTax(data.items) ? '<th>Tax %</th>' : '';
    const deliveryLine = type === 'purchase' ? `<p>Expected Delivery Date: ${data.delivery}</p>` : '';
    const paymentLine = `<p><strong>Payment Method:</strong> ${paymentMethodLabel(data.paymentMethod)}</p>`;
    const remarksLine = data.remarks ? `<p><strong>Notes:</strong> ${escapeHtml(data.remarks)}</p>` : '<p><strong>Notes:</strong></p>';
    const transportFeeLine = data.transport_fee_paid ? `<p><strong>Transport Fee Paid:</strong> ${data.transport_fee_paid}</p>` : '';

    return `
    <html>
    <head>
        <title>${data.title}</title>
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
        ${renderReceiptBranding(data.title, receiptDate)}
        <p><b>${data.partyLabel}: ${data.partyName}</b></p>
        <table>
            <tr><th>Product</th><th>Qty</th><th>Unit</th><th>Rate</th>${discountHeader}${taxHeader}<th>Total</th></tr>
            ${getItemsTableRows(data.items)}
        </table>
        <p class="total">Total: Rs ${formatAmount(data.total)}</p>
        <p><b>Paid: Rs ${formatAmount(data.paid)}</b></p>
        <p>Remaining: Rs ${formatAmount(data.remaining)}</p>
        ${paymentLine}
        ${remarksLine}
        ${deliveryLine}
        ${transportFeeLine}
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
        `${apiUrl}/transactions?api=1&${filter}&paginate=1&perPage=500`,
        { headers: { 'Accept': 'application/json' } }
    );
    const result = await resp.json().catch(() => null);
    if (!resp.ok) {
        const message = result && (result.message || result.error)
            ? (result.message || result.error)
            : `Request failed with status ${resp.status}`;
        posToast(message, 'error');
        return;
    }

    // Support both the legacy raw-array response and the paginated
    // { data, pagination } response used by newer deployments.
    const responseTransactions = Array.isArray(result)
        ? result
        : (result && Array.isArray(result.data) ? result.data : []);
    const entityIdField = type === 'customer' ? 'customer_id' : 'company_id';
    const transactions = responseTransactions.filter(tx => String(tx[entityIdField]) === String(id));

    const entity = type === 'customer' ? getCustomer(id) : getCompany(id);
    const entityName = entity?.name || (type === 'customer' ? `Customer #${id}` : `Supplier #${id}`);
    const title = type === 'customer' ? 'Customer Transaction History' : 'Supplier Transaction History';

    let historySortDirection = 'DESC';
    const historyTableArea = document.getElementById('historyTableArea');
    const printBtn = document.getElementById('printHistoryBtn');
    const whatsappBtn = document.getElementById('whatsappHistoryModalBtn');

    function sortHistoryTransactions(items) {
        return [...items].sort((a, b) => {
            const aValue = new Date(a.date).getTime();
            const bValue = new Date(b.date).getTime();
            return historySortDirection === 'ASC' ? aValue - bValue : bValue - aValue;
        });
    }

    function getDateSortIcon() {
        return historySortDirection === 'ASC'
            ? '<i class="fa fa-sort-up ms-1"></i>'
            : '<i class="fa fa-sort-down ms-1"></i>';
    }

    function renderHistory() {
        let totalPurchases = 0;
        let totalPaid = 0;

        const sortedTransactions = sortHistoryTransactions(transactions);
        const rows = sortedTransactions.map(tx => {
            const isOriginal = ['sale', 'purchase', 'advance_purchase'].includes(tx.type);
            if (isOriginal) totalPurchases += parseAmount(tx.total);
            totalPaid += parseAmount(tx.paid);

            return `
                <tr>
                    <td>${formatSiteDate(tx.date)}</td>
                    <td>${(tx.type || '').replace(/_/g, ' ').toUpperCase()}</td>
                    <td>${getItemHistorySummary(getTransactionItems(tx))}</td>
                    <td>${escapeHtml(tx.remarks || '') || '—'}</td>
                    <td>${formatAmount(tx.total)}</td>
                    <td>${formatAmount(tx.paid)} ${paymentMethodBadge(tx.payment_method)}</td>
                    <!--td>${formatAmount(tx.remaining)}</td-->
                </tr>
            `;
        }).join('');

        const content = `
            <div class="mb-3">
                <p><strong>Name: ${entityName}</strong></p>
                <p><strong>Generated:</strong> ${new Date().toLocaleString()}</p>
            </div>
            <table class="table table-bordered table-sm">
                <thead>
                    <tr class="table-dark">
                        <th class="history-sort-date" role="button" tabindex="0" style="cursor:pointer" aria-label="Sort by date">Date ${getDateSortIcon()}</th>
                        <th>Type</th>
                        <th>Items</th>
                        <th>Notes</th>
                        <th>Total</th>
                        <th>Paid</th>
                        <!--th>Balance</th-->
                    </tr>
                </thead>
                <tbody>${rows || '<tr><td colspan="7" class="text-center">No transactions found</td></tr>'}</tbody>
            </table>
            <div class="row mt-3">
                <div class="col-md-6 offset-md-6 text-end">
                    <p class="mb-1"><strong>Total ${type === 'customer' ? 'Sales' : 'Purchases'}:</strong> Rs ${formatAmount(totalPurchases)}</p>
                    <p class="mb-1"><strong>Total Paid:</strong> Rs ${formatAmount(totalPaid)}</p>
                    <p class="mb-0 text-danger h5"><strong>Outstanding Balance:</strong> Rs ${formatAmount(totalPurchases - totalPaid)}</p>
                </div>
            </div>
        `;

        historyTableArea.innerHTML = content;
        document.getElementById('historyModalLabel').innerText = title;

        const dateHeader = historyTableArea.querySelector('.history-sort-date');
        if (dateHeader) {
            dateHeader.onclick = () => {
                historySortDirection = historySortDirection === 'ASC' ? 'DESC' : 'ASC';
                renderHistory();
            };
            dateHeader.onkeypress = (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    historySortDirection = historySortDirection === 'ASC' ? 'DESC' : 'ASC';
                    renderHistory();
                }
            };
        }

        printBtn.onclick = () => {
            printEntityHistory(type, id, sortedTransactions, entityName, title, totalPurchases, totalPaid);
        };

        whatsappBtn.onclick = () => {
            const mobile = entity?.mobile || entity?.contact || '';
            sendHistoryWhatsapp(type, entityName, mobile, sortedTransactions, totalPurchases, totalPaid);
        };
    }

    renderHistory();
    const modal = new bootstrap.Modal(document.getElementById('historyModal'));
    modal.show();
}

function printEntityHistory(type, id, transactions, entityName, title, totalPurchases, totalPaid) {
    const rows = transactions.map(tx => `
        <tr>
            <td>${formatSiteDate(tx.date)}</td>
            <td>${(tx.type || '').replace('_', ' ').toUpperCase()}</td>
            <td>${getItemHistorySummary(getTransactionItems(tx))}</td>
            <td>${escapeHtml(tx.remarks || '') || '—'}</td>
            <td>${formatAmount(tx.total)}</td>
            <td>${formatAmount(tx.paid)}</td>
            <td>${paymentMethodLabel(tx.payment_method)}</td>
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
            `<b>Name: ${entityName}</b>`,
            `Printed: ${new Date().toLocaleString()}`
        ])}
        <table>
            <thead><tr><th>Date</th><th>Type</th><th>Items</th><th>Notes</th><th>Total</th><th>Paid</th><th>Method</th><th>Balance</th></tr></thead>
            <tbody>${rows || '<tr><td colspan="8">No transactions found</td></tr>'}</tbody>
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

function sendHistoryWhatsapp(type, entityName, mobile, transactions, totalPurchases, totalPaid) {
    const normalizedMobile = normalizeWhatsappNumber(mobile);
    if (!normalizedMobile) {
        posToast('Mobile number is missing or invalid.', 'error');
        return;
    }

    const partyType = type === 'customer' ? 'Customer' : 'Supplier';
    const totalLabel = type === 'customer' ? 'Total Sales' : 'Total Purchases';
    
    let message = `Assalam o Alaikum ${entityName}, here is your ${partyType} account summary:\n\n`;
    
    // Summary
    message += `${totalLabel}: Rs ${formatAmount(totalPurchases)}\n`;
    message += `Total Paid: Rs ${formatAmount(totalPaid)}\n`;
    message += `Outstanding Balance: Rs ${formatAmount(totalPurchases - totalPaid)}\n\n`;
    
    // Brief Transaction List
    if (transactions.length > 0) {
        message += `Recent Transactions:\n`;
        // Show last 10 transactions
        const recent = transactions.slice(0, 10);
        recent.forEach(tx => {
            message += `${formatSiteDate(tx.date)} | ${tx.type.toUpperCase().replace(/_/g, ' ')} | Rs ${formatAmount(tx.paid)}\n`;
        });
        if (transactions.length > 10) {
            message += `... and ${transactions.length - 10} more.\n`;
        }
    }
    
    message += `\nThank you for your business!`;

    const whatsappUrl = `https://web.whatsapp.com/send?phone=${encodeURIComponent(normalizedMobile)}&text=${encodeURIComponent(message)}`;
    window.open(whatsappUrl, '_blank', 'noopener');
}

function sendSaleWhatsapp(id) {
    const tx = state.transactions.find(transaction => String(transaction.id) === String(id));
    if (!tx) {
        posToast('Sale data is not loaded. Please refresh the page.', 'error');
        return;
    }

    const customer = getCustomer(tx.customer_id);
    const mobile = normalizeWhatsappNumber(tx.customer_mobile || customer?.mobile || '');
    if (!mobile) {
        posToast('Customer mobile number is missing or invalid.', 'error');
        return;
    }

    const customerName = tx.customer_name || customer?.name || 'Customer';
    const itemNames = getItemNames(getTransactionItems(tx));
    let message = `Assalam o Alaikum ${customerName}, here is your sale receipt from ${siteName}.\n\n`;
    message += `Date: ${formatSiteDate(tx.date)}\n`;
    message += `Items: ${itemNames}\n`;
    message += `Total: Rs ${formatAmount(tx.total)}\n`;
    message += `Paid: Rs ${formatAmount(tx.paid)}\n`;
    message += `Remaining: Rs ${formatAmount(tx.remaining)}\n`;
    if (tx.remarks) message += `Notes: ${tx.remarks}\n`;
    message += `\nThank you for your business!`;

    const whatsappUrl = `https://web.whatsapp.com/send?phone=${encodeURIComponent(mobile)}&text=${encodeURIComponent(message)}`;
    window.open(whatsappUrl, '_blank', 'noopener');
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
            customer: tx.customer_name || getCustomer(tx.customer_id)?.name || 'Walk-in',
            items,
            total: tx.total,
            paid: tx.paid,
            remaining: tx.remaining,
            paymentMethod: tx.payment_method || 'cash',
            remarks: tx.remarks || ''
        }), 'sale', tx.date));
    }

    if (tx.type === 'purchase' || tx.type === 'advance_purchase') {
        printHtml(generateReceiptHTML(buildReceiptData('purchase', {
            supplier: getCompany(tx.company_id)?.name || 'N/A',
            items,
            total: tx.total,
            paid: tx.paid,
            remaining: tx.remaining,
            delivery: tx.delivery_date || 'N/A',
            paymentMethod: tx.payment_method || 'cash',
            remarks: tx.remarks || '',
            transport_fee_paid: tx.transport_fee_paid ? 'Yes' : 'No'
        }), 'purchase', tx.date));
    }

    if (tx.type === 'payment_received') {
        printHtml(generatePaymentReceiptHTML({
            customer: tx.customer_name || getCustomer(tx.customer_id)?.name || 'Walk-in',
            items,
            total: tx.total,
            paid: tx.paid,
            remaining: tx.remaining,
            paymentMethod: tx.payment_method || 'cash'
        }, tx.date));
    }

    if (tx.type === 'advance_payment') {
        printHtml(generatePurchasePaymentReceiptHTML({
            supplier: getCompany(tx.company_id)?.name || 'N/A',
            items,
            total: tx.total,
            paid: tx.paid,
            remaining: tx.remaining,
            paymentMethod: tx.payment_method || 'cash'
        }, tx.date));
    }
}
