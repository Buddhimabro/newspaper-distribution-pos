<?php include "connection.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Stock | PBK</title>
    <link rel="stylesheet" href="bootstrap.css">
    <link rel="stylesheet" href="home.css">
</head>
<body>
<div class="dashboard">
    <?php $currentPage = 'stock'; include "sidebar.php"; ?>

    <?php if (!in_array($_SESSION['role'] ?? 'operator', ['admin', 'manager'])): ?>
        <header class="topbar"><h1 class="topbar-title">Access Denied</h1></header>
        <main class="main-content"><p style="padding:30px;color:#f43f5e;font-size:18px;">You do not have permission to access this page.</p></main></div></body></html>
        <?php exit; endif; ?>

    <header class="topbar">
        <h1 class="topbar-title">Daily Stock</h1>
        <div class="topbar-right">
            <div class="topbar-user">
                <span>👤 <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></span>
                <a href="Main/logout.php" class="topbar-logout-btn">Logout</a>
            </div>
        </div>
    </header>
    <main class="main-content">

        <!-- ADD STOCK FORM -->
        <section class="card-section">
            <div class="card-header-tag">Receive Stock</div>
            <form id="addStockForm">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="stockDate">Date</label>
                        <input type="date" id="stockDate" name="date" value="<?= date('Y-m-d') ?>" required />
                    </div>
                    <div class="form-group">
                        <label for="stockProductId">Product ID</label>
                        <input type="number" id="stockProductId" placeholder="Enter Product ID" min="1" oninput="selectProductById()" />
                    </div>
                    <div class="form-group">
                        <label for="stockProduct">Product</label>
                        <select id="stockProduct" name="fk_product_id" required onchange="syncProductId()">
                            <option value="">Select Product</option>
                            <?php
                                $rs = Database::search("SELECT * FROM product WHERE deleted_at IS NULL ORDER BY product_name ASC");
                                while ($row = $rs->fetch_assoc()) {
                                    echo '<option value="'.$row['product_id'].'">'.$row['product_name'].'</option>';
                                }
                            ?>
                        </select>
                        <small id="productHint" style="color:#64748b;font-size:11px;display:none;"></small>
                    </div>
                    <div class="form-group">
                        <label for="stockQty">Qty Received</label>
                        <input type="number" id="stockQty" name="quantity_recevied" placeholder="0" required />
                    </div>
                    <div class="form-group">
                        <label for="stockUnit">Unit Price (Rs.)</label>
                        <input type="number" id="stockUnit" name="unit_price" placeholder="0.00" step="0.01" required />
                    </div>
                    <div class="form-group">
                        <label for="stockSelling">Selling Price (Rs.)</label>
                        <input type="number" id="stockSelling" name="selling_price" placeholder="0.00" step="0.01" required />
                    </div>
                </div>
                <button type="submit" class="btn-primary">+ Add Stock</button>
            </form>
        </section>

        <!-- STOCK TABLE -->
        <section class="card-section">
            <div class="card-header-tag">Today's Stock</div>
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;flex-wrap:wrap;">
                <label style="font-weight:600;font-size:13px;color:#475569;">View Date:</label>
                <input type="date" id="stockFilterDate" value="<?= date('Y-m-d') ?>" style="padding:8px 12px;border:1.5px solid #cbd5e1;border-radius:10px;font-size:13px;" />
                <span id="stockDateLabel" style="font-size:12px;color:#64748b;font-weight:600;">Showing today's stock</span>
                <span id="stockDayStatusBadge" style="margin-left:8px;"></span>
                <button id="toggleDayBtn" onclick="toggleStockDay()" style="margin-left:auto;padding:8px 18px;border-radius:10px;font-size:13px;font-weight:700;border:1.5px solid #dc2626;background:#fef2f2;color:#dc2626;cursor:pointer;display:none;">🔒 Close Day</button>
            </div>
            <div class="table-wrapper">
                <table class="product-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Date</th>
                            <th>ID</th>
                            <th>Product</th>
                            <th>Qty Received</th>
                            <th>Unit Price</th>
                            <th>Selling Price</th>
                            <th>Available</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="stockTableBody"></tbody>
                </table>
                <p class="empty-msg" id="emptyMsg">No stock records found.</p>
            </div>
        </section>

    </main>
