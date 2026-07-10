async function loadData() {
    await fetchAll();
}

async function init() {
    await loadData();

    const bind = (id, panel) => {
        const element = document.getElementById(id);
        if (!element) return;
        element.onclick = () => {
            document.querySelectorAll('#posTabs .nav-link').forEach(link => {
                link.classList.remove('active');
                link.setAttribute('aria-selected', 'false');
                link.tabIndex = -1;
            });
            element.classList.add('active');
            element.setAttribute('aria-selected', 'true');
            element.tabIndex = 0;
            if (currentPanel !== panel) {
                // clear searches and filters on tab switch
                for (const k of Object.keys(searchState)) {
                    searchState[k] = '';
                }
                for (const k of Object.keys(filterState)) {
                    delete filterState[k];
                }
                for (const key in paginationState) paginationState[key] = 1;
                currentEditTxId = null; // Reset edit state when switching tabs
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
    bind('navSalesList', 'sales-list');
    bind('navPurchase', 'purchase');
    bind('navPurchasesList', 'purchases-list');
    bind('navBankAccounts', 'bank-accounts');
    bind('navTransactions', 'transactions');
    bind('navPendingPayments', 'pending-payments');
    bind('navPendingPurchases', 'pending-purchases');
    bind('navPettyCash', 'petty-cash');
    bind('navReport', 'report');

    renderCurrentPanel();
}

async function renderCurrentPanel(preserveContent = false) {
    const posContentEl = document.getElementById('posContent');
    if (!preserveContent && posContentEl) {
        posContentEl.setAttribute('aria-busy', 'true');
        posContentEl.innerHTML = '<div class="text-center py-5 ux-pos-loading" role="status"><div class="spinner-border text-primary mb-3" aria-hidden="true"></div><p class="text-muted mb-0">Loading this screen…</p><p class="text-muted small mt-1 mb-0">Please wait</p></div>';
    }

    const activeMap = {
        dashboard: 'navDashboard',
        products: 'navProducts',
        companies: 'navCompanies',
        customers: 'navCustomers',
        sale: 'navSale',
        'sales-list': 'navSalesList',
        purchase: 'navPurchase',
        'purchases-list': 'navPurchasesList',
        'bank-accounts': 'navBankAccounts',
        transactions: 'navTransactions',
        'pending-payments': 'navPendingPayments',
        'pending-purchases': 'navPendingPurchases',
        'petty-cash': 'navPettyCash',
        report: 'navReport',
    };

    try {
        switch (currentPanel) {
            case 'products': await renderProducts(); break;
            case 'companies': await renderCompanies(); break;
            case 'customers': await renderCustomers(); break;
            case 'sale': await renderSale('sale'); break;
            case 'sales-list': await renderSalesList(); break;
            case 'purchase': await renderSale('purchase'); break;
            case 'purchases-list': await renderPurchasesList(); break;
            case 'bank-accounts': await renderBankAccounts(); break;
            case 'transactions': await renderTransactions(); break;
            case 'pending-payments': await renderPendingPayments(); break;
            case 'pending-purchases': await renderPendingPurchases(); break;
            case 'petty-cash': window.location.href = '/petty-cash'; break;
            case 'report': await renderReports(); break;
            default: await renderDashboard();
        }
    } catch (error) {
        console.error(`Failed to render ${currentPanel}:`, error);
        if (posContentEl) {
            posContentEl.innerHTML = `<div class="alert alert-danger m-3" role="alert">Unable to load this screen: ${escapeHtml(error.message || 'Unknown server error')}</div>`;
        }
        posToast(error.message || 'Failed to load this screen.', 'error');
    }

    const activeId = activeMap[currentPanel] || 'navDashboard';
    document.querySelectorAll('#posTabs .nav-link').forEach(link => link.classList.remove('active'));
    document.getElementById(activeId)?.classList.add('active');

    document.querySelectorAll('#posTabs .nav-link').forEach((link) => {
        const isAct = link.id === activeId;
        link.setAttribute('aria-selected', isAct ? 'true' : 'false');
        link.tabIndex = isAct ? 0 : -1;
    });

    const posContentDone = document.getElementById('posContent');
    if (posContentDone) {
        posContentDone.setAttribute('aria-busy', 'false');
    }
}

init();
