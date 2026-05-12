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
    bind('navReport', 'report');

    renderCurrentPanel();
}

async function renderCurrentPanel(preserveContent = false) {
    if (!preserveContent) {
        document.getElementById('posContent').innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>';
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
        report: 'navReport',
    };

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
        case 'report': await renderReports(); break;
        default: await renderDashboard();
    }

    const activeId = activeMap[currentPanel] || 'navDashboard';
    document.querySelectorAll('#posTabs .nav-link').forEach(link => link.classList.remove('active'));
    document.getElementById(activeId)?.classList.add('active');
}

init();