</div>

<div class="modal-overlay" id="updateModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Update Stock</h3>
            <button class="modal-close" id="closeModal">&times;</button>
        </div>
        <form id="updateStockForm">
            <input type="hidden" id="updateId" name="daily_stock_id" />
            <div class="form-grid">
                <div class="form-group">
                    <label>Qty Received</label>
                    <input type="number" id="updateQty" name="quantity_recevied" required />
                </div>
                <div class="form-group">
                    <label>Unit Price (Rs.)</label>
                    <input type="number" id="updateUnit" name="unit_price" step="0.01" required />
                </div>
                <div class="form-group">
                    <label>Selling Price (Rs.)</label>
                    <input type="number" id="updateSelling" name="selling_price" step="0.01" required />
                </div>
            </div>
            <button type="submit" class="btn-primary btn-update">Save Changes</button>
        </form>
    </div>
</div>

<script>
function esc(str) { const d = document.createElement('div'); d.textContent = str; return d.innerHTML; }

// ===================== PRODUCT ID ↔ DROPDOWN SYNC =====================
function selectProductById() {
    const idInput = document.getElementById('stockProductId');
    const select = document.getElementById('stockProduct');
    const hint = document.getElementById('productHint');
    const id = idInput.value.trim();

    if (!id) {
        select.value = '';
        hint.style.display = 'none';
        return;
    }

    // Try to find this ID in the dropdown
    const option = select.querySelector('option[value="' + id + '"]');
    if (option) {
        select.value = id;
        hint.textContent = '✅ ' + option.textContent;
        hint.style.color = '#16a34a';
        hint.style.display = 'block';
    } else {
        select.value = '';
        hint.textContent = '❌ No product with ID ' + id;
        hint.style.color = '#dc2626';
        hint.style.display = 'block';
    }
}

function syncProductId() {
    const select = document.getElementById('stockProduct');
    const idInput = document.getElementById('stockProductId');
    const hint = document.getElementById('productHint');

    if (select.value) {
        idInput.value = select.value;
        hint.textContent = '✅ ' + select.options[select.selectedIndex].textContent;
        hint.style.color = '#16a34a';
        hint.style.display = 'block';
    } else {
        idInput.value = '';
        hint.style.display = 'none';
    }
}

function loadStock() {
    const filterDate = document.getElementById('stockFilterDate').value;
    const label = document.getElementById('stockDateLabel');
    const today = new Date().toISOString().split('T')[0];
    label.textContent = filterDate === today ? "Showing today's stock" : 'Showing stock for ' + filterDate;

    fetch('Main/get_stock.php?date=' + filterDate)
        .then(r => r.json())
        .then(data => {
            const tbody = document.getElementById('stockTableBody');
            const emptyMsg = document.getElementById('emptyMsg');
            const toggleBtn = document.getElementById('toggleDayBtn');
            const statusBadge = document.getElementById('stockDayStatusBadge');
            tbody.innerHTML = '';

            // Determine if day is closed
            const isClosed = data.length > 0 && data[0].is_closed == 1;

            // Update status badge & toggle button
            if (data.length > 0) {
                toggleBtn.style.display = '';
                if (isClosed) {
                    statusBadge.innerHTML = '<span style="padding:4px 12px;border-radius:8px;font-size:12px;font-weight:700;background:#fef2f2;color:#dc2626;">🔒 CLOSED</span>';
                    toggleBtn.textContent = '🔓 Reopen Day';
                    toggleBtn.style.background = '#f0fdf4';
                    toggleBtn.style.color = '#16a34a';
                    toggleBtn.style.borderColor = '#16a34a';
                } else {
                    statusBadge.innerHTML = '<span style="padding:4px 12px;border-radius:8px;font-size:12px;font-weight:700;background:#f0fdf4;color:#16a34a;">🔓 OPEN</span>';
                    toggleBtn.textContent = '🔒 Close Day';
                    toggleBtn.style.background = '#fef2f2';
                    toggleBtn.style.color = '#dc2626';
                    toggleBtn.style.borderColor = '#dc2626';
                }
            } else {
                toggleBtn.style.display = 'none';
                statusBadge.innerHTML = '';
            }

            if (data.length === 0) { emptyMsg.style.display = 'block'; return; }
            emptyMsg.style.display = 'none';
            data.forEach((s, i) => {
                const tr = document.createElement('tr');
                if (isClosed) tr.style.opacity = '0.7';
                tr.innerHTML = `
                    <td>${i+1}</td>
                    <td>${s.date}</td>
                    <td><span style="font-weight:700;color:#6366f1;">${s.fk_product_id}</span></td>
                    <td>${esc(s.product_name)}</td>
                    <td>${s.quantity_recevied}</td>
                    <td>Rs. ${parseFloat(s.unit_price).toFixed(2)}</td>
                    <td>Rs. ${parseFloat(s.selling_price).toFixed(2)}</td>
                    <td>${s.quantity_availalble}</td>
                    <td class="action-btns">
                        <button class="btn-edit" ${isClosed ? 'disabled style="opacity:0.4;cursor:not-allowed;"' : ''}>Edit</button>
                        <button class="btn-delete" ${isClosed ? 'disabled style="opacity:0.4;cursor:not-allowed;"' : ''}>Remove</button>
                    </td>`;
                if (!isClosed) {
                    tr.querySelector('.btn-edit').addEventListener('click', () => openUpdate(s.daily_stock_id, s.quantity_recevied, s.unit_price, s.selling_price));
                    tr.querySelector('.btn-delete').addEventListener('click', () => deleteStock(s.daily_stock_id));
                }
                tbody.appendChild(tr);
            });
        });
}

