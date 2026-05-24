<?php include "connection.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bill History | PBK POS</title>
    <link rel="stylesheet" href="bootstrap.css">
    <link rel="stylesheet" href="home.css">
</head>
<body>
<div class="dashboard">
    <?php $currentPage = 'bills'; include "sidebar.php"; ?>
    <header class="topbar">
        <h1 class="topbar-title">📄 Bill History</h1>
        <div class="topbar-right">
            <div class="topbar-user">
                <span>👤 <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></span>
                <a href="Main/logout.php" class="topbar-logout-btn">Logout</a>
            </div>
        </div>
    </header>
    <main class="main-content">

        <!-- SEARCH / FILTER -->
        <section class="card-section">
            <div class="card-header-tag">🔍 Search Bills</div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Search by Dealer or Invoice #</label>
                    <input type="text" id="billSearch" placeholder="Type to search..." oninput="filterBills()" />
                </div>
                <div class="form-group">
                    <label>Filter by Date</label>
                    <input type="date" id="billDateFilter" onchange="filterBills()" />
                </div>
            </div>
        </section>

        <!-- BILLS TABLE -->
        <section class="card-section">
            <div class="card-header-tag">📋 Saved Bills</div>
            <div class="table-wrapper">
                <table class="product-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Invoice No.</th>
                            <th>Sub-Dealer</th>
                            <th>Date</th>
                            <th>Total (Rs.)</th>
                            <th>Saved At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="billsTableBody"></tbody>
                </table>
                <p class="empty-msg" id="emptyMsg">No saved bills found.</p>
            </div>
        </section>

    </main>
</div>

<script>
let allBills = [];

function loadBills() {
    fetch('Main/get_bills.php')
        .then(r => r.json())
        .then(data => {
            allBills = data;
            renderBills(data);
        });
}

function renderBills(bills) {
    const tbody = document.getElementById('billsTableBody');
    const emptyMsg = document.getElementById('emptyMsg');
    tbody.innerHTML = '';

    if (bills.length === 0) {
        emptyMsg.style.display = 'block';
        return;
    }
    emptyMsg.style.display = 'none';

    bills.forEach((b, i) => {
        const savedAt = new Date(b.created_at).toLocaleString('en-LK', {
            year: 'numeric', month: 'short', day: 'numeric',
            hour: '2-digit', minute: '2-digit'
        });
        tbody.innerHTML += `<tr>
            <td>${i + 1}</td>
            <td><span style="font-weight:700;color:#6366f1;">#${b.sales_id}</span></td>
            <td>${escapeHtml(b.sub_name)}</td>
            <td>${b.bill_date}</td>
            <td><strong>Rs. ${parseFloat(b.total_amount).toFixed(2)}</strong></td>
            <td style="font-size:12px;color:#64748b;">${savedAt}</td>
            <td class="action-btns">
                <button class="btn-edit" onclick="viewBill('${escapeHtml(b.filename)}')">👁️ View</button>
                <button class="btn-primary" style="padding:5px 12px;font-size:12px;border-radius:8px;" onclick="reprintBill('${escapeHtml(b.filename)}')">🖨️ Print</button>
            </td>
        </tr>`;
    });
}

function filterBills() {
    const search = document.getElementById('billSearch').value.toLowerCase();
    const dateFilter = document.getElementById('billDateFilter').value;

    let filtered = allBills;

    if (search) {
        filtered = filtered.filter(b =>
            b.sub_name.toLowerCase().includes(search) ||
            String(b.sales_id).includes(search)
        );
    }

    if (dateFilter) {
        filtered = filtered.filter(b => b.bill_date === dateFilter);
    }

    renderBills(filtered);
}

function viewBill(filename) {
    window.open('bills/' + filename, '_blank', 'width=350,height=650');
}

function reprintBill(filename) {
    const w = window.open('bills/' + filename, '_blank', 'width=350,height=650');
    w.onload = function() {
        w.print();
    };
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

loadBills();
</script>
</body>
</html>
