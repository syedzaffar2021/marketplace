<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JAPPAN STEEL CORPORATION - Full Edition</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, sans-serif; }
        body { background: #f0f2f5; }
        .header { background: #1e3c72; color: white; padding: 15px; text-align: center; }
        .container { display: flex; min-height: 100vh; }
        .sidebar { width: 260px; background: #2c3e50; color: white; }
        .sidebar div { padding: 12px 20px; cursor: pointer; border-bottom: 1px solid #34495e; font-size: 14px; }
        .sidebar div:hover { background: #34495e; }
        .content { flex: 1; padding: 20px; overflow-y: auto; }
        .card { background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3,1fr); gap: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 5px; }
        .btn { padding: 8px 15px; border: none; border-radius: 5px; cursor: pointer; margin: 2px; font-size: 13px; }
        .btn-primary { background: #3498db; color: white; }
        .btn-success { background: #27ae60; color: white; }
        .btn-warning { background: #f39c12; color: white; }
        .btn-danger { background: #e74c3c; color: white; }
        .btn-sm { padding: 4px 8px; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; background: white; }
        th { background: #34495e; color: white; padding: 10px; text-align: left; }
        td { padding: 10px; border-bottom: 1px solid #ecf0f1; }
        .status-paid { background: #27ae60; color: white; padding: 3px 8px; border-radius: 3px; }
        .status-partial { background: #f39c12; color: white; padding: 3px 8px; border-radius: 3px; }
        .status-pending { background: #e74c3c; color: white; padding: 3px 8px; border-radius: 3px; }
        .dashboard-numbers { display: grid; grid-template-columns: repeat(4,1fr); gap: 15px; margin-bottom: 20px; }
        .dashboard-card { background: white; padding: 20px; border-radius: 10px; text-align: center; }
        .dashboard-card h3 { font-size: 14px; color: #7f8c8d; }
        .dashboard-card .value { font-size: 24px; font-weight: bold; color: #2c3e50; }
        .small-note { font-size: 12px; color: #7f8c8d; margin-top: 5px; }
        .tab { display: flex; margin-bottom: 20px; }
        .tab button { background: #ecf0f1; border: none; padding: 10px 20px; cursor: pointer; }
        .tab button.active { background: #3498db; color: white; }
    </style>
</head>
<body>
    <div class="header">
        <h1>🏗️ JAPPAN STEEL CORPORATION</h1>
        <p>Complete Management System with Edit/Delete</p>
    </div>
    
    <div class="container">
        <div class="sidebar">
            <div onclick="showSection('dashboard')">📊 Dashboard</div>
            <div onclick="showSection('steel')">🔩 Steel (Saria)</div>
            <div onclick="showSection('cement')">🧱 Cement</div>
            <div onclick="showSection('products')">📦 Other Products</div>
            <div onclick="showSection('companies')">🏢 Companies/Suppliers</div>
            <div onclick="showSection('advancePurchase')">💰 Advance Purchase</div>
            <div onclick="showSection('sale')">🛒 New Sale</div>
            <div onclick="showSection('customers')">👥 Customers</div>
            <div onclick="showSection('transactions')">📋 All Transactions</div>
            <div onclick="showSection('payments')">💳 Pending Payments</div>
            <div onclick="showSection('receipt')">🧾 Receipt</div>
            <div onclick="showSection('reports')">📈 Reports</div>
            <div onclick="showSection('rates')">⚙️ Change Rates</div>
            <div onclick="showSection('backup')">💾 Backup</div>
        </div>
        
        <div class="content" id="content"></div>
    </div>

    <script>
        let data = {
            steel: {
                '3 Sutar': { stock: 5000, rate: 62, purchaseRate: 58000 },
                '4 Sutar': { stock: 4500, rate: 64, purchaseRate: 60000 },
                '5 Sutar': { stock: 3000, rate: 66, purchaseRate: 62000 },
                '6 Sutar': { stock: 2000, rate: 68, purchaseRate: 64000 },
                'Pen Steel': { stock: 1000, rate: 72, purchaseRate: 68000 }
            },
            cement: {
                'Cherat Cement Company Limited': { stock: 0, rate: 380, purchaseRate: 350 },
                'Bestway Cement Limited': { stock: 0, rate: 390, purchaseRate: 360 },
                'Lucky Cement Limited': { stock: 0, rate: 385, purchaseRate: 355 },
                'Kohat Cement Company Limited': { stock: 0, rate: 375, purchaseRate: 345 },
                'Fauji Cement Company Limited': { stock: 0, rate: 380, purchaseRate: 350 },
                'Askari Cement Limited': { stock: 0, rate: 370, purchaseRate: 340 },
                'Maple Leaf Cement Factory Limited': { stock: 0, rate: 365, purchaseRate: 335 },
                'Dandot Cement Company Limited': { stock: 0, rate: 360, purchaseRate: 330 },
                'Pioneer Cement Limited': { stock: 0, rate: 375, purchaseRate: 345 },
                'Gharibwal Cement Limited': { stock: 0, rate: 380, purchaseRate: 350 }
            },
            products: {
                'Building Wire': { stock: 500, rate: 110, unit: 'kg' },
                'Pillars': { stock: 300, rate: 45, unit: 'ft' },
                'Rings': { stock: 400, rate: 85, unit: 'kg' },
                'Banas': { stock: 1000, rate: 25, unit: 'ft' },
                'Cheek': { stock: 800, rate: 30, unit: 'ft' },
                'Ghaddar': { stock: 600, rate: 35, unit: 'ft' },
                'TRs': { stock: 700, rate: 40, unit: 'ft' },
                'Chowka 30': { stock: 200, rate: 30, unit: 'piece' },
                'Chowka 40': { stock: 150, rate: 40, unit: 'piece' },
                'Chowka 50': { stock: 100, rate: 50, unit: 'piece' },
                'Khaiee': { stock: 500, rate: 15, unit: 'number' }
            },
            companies: [
                { id: 1, name: 'Mughal Steel', contact: '0333-1234567', address: 'Lahore' },
                { id: 2, name: 'Agha Steel', contact: '0333-7654321', address: 'Karachi' }
            ],
            advancePurchases: [],
            customers: [],
            transactions: []
        };

        window.onload = function() {
            loadData();
            showDashboard();
        };

        function showSection(section) {
            if(section === 'dashboard') showDashboard();
            if(section === 'steel') showSteel();
            if(section === 'cement') showCement();
            if(section === 'products') showProducts();
            if(section === 'companies') showCompanies();
            if(section === 'advancePurchase') showAdvancePurchase();
            if(section === 'sale') showSale();
            if(section === 'customers') showCustomers();
            if(section === 'transactions') showTransactions();
            if(section === 'payments') showPayments();
            if(section === 'receipt') showReceipt();
            if(section === 'reports') showReports();
            if(section === 'rates') showRates();
            if(section === 'backup') showBackup();
        }

        function showDashboard() {
            let todayTotal = 0, todayReceived = 0;
            let today = new Date().toDateString();

            data.transactions.forEach(t => {
                if(new Date(t.date).toDateString() === today) {
                    todayTotal += t.total || 0;
                    todayReceived += t.paid || 0;
                }
            });

            let now = new Date();
            let weekAgo = new Date(now.getTime() - 7*24*60*60*1000);
            let monthAgo = new Date(now.getFullYear(), now.getMonth(), 1);
            let yearAgo = new Date(now.getFullYear(), 0, 1);

            let weeklyTotal = 0, monthlyTotal = 0, yearlyTotal = 0;
            data.transactions.forEach(t => {
                let d = new Date(t.date);
                if(d >= weekAgo) weeklyTotal += t.total || 0;
                if(d >= monthAgo) monthlyTotal += t.total || 0;
                if(d >= yearAgo) yearlyTotal += t.total || 0;
            });

            let html = `
                <div class="dashboard-numbers">
                    <div class="dashboard-card">
                        <h3>Today's Sale</h3>
                        <div class="value">Rs. ${todayTotal.toLocaleString()}</div>
                    </div>
                    <div class="dashboard-card">
                        <h3>This Week</h3>
                        <div class="value">Rs. ${weeklyTotal.toLocaleString()}</div>
                    </div>
                    <div class="dashboard-card">
                        <h3>This Month</h3>
                        <div class="value">Rs. ${monthlyTotal.toLocaleString()}</div>
                    </div>
                    <div class="dashboard-card">
                        <h3>This Year</h3>
                        <div class="value">Rs. ${yearlyTotal.toLocaleString()}</div>
                    </div>
                </div>
                
                <div class="card">
                    <h2>Recent Transactions</h2>
                    <table>
                        <thead>
                            <tr><th>Date</th><th>Customer</th><th>Items</th><th>Total</th><th>Paid</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            ${data.transactions.slice(-5).reverse().map(t => `
                                <tr>
                                    <td>${new Date(t.date).toLocaleDateString()}</td>
                                    <td>${t.customerName || 'N/A'}</td>
                                    <td>${t.items || '-'}</td>
                                    <td>Rs. ${(t.total || 0).toLocaleString()}</td>
                                    <td>Rs. ${(t.paid || 0).toLocaleString()}</td>
                                    <td><span class="status-${t.paid >= t.total ? 'paid' : 'partial'}">${t.paid >= t.total ? 'Paid' : 'Partial'}</span></td>
                                </tr>
                            `).join('') || '<tr><td colspan="6" style="text-align:center">No transactions</td></tr>'}
                        </tbody>
                    </table>
                </div>
            `;
            document.getElementById('content').innerHTML = html;
        }

        function showSteel() {
            let html = `
                <div class="card">
                    <h2>🔩 Steel Stock (Saria)</h2>
                    <div class="grid-2">
                        <div>
                            <h3>Current Stock</h3>
                            <table>
                                <thead><tr><th>Type</th><th>Stock (Kg)</th><th>Rate/Kg</th><th>Purchase Rate/Ton</th><th>Actions</th></tr></thead>
                                <tbody>
                                    ${Object.entries(data.steel).map(([name, info]) => `
                                        <tr>
                                            <td>${name}</td>
                                            <td>${info.stock} Kg</td>
                                            <td>Rs. ${info.rate}</td>
                                            <td>Rs. ${info.purchaseRate}</td>
                                            <td>
                                                <button class="btn btn-primary btn-sm" onclick="editSteelItem('${name}')">Edit</button>
                                                <button class="btn btn-danger btn-sm" onclick="deleteSteelItem('${name}')">Delete</button>
                                            </td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                            <button class="btn btn-success" onclick="addNewSteelType()">+ Add New Type</button>
                        </div>
                        <div>
                            <h3>Add Stock (Purchase)</h3>
                            <div class="form-group">
                                <label>Supplier/Company</label>
                                <select id="steelCompany">
                                    <option value="">Select Company</option>
                                    ${data.companies.map(c => `<option value="${c.id}">${c.name}</option>`).join('')}
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Type</label>
                                <select id="steelType">
                                    ${Object.keys(data.steel).map(name => `<option value="${name}">${name}</option>`).join('')}
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Tons (1 Ton = 1000 Kg)</label>
                                <input type="number" id="steelTons" placeholder="Enter tons">
                            </div>
                            <div class="form-group">
                                <label>Purchase Rate (Per Ton)</label>
                                <input type="number" id="steelPurchaseRate" placeholder="Rate per ton">
                            </div>
                            <button class="btn btn-primary" onclick="addSteel()">Add Stock</button>
                        </div>
                    </div>
                </div>
            `;
            document.getElementById('content').innerHTML = html;
        }

        function addSteel() {
            let companyId = document.getElementById('steelCompany').value;
            let type = document.getElementById('steelType').value;
            let tons = parseFloat(document.getElementById('steelTons').value);
            let rate = parseFloat(document.getElementById('steelPurchaseRate').value);
            
            if(!companyId) { alert('Please select a supplier'); return; }
            if(tons > 0) {
                let kg = tons * 1000;
                data.steel[type].stock += kg;
                if(rate > 0) data.steel[type].purchaseRate = rate;

                data.transactions.push({
                    date: new Date(),
                    type: 'purchase',
                    category: 'steel',
                    companyId: parseInt(companyId),
                    item: type,
                    quantity: tons,
                    unit: 'ton',
                    rate: rate,
                    total: tons * rate,
                    remarks: 'Stock purchase'
                });

                saveData();
                alert(`${tons} Tons (${kg} Kg) added successfully!`);
                showSteel();
            }
        }

        function editSteelItem(oldName) {
            let newName = prompt('Enter new name for this steel type:', oldName);
            if (!newName || newName === oldName) return;
            if (data.steel[newName]) {
                alert('A type with this name already exists. Please choose a different name.');
                return;
            }
            data.steel[newName] = { ...data.steel[oldName] };
            delete data.steel[oldName];
            saveData();
            showSteel();
        }

        function deleteSteelItem(name) {
            if (confirm(`Are you sure you want to delete "${name}"? This may affect existing transactions.`)) {
                delete data.steel[name];
                saveData();
                showSteel();
            }
        }

        function addNewSteelType() {
            let newName = prompt('Enter new steel type name (e.g., "8 Sutar"):' );
            if (!newName) return;
            if (data.steel[newName]) {
                alert('Type already exists.');
                return;
            }
            data.steel[newName] = { stock: 0, rate: 0, purchaseRate: 0 };
            saveData();
            showSteel();
        }

        function showCement() {
            let html = `
                <div class="card">
                    <h2>🧱 Cement Stock</h2>
                    <div class="grid-2">
                        <div>
                            <h3>Current Stock</h3>
                            <table>
                                <thead><tr><th>Brand</th><th>Stock (Bags)</th><th>Rate/Bag</th><th>Purchase Rate</th><th>Actions</th></tr></thead>
                                <tbody>
                                    ${Object.entries(data.cement).map(([name, info]) => `
                                        <tr>
                                            <td>${name}</td>
                                            <td>${info.stock} Bags</td>
                                            <td>Rs. ${info.rate}</td>
                                            <td>Rs. ${info.purchaseRate}</td>
                                            <td>
                                                <button class="btn btn-primary btn-sm" onclick="editCementItem('${name}')">Edit</button>
                                                <button class="btn btn-danger btn-sm" onclick="deleteCementItem('${name}')">Delete</button>
                                            </td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                            <button class="btn btn-success" onclick="addNewCementBrand()">+ Add New Brand</button>
                        </div>
                        <div>
                            <h3>Add Stock</h3>
                            <div class="form-group">
                                <label>Supplier/Company</label>
                                <select id="cementCompany">
                                    <option value="">Select Company</option>
                                    ${data.companies.map(c => `<option value="${c.id}">${c.name}</option>`).join('')}
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Brand</label>
                                <select id="cementBrand">
                                    ${Object.keys(data.cement).map(name => `<option value="${name}">${name}</option>`).join('')}
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Bags</label>
                                <input type="number" id="cementBags" placeholder="Number of bags">
                            </div>
                            <div class="form-group">
                                <label>Purchase Rate (Per Bag)</label>
                                <input type="number" id="cementPurchaseRate" placeholder="Rate per bag">
                            </div>
                            <button class="btn btn-primary" onclick="addCement()">Add Stock</button>
                        </div>
                    </div>
                </div>
            `;
            document.getElementById('content').innerHTML = html;
        }

        function addCement() {
            let companyId = document.getElementById('cementCompany').value;
            let brand = document.getElementById('cementBrand').value;
            let bags = parseFloat(document.getElementById('cementBags').value);
            let rate = parseFloat(document.getElementById('cementPurchaseRate').value);
            
            if(!companyId) { alert('Please select a supplier'); return; }
            if(bags > 0) {
                data.cement[brand].stock += bags;
                if(rate > 0) data.cement[brand].purchaseRate = rate;

                data.transactions.push({
                    date: new Date(),
                    type: 'purchase',
                    category: 'cement',
                    companyId: parseInt(companyId),
                    item: brand,
                    quantity: bags,
                    unit: 'bag',
                    rate: rate,
                    total: bags * rate,
                    remarks: 'Stock purchase'
                });

                saveData();
                alert(`${bags} bags added successfully!`);
                showCement();
            }
        }

        function editCementItem(oldName) {
            let newName = prompt('Enter new name for this cement brand:', oldName);
            if (!newName || newName === oldName) return;
            if (data.cement[newName]) {
                alert('A brand with this name already exists.');
                return;
            }
            data.cement[newName] = { ...data.cement[oldName] };
            delete data.cement[oldName];
            saveData();
            showCement();
        }

        function deleteCementItem(name) {
            if (confirm(`Are you sure you want to delete "${name}"?`)) {
                delete data.cement[name];
                saveData();
                showCement();
            }
        }

        function addNewCementBrand() {
            let newName = prompt('Enter new cement brand name:');
            if (!newName) return;
            if (data.cement[newName]) {
                alert('Brand already exists.');
                return;
            }
            data.cement[newName] = { stock: 0, rate: 0, purchaseRate: 0 };
            saveData();
            showCement();
        }

        function showProducts() {
            let html = `
                <div class="card">
                    <h2>📦 Other Products</h2>
                    <button class="btn btn-success" onclick="addNewProduct()">+ Add New Product</button>
                    <table>
                        <thead><tr><th>Product</th><th>Stock</th><th>Unit</th><th>Rate</th><th>Actions</th></tr></thead>
                        <tbody>
                            ${Object.entries(data.products).map(([name, info]) => `
                                <tr>
                                    <td>${name}</td>
                                    <td>${info.stock}</td>
                                    <td>${info.unit}</td>
                                    <td>Rs. ${info.rate}</td>
                                    <td>
                                        <button class="btn btn-primary btn-sm" onclick="editProductItem('${name}')">Edit</button>
                                        <button class="btn btn-danger btn-sm" onclick="deleteProductItem('${name}')">Delete</button>
                                    </td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            `;
            document.getElementById('content').innerHTML = html;
        }

        function editProductItem(oldName) {
            let newName = prompt('Enter new product name:', oldName);
            if (!newName || newName === oldName) return;
            if (data.products[newName]) {
                alert('Product already exists.');
                return;
            }
            data.products[newName] = { ...data.products[oldName] };
            delete data.products[oldName];
            saveData();
            showProducts();
        }

        function deleteProductItem(name) {
            if (confirm(`Delete product "${name}"?`)) {
                delete data.products[name];
                saveData();
                showProducts();
            }
        }

        function addNewProduct() {
            let name = prompt('Enter new product name:');
            if (!name) return;
            if (data.products[name]) {
                alert('Product already exists.');
                return;
            }
            let unit = prompt('Enter unit (e.g., kg, ft, piece):', 'piece');
            let rate = parseFloat(prompt('Enter selling rate:', '0')) || 0;
            data.products[name] = { stock: 0, rate: rate, unit: unit };
            saveData();
            showProducts();
        }

        function showCompanies() {
            let html = `
                <div class="card">
                    <h2>🏢 Companies / Suppliers</h2>
                    <button class="btn btn-success" onclick="showAddCompany()">+ Add Company</button>
                    <table>
                        <thead><tr><th>ID</th><th>Name</th><th>Contact</th><th>Address</th><th>Actions</th></tr></thead>
                        <tbody>
                            ${data.companies.map(c => `
                                <tr>
                                    <td>${c.id}</td>
                                    <td>${c.name}</td>
                                    <td>${c.contact}</td>
                                    <td>${c.address}</td>
                                    <td>
                                        <button class="btn btn-primary btn-sm" onclick="editCompany(${c.id})">Edit</button>
                                        <button class="btn btn-danger btn-sm" onclick="deleteCompany(${c.id})">Delete</button>
                                    </td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            `;
            document.getElementById('content').innerHTML = html;
        }

        function showAddCompany() {
            let name = prompt('Enter company name:');
            let contact = prompt('Enter contact number:');
            let address = prompt('Enter address:');
            if(name && contact) {
                let newId = data.companies.length ? Math.max(...data.companies.map(c => c.id)) + 1 : 1;
                data.companies.push({ id: newId, name, contact, address });
                saveData();
                showCompanies();
            }
        }

        function editCompany(id) {
            let company = data.companies.find(c => c.id === id);
            if(company) {
                let newName = prompt('Edit name:', company.name);
                if(newName) company.name = newName;
                let newContact = prompt('Edit contact:', company.contact);
                if(newContact) company.contact = newContact;
                let newAddress = prompt('Edit address:', company.address);
                if(newAddress) company.address = newAddress;
                saveData();
                showCompanies();
            }
        }

        function deleteCompany(id) {
            if(confirm('Are you sure? This will not delete related transactions but may cause inconsistencies.')) {
                data.companies = data.companies.filter(c => c.id !== id);
                saveData();
                showCompanies();
            }
        }

        function showAdvancePurchase() {
            let html = `
                <div class="card">
                    <h2>💰 Advance Purchase (Prepayment for Future Stock)</h2>
                    <div class="grid-2">
                        <div>
                            <h3>Record New Advance Payment</h3>
                            <div class="form-group">
                                <label>Supplier/Company</label>
                                <select id="advCompany">
                                    <option value="">Select Company</option>
                                    ${data.companies.map(c => `<option value="${c.id}">${c.name}</option>`).join('')}
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Product Category</label>
                                <select id="advCategory">
                                    <option value="steel">Steel</option>
                                    <option value="cement">Cement</option>
                                    <option value="products">Other Products</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Product (optional)</label>
                                <input type="text" id="advProduct" placeholder="e.g., 3 Sutar, Lucky Cement">
                            </div>
                            <div class="form-group">
                                <label>Quantity (in unit)</label>
                                <input type="number" id="advQty" placeholder="Quantity">
                            </div>
                            <div class="form-group">
                                <label>Locked Rate (per unit)</label>
                                <input type="number" id="advRate" placeholder="Rate at which price is locked">
                            </div>
                            <div class="form-group">
                                <label>Amount Paid (Advance)</label>
                                <input type="number" id="advAmount" placeholder="Amount paid now">
                            </div>
                            <div class="form-group">
                                <label>Expected Delivery Date</label>
                                <input type="date" id="advDelivery">
                            </div>
                            <button class="btn btn-success" onclick="saveAdvancePurchase()">Record Advance Payment</button>
                        </div>
                        <div>
                            <h3>Pending Advance Purchases</h3>
                            <table>
                                <thead><tr><th>Date</th><th>Company</th><th>Product</th><th>Qty</th><th>Locked Rate</th><th>Paid</th><th>Status</th><th>Actions</th></tr></thead>
                                <tbody>
                                    ${data.advancePurchases.filter(ap => !ap.received).map(ap => {
                                        let company = data.companies.find(c => c.id === ap.companyId) || { name: 'Unknown' };
                                        return `<tr>
                                            <td>${new Date(ap.date).toLocaleDateString()}</td>
                                            <td>${company.name}</td>
                                            <td>${ap.product || ap.category}</td>
                                            <td>${ap.qty}</td>
                                            <td>Rs. ${ap.rate}</td>
                                            <td>Rs. ${ap.amountPaid}</td>
                                            <td><span class="status-pending">Pending</span></td>
                                            <td>
                                                <button class="btn btn-success btn-sm" onclick="markAdvanceReceived(${ap.id})">Mark Received</button>
                                                <button class="btn btn-primary btn-sm" onclick="editAdvance(${ap.id})">Edit</button>
                                                <button class="btn btn-danger btn-sm" onclick="deleteAdvance(${ap.id})">Delete</button>
                                            </td>
                                        </tr>`;
                                    }).join('') || '<tr><td colspan="8">No pending advance purchases</td></tr>'}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            `;
            document.getElementById('content').innerHTML = html;
        }

        function saveAdvancePurchase() {
            let companyId = document.getElementById('advCompany').value;
            let category = document.getElementById('advCategory').value;
            let product = document.getElementById('advProduct').value;
            let qty = parseFloat(document.getElementById('advQty').value);
            let rate = parseFloat(document.getElementById('advRate').value);
            let amount = parseFloat(document.getElementById('advAmount').value);
            let delivery = document.getElementById('advDelivery').value;

            if(!companyId || !qty || !rate || !amount) {
                alert('Please fill all required fields');
                return;
            }

            let advance = {
                id: Date.now(),
                date: new Date(),
                companyId: parseInt(companyId),
                category: category,
                product: product,
                qty: qty,
                rate: rate,
                amountPaid: amount,
                expectedDelivery: delivery,
                received: false
            };
            data.advancePurchases.push(advance);

            data.transactions.push({
                date: new Date(),
                type: 'advance_payment',
                companyId: parseInt(companyId),
                amount: amount,
                remarks: `Advance for ${qty} ${product} @ Rs. ${rate}`
            });

            saveData();
            alert('Advance payment recorded');
            showAdvancePurchase();
        }

        function markAdvanceReceived(id) {
            let adv = data.advancePurchases.find(a => a.id === id);
            if(adv) {
                adv.received = true;
                saveData();
                showAdvancePurchase();
            }
        }

        function editAdvance(id) {
            let adv = data.advancePurchases.find(a => a.id === id);
            if(!adv) return;
            let newQty = prompt('Enter new quantity:', adv.qty);
            if(newQty) adv.qty = parseFloat(newQty);
            let newRate = prompt('Enter new locked rate:', adv.rate);
            if(newRate) adv.rate = parseFloat(newRate);
            let newAmount = prompt('Enter new amount paid:', adv.amountPaid);
            if(newAmount) adv.amountPaid = parseFloat(newAmount);
            saveData();
            showAdvancePurchase();
        }

        function deleteAdvance(id) {
            if(confirm('Delete this advance record?')) {
                data.advancePurchases = data.advancePurchases.filter(a => a.id !== id);
                saveData();
                showAdvancePurchase();
            }
        }

        function showSale() {
            let html = `
                <div class="card">
                    <h2>💰 New Sale</h2>
                    <div class="grid-2">
                        <div>
                            <div class="form-group">
                                <label>Customer Name</label>
                                <input type="text" id="saleCustomer" placeholder="Customer name">
                            </div>
                            <div class="form-group">
                                <label>Mobile</label>
                                <input type="text" id="saleMobile" placeholder="03XXXXXXXXX">
                            </div>
                            <div class="form-group">
                                <label>Category</label>
                                <select id="saleCategory" onchange="loadSaleProducts()">
                                    <option value="steel">Steel</option>
                                    <option value="cement">Cement</option>
                                    <option value="products">Other Products</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Product</label>
                                <select id="saleProduct"></select>
                            </div>
                            <div class="form-group">
                                <label>Quantity</label>
                                <input type="number" id="saleQty" placeholder="Quantity">
                            </div>
                            <div class="form-group">
                                <label>Unit</label>
                                <select id="saleUnit">
                                    <option value="kg">Kg</option>
                                    <option value="bag">Bag</option>
                                    <option value="ft">Feet</option>
                                    <option value="piece">Piece</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Rate</label>
                                <input type="number" id="saleRate" readonly>
                            </div>
                            <div class="form-group">
                                <label>Total</label>
                                <input type="number" id="saleTotal" readonly>
                            </div>
                            <div class="form-group">
                                <label>Amount Received</label>
                                <input type="number" id="saleReceived" onkeyup="calcRemaining()">
                            </div>
                            <div class="form-group">
                                <label>Remaining</label>
                                <input type="number" id="saleRemaining" readonly>
                            </div>
                            <button class="btn btn-success" onclick="saveSale()">Save Sale</button>
                            <button class="btn btn-primary" onclick="calcTotal()">Calculate</button>
                        </div>
                    </div>
                </div>
            `;
            document.getElementById('content').innerHTML = html;
            loadSaleProducts();
        }

        function loadSaleProducts() {
            let cat = document.getElementById('saleCategory').value;
            let select = document.getElementById('saleProduct');
            let options = '';
            
            if(cat === 'steel') {
                options = Object.keys(data.steel).map(p => `<option value="${p}">${p}</option>`).join('');
                document.getElementById('saleRate').value = data.steel[Object.keys(data.steel)[0]]?.rate || 0;
            } else if(cat === 'cement') {
                options = Object.keys(data.cement).map(p => `<option value="${p}">${p}</option>`).join('');
                document.getElementById('saleRate').value = data.cement[Object.keys(data.cement)[0]]?.rate || 0;
            } else {
                options = Object.keys(data.products).map(p => `<option value="${p}">${p}</option>`).join('');
                document.getElementById('saleRate').value = data.products[Object.keys(data.products)[0]]?.rate || 0;
            }
            select.innerHTML = options;
        }

        function calcTotal() {
            let qty = parseFloat(document.getElementById('saleQty').value) || 0;
            let rate = parseFloat(document.getElementById('saleRate').value) || 0;
            document.getElementById('saleTotal').value = qty * rate;
            calcRemaining();
        }

        function calcRemaining() {
            let total = parseFloat(document.getElementById('saleTotal').value) || 0;
            let received = parseFloat(document.getElementById('saleReceived').value) || 0;
            document.getElementById('saleRemaining').value = total - received;
        }

        function saveSale() {
            let name = document.getElementById('saleCustomer').value;
            let mobile = document.getElementById('saleMobile').value;
            let cat = document.getElementById('saleCategory').value;
            let product = document.getElementById('saleProduct').value;
            let qty = parseFloat(document.getElementById('saleQty').value);
            let unit = document.getElementById('saleUnit').value;
            let rate = parseFloat(document.getElementById('saleRate').value);
            let total = parseFloat(document.getElementById('saleTotal').value);
            let received = parseFloat(document.getElementById('saleReceived').value);
            
            if(!name || qty <= 0) {
                alert('Please fill all fields');
                return;
            }
            
            if(cat === 'steel') data.steel[product].stock -= qty;
            if(cat === 'cement') data.cement[product].stock -= qty;
            if(cat === 'products') data.products[product].stock -= qty;
            
            data.transactions.push({
                date: new Date(),
                type: 'sale',
                customerName: name,
                customerMobile: mobile,
                items: `${product} - ${qty} ${unit}`,
                total: total,
                paid: received,
                remaining: total - received
            });
            
            let cust = data.customers.find(c => c.mobile === mobile);
            if(!cust) {
                data.customers.push({
                    name: name,
                    mobile: mobile,
                    totalPurchases: total,
                    totalPaid: received,
                    balance: total - received
                });
            } else {
                cust.totalPurchases += total;
                cust.totalPaid += received;
                cust.balance += (total - received);
            }
            
            saveData();
            alert('Sale saved!');
            showDashboard();
        }

        function showCustomers() {
            let html = `
                <div class="card">
                    <h2>👥 Customers</h2>
                    <button class="btn btn-success" onclick="showAddCustomer()">+ Add Customer</button>
                    <table>
                        <thead><tr><th>Name</th><th>Mobile</th><th>Total</th><th>Paid</th><th>Balance</th><th>Actions</th></tr></thead>
                        <tbody>
                            ${data.customers.map((c, index) => `
                                <tr>
                                    <td>${c.name}</td>
                                    <td>${c.mobile}</td>
                                    <td>Rs. ${c.totalPurchases}</td>
                                    <td>Rs. ${c.totalPaid}</td>
                                    <td>Rs. ${c.balance}</td>
                                    <td>
                                        <button class="btn btn-primary btn-sm" onclick="editCustomer('${c.mobile}')">Edit</button>
                                        <button class="btn btn-danger btn-sm" onclick="deleteCustomer('${c.mobile}')">Delete</button>
                                        <button class="btn btn-primary btn-sm" onclick="whatsapp('${c.mobile}')">WhatsApp</button>
                                    </td>
                                </tr>
                            `).join('') || '<tr><td colspan="6">No customers</td></tr>'}
                        </tbody>
                    </table>
                </div>
            `;
            document.getElementById('content').innerHTML = html;
        }

        function showAddCustomer() {
            let name = prompt('Enter customer name:');
            let mobile = prompt('Enter mobile number:');
            if(name && mobile) {
                data.customers.push({
                    name: name,
                    mobile: mobile,
                    totalPurchases: 0,
                    totalPaid: 0,
                    balance: 0
                });
                saveData();
                showCustomers();
            }
        }

        function editCustomer(mobile) {
            let cust = data.customers.find(c => c.mobile === mobile);
            if(!cust) return;
            let newName = prompt('Edit name:', cust.name);
            if(newName) cust.name = newName;
            let newMobile = prompt('Edit mobile:', cust.mobile);
            if(newMobile) {
                if(data.customers.some(c => c.mobile === newMobile && c.mobile !== mobile)) {
                    alert('Mobile number already used by another customer.');
                } else {
                    cust.mobile = newMobile;
                }
            }
            saveData();
            showCustomers();
        }

        function deleteCustomer(mobile) {
            if(confirm('Delete this customer? This will not delete their transactions.')) {
                data.customers = data.customers.filter(c => c.mobile !== mobile);
                saveData();
                showCustomers();
            }
        }

        function showTransactions() {
            let html = `
                <div class="card">
                    <h2>📋 All Transactions</h2>
                    <table>
                        <thead>
                            <tr><th>Date</th><th>Type</th><th>Customer/Company</th><th>Details</th><th>Amount</th><th>Paid</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            ${data.transactions.slice().reverse().map((t, index) => {
                                let dateStr = new Date(t.date).toLocaleDateString();
                                let type = t.type || 'sale';
                                let party = t.customerName || '';
                                if(t.companyId) {
                                    let comp = data.companies.find(c => c.id === t.companyId);
                                    party = comp ? comp.name : 'Unknown Company';
                                }
                                let details = t.items || t.remarks || '';
                                let amount = t.total || t.amount || 0;
                                let paid = t.paid || 0;
                                return `<tr>
                                    <td>${dateStr}</td>
                                    <td>${type}</td>
                                    <td>${party}</td>
                                    <td>${details}</td>
                                    <td>Rs. ${amount}</td>
                                    <td>Rs. ${paid}</td>
                                    <td>
                                        <button class="btn btn-primary btn-sm" onclick="editTransaction(${index})">Edit</button>
                                        <button class="btn btn-danger btn-sm" onclick="deleteTransaction(${index})">Delete</button>
                                    </td>
                                </tr>`;
                            }).join('') || '<tr><td colspan="7">No transactions</td></tr>'}
                        </tbody>
                    </table>
                </div>
            `;
            document.getElementById('content').innerHTML = html;
        }

        function editTransaction(index) {
            let t = data.transactions[index];
            if (!t) return;
            if (t.type === 'sale') {
                let newTotal = prompt('Enter new total amount:', t.total);
                if (newTotal) t.total = parseFloat(newTotal);
                let newPaid = prompt('Enter new paid amount:', t.paid);
                if (newPaid) t.paid = parseFloat(newPaid);
                t.remaining = t.total - t.paid;
            } else {
                let newAmount = prompt('Enter new amount:', t.amount || t.total);
                if (newAmount) {
                    if (t.amount) t.amount = parseFloat(newAmount);
                    else t.total = parseFloat(newAmount);
                }
            }
            saveData();
            showTransactions();
        }

        function deleteTransaction(index) {
            if (confirm('Delete this transaction? This may affect stock and customer balances.')) {
                data.transactions.splice(index, 1);
                saveData();
                showTransactions();
            }
        }

        function showPayments() {
            let html = `
                <div class="card">
                    <h2>💳 Pending Payments</h2>
                    <table>
                        <thead><tr><th>Customer</th><th>Total</th><th>Paid</th><th>Balance</th><th>Action</th></tr></thead>
                        <tbody>
                            ${data.customers.filter(c => c.balance > 0).map(c => `
                                <tr>
                                    <td>${c.name}</td>
                                    <td>Rs. ${c.totalPurchases}</td>
                                    <td>Rs. ${c.totalPaid}</td>
                                    <td>Rs. ${c.balance}</td>
                                    <td><button class="btn btn-success" onclick="receivePayment('${c.mobile}')">Receive</button></td>
                                </tr>
                            `).join('') || '<tr><td colspan="5">No pending payments</td></tr>'}
                        </tbody>
                    </table>
                </div>
            `;
            document.getElementById('content').innerHTML = html;
        }

        function receivePayment(mobile) {
            let amount = prompt('Enter amount received:');
            if(amount) {
                let customer = data.customers.find(c => c.mobile === mobile);
                customer.balance -= parseFloat(amount);
                customer.totalPaid += parseFloat(amount);
                
                data.transactions.push({
                    date: new Date(),
                    type: 'Payment Received',
                    customerName: customer.name,
                    amount: parseFloat(amount)
                });
                
                saveData();
                showPayments();
            }
        }

        function showReceipt() {
            let html = `
                <div class="card">
                    <h2>🧾 Generate Receipt</h2>
                    <div class="form-group">
                        <label>Select Customer</label>
                        <select id="receiptCustomer" onchange="generateReceipt()">
                            <option value="">Select</option>
                            ${data.customers.map(c => `<option value="${c.mobile}">${c.name} - ${c.mobile}</option>`).join('')}
                        </select>
                    </div>
                    <div id="receipt"></div>
                </div>
            `;
            document.getElementById('content').innerHTML = html;
        }

        function generateReceipt() {
            let mobile = document.getElementById('receiptCustomer').value;
            if (!mobile) return;
            let customer = data.customers.find(c => c.mobile === mobile);
            let transactions = data.transactions.filter(t => t.customerMobile === mobile);
            
            let html = `
                <div style="border: 2px solid #000; padding: 20px; margin-top: 20px; background: white;">
                    <h3 style="text-align:center">JAPPAN STEEL CORPORATION</h3>
                    <p><strong>Customer:</strong> ${customer.name}</p>
                    <p><strong>Mobile:</strong> ${customer.mobile}</p>
                    <table style="width:100%; border-collapse:collapse; margin:10px 0;">
                        <tr><th>Date</th><th>Items</th><th>Amount</th></tr>
                        ${transactions.map(t => `
                            <tr><td>${new Date(t.date).toLocaleDateString()}</td><td>${t.items || 'Payment'}</td><td>Rs. ${(t.total || t.amount).toLocaleString()}</td></tr>
                        `).join('')}
                    </table>
                    <p><strong>Total Purchases: Rs. ${customer.totalPurchases.toLocaleString()}</strong></p>
                    <p><strong>Total Paid: Rs. ${customer.totalPaid.toLocaleString()}</strong></p>
                    <p><strong>Remaining Balance: Rs. ${customer.balance.toLocaleString()}</strong></p>
                    <button class="btn btn-success" onclick="whatsapp('${mobile}')">Send via WhatsApp</button>
                </div>
            `;
            document.getElementById('receipt').innerHTML = html;
        }

        function showReports() {
            let html = `
                <div class="card">
                    <h2>📈 Sales & Purchase Reports</h2>
                    <div class="tab">
                        <button class="active" onclick="loadReport('daily')">Daily</button>
                        <button onclick="loadReport('weekly')">Weekly</button>
                        <button onclick="loadReport('monthly')">Monthly</button>
                        <button onclick="loadReport('yearly')">Yearly</button>
                    </div>
                    <div id="reportContent">Select a period</div>
                </div>
            `;
            document.getElementById('content').innerHTML = html;
            loadReport('daily');
        }

        function loadReport(period) {
            let now = new Date();
            let start, end;
            if (period === 'daily') {
                start = new Date(now.getFullYear(), now.getMonth(), now.getDate());
                end = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1);
            } else if (period === 'weekly') {
                let day = now.getDay();
                start = new Date(now.getFullYear(), now.getMonth(), now.getDate() - day);
                end = new Date(now.getFullYear(), now.getMonth(), now.getDate() + (6 - day) + 1);
            } else if (period === 'monthly') {
                start = new Date(now.getFullYear(), now.getMonth(), 1);
                end = new Date(now.getFullYear(), now.getMonth() + 1, 1);
            } else if (period === 'yearly') {
                start = new Date(now.getFullYear(), 0, 1);
                end = new Date(now.getFullYear() + 1, 0, 1);
            }

            let salesTotal = 0, purchaseTotal = 0, paymentsTotal = 0;
            let sales = [], purchases = [], payments = [];

            data.transactions.forEach(t => {
                let d = new Date(t.date);
                if (d >= start && d < end) {
                    if (t.type === 'sale') {
                        salesTotal += t.total || 0;
                        sales.push(t);
                    } else if (t.type === 'purchase') {
                        purchaseTotal += t.total || 0;
                        purchases.push(t);
                    } else if (t.type === 'Payment Received' || t.type === 'advance_payment') {
                        paymentsTotal += t.amount || 0;
                        payments.push(t);
                    }
                }
            });

            let html = `
                <h3>${period.charAt(0).toUpperCase() + period.slice(1)} Report (${start.toLocaleDateString()} - ${new Date(end.getTime()-1).toLocaleDateString()})</h3>
                <div class="grid-3">
                    <div class="dashboard-card">
                        <h3>Total Sales</h3>
                        <div class="value">Rs. ${salesTotal.toLocaleString()}</div>
                    </div>
                    <div class="dashboard-card">
                        <h3>Total Purchases</h3>
                        <div class="value">Rs. ${purchaseTotal.toLocaleString()}</div>
                    </div>
                    <div class="dashboard-card">
                        <h3>Payments Received</h3>
                        <div class="value">Rs. ${paymentsTotal.toLocaleString()}</div>
                    </div>
                </div>
                <h4>Sales</h4>
                <table><tr><th>Date</th><th>Customer</th><th>Items</th><th>Total</th></tr>
                ${sales.map(s => `<tr><td>${new Date(s.date).toLocaleDateString()}</td><td>${s.customerName}</td><td>${s.items}</td><td>Rs. ${s.total}</td></tr>`).join('') || '<tr><td colspan="4">No sales</td></tr>'}
                </table>
                <h4>Purchases</h4>
                <table><tr><th>Date</th><th>Company</th><th>Item</th><th>Qty</th><th>Total</th></tr>
                ${purchases.map(p => {
                    let company = data.companies.find(c => c.id === p.companyId) || { name: 'Unknown' };
                    return `<tr><td>${new Date(p.date).toLocaleDateString()}</td><td>${company.name}</td><td>${p.item}</td><td>${p.quantity} ${p.unit}</td><td>Rs. ${p.total}</td></tr>`;
                }).join('') || '<tr><td colspan="5">No purchases</td></tr>'}
                </table>
            `;
            document.getElementById('reportContent').innerHTML = html;

            document.querySelectorAll('.tab button').forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
        }

        function showRates() {
            let html = `
                <div class="card">
                    <h2>⚙️ Change Rates</h2>
                    <div class="grid-2">
                        <div>
                            <h3>Steel (Per Kg)</h3>
                            ${Object.entries(data.steel).map(([name, info]) => `
                                <div class="form-group">
                                    <label>${name}</label>
                                    <input type="number" id="rate_${name}" value="${info.rate}" class="rate-input">
                                </div>
                            `).join('')}
                        </div>
                        <div>
                            <h3>Cement (Per Bag)</h3>
                            ${Object.entries(data.cement).map(([name, info]) => `
                                <div class="form-group">
                                    <label>${name}</label>
                                    <input type="number" id="rate_${name}" value="${info.rate}" class="rate-input">
                                </div>
                            `).join('')}
                        </div>
                    </div>
                    <button class="btn btn-success" onclick="saveRates()">Save All Rates</button>
                </div>
            `;
            document.getElementById('content').innerHTML = html;
        }

        function saveRates() {
            Object.keys(data.steel).forEach(name => {
                let newRate = parseFloat(document.getElementById(`rate_${name}`).value);
                if(newRate > 0) data.steel[name].rate = newRate;
            });
            Object.keys(data.cement).forEach(name => {
                let newRate = parseFloat(document.getElementById(`rate_${name}`).value);
                if(newRate > 0) data.cement[name].rate = newRate;
            });
            saveData();
            alert('Rates updated!');
        }

        function showBackup() {
            let html = `
                <div class="card">
                    <h2>💾 Backup & Restore</h2>
                    <button class="btn btn-primary" onclick="backup()">Download Backup</button>
                    <br><br>
                    <input type="file" id="restoreFile" accept=".json">
                    <button class="btn btn-success" onclick="restore()">Restore Data</button>
                    <br><br>
                    <h3>Namecheap Upload Guide:</h3>
                    <ol>
                        <li>Click "Download Backup"</li>
                        <li>Go to Namecheap.com → Login → cPanel</li>
                        <li>Open File Manager → public_html</li>
                        <li>Upload the backup file</li>
                    </ol>
                </div>
            `;
            document.getElementById('content').innerHTML = html;
        }

        function saveData() {
            localStorage.setItem('jappanDataFull', JSON.stringify(data));
        }

        function loadData() {
            let saved = localStorage.getItem('jappanDataFull');
            if(saved) data = JSON.parse(saved);
        }

        function backup() {
            let dataStr = JSON.stringify(data);
            let blob = new Blob([dataStr], {type: 'application/json'});
            let url = URL.createObjectURL(blob);
            let a = document.createElement('a');
            a.href = url;
            a.download = 'jappan_backup_full.json';
            a.click();
        }

        function restore() {
            let file = document.getElementById('restoreFile').files[0];
            let reader = new FileReader();
            reader.onload = function(e) {
                data = JSON.parse(e.target.result);
                saveData();
                alert('Data restored!');
            };
            reader.readAsText(file);
        }

        function whatsapp(mobile) {
            window.open(`https://wa.me/${mobile}`, '_blank');
        }
    </script>
</body>
</html>