document.getElementById('addStockForm').addEventListener('submit', function(e) {
    e.preventDefault();
    fetch('Main/add_stock.php', { method: 'POST', body: new FormData(this) })
        .then(r => r.json())
        .then(d => { if (d.success) { this.reset(); document.getElementById('stockDate').value = new Date().toISOString().split('T')[0]; document.getElementById('stockProductId').value = ''; document.getElementById('productHint').style.display = 'none'; loadStock(); } else alert(d.message); });
});

function deleteStock(id) {
    if (!confirm('Remove this stock record?')) return;
    fetch('Main/delete_stock.php', { method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'}, body: 'daily_stock_id=' + id })
        .then(r => r.json()).then(d => { if (d.success) loadStock(); else alert(d.message || 'Error removing stock'); })
        .catch(err => { alert('Failed to delete stock. It may have linked sales or returns.'); console.error(err); });
}

function openUpdate(id, qty, unit, selling) {
    document.getElementById('updateId').value = id;
    document.getElementById('updateQty').value = qty;
    document.getElementById('updateUnit').value = unit;
    document.getElementById('updateSelling').value = selling;
    document.getElementById('updateModal').classList.add('active');
}

document.getElementById('closeModal').addEventListener('click', () => document.getElementById('updateModal').classList.remove('active'));
document.getElementById('updateModal').addEventListener('click', e => { if (e.target === e.currentTarget) e.currentTarget.classList.remove('active'); });

document.getElementById('updateStockForm').addEventListener('submit', function(e) {
    e.preventDefault();
    fetch('Main/update_stock.php', { method: 'POST', body: new FormData(this) })
        .then(r => r.json()).then(d => { if (d.success) { document.getElementById('updateModal').classList.remove('active'); loadStock(); } else alert(d.message); });
});

document.getElementById('stockFilterDate').addEventListener('change', loadStock);

function toggleStockDay() {
    const date = document.getElementById('stockFilterDate').value;
    const statusBadge = document.getElementById('stockDayStatusBadge');
    const isClosed = statusBadge.innerHTML.includes('CLOSED');
    const action = isClosed ? 'open' : 'close';
    const msg = isClosed ? 'Reopen stock for ' + date + '?' : 'Close stock for ' + date + '? No new bills or edits will be allowed.';
    if (!confirm(msg)) return;

    fetch('Main/toggle_stock_day.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'date=' + date + '&action=' + action
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) { loadStock(); } else { alert(d.message || 'Error'); }
    });
}

loadStock();
</script>
</body>
</html>
