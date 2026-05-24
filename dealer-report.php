<?php include "connection.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dealer Report | PBK</title>
    <link rel="stylesheet" href="bootstrap.css">
    <link rel="stylesheet" href="home.css">
    <style>
        .settle-banner { display:none; padding:14px 20px; border-radius:12px; background:#fef3c7; border:1.5px solid #fcd34d; margin-bottom:16px; font-size:13px; color:#92400e; }
        .settle-banner strong { color:#78350f; }
        .settle-btn { padding:10px 22px; border-radius:10px; font-size:13px; font-weight:700; cursor:pointer; border:1.5px solid #f59e0b; background:linear-gradient(135deg,#fbbf24,#f59e0b); color:#78350f; transition:all 0.2s; display:inline-flex; align-items:center; gap:6px; }
        .settle-btn:hover { transform:translateY(-1px); box-shadow:0 4px 16px rgba(245,158,11,0.3); }
        .modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,0.5); display:none; align-items:center; justify-content:center; z-index:9999; }
        .modal-overlay.active { display:flex; }
        .modal-box { background:#fff; border-radius:16px; padding:28px; max-width:480px; width:90%; box-shadow:0 20px 60px rgba(0,0,0,0.2); }
        .modal-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; }
        .modal-header h3 { font-size:18px; font-weight:700; color:#1e293b; }
        .modal-close { background:none; border:none; font-size:24px; cursor:pointer; color:#94a3b8; padding:0 4px; }
        .settle-summary-grid { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:16px; }
        .settle-stat { background:#f8fafc; border-radius:10px; padding:12px 14px; }
        .settle-stat .ss-label { font-size:11px; text-transform:uppercase; color:#94a3b8; letter-spacing:0.5px; }
        .settle-stat .ss-val { font-size:16px; font-weight:700; color:#1e293b; margin-top:2px; }
        .settle-note textarea { width:100%; padding:10px 14px; border:1.5px solid #e2e8f0; border-radius:10px; font-size:13px; resize:vertical; min-height:60px; font-family:inherit; outline:none; }
        .settle-note textarea:focus { border-color:#f59e0b; box-shadow:0 0 0 3px rgba(245,158,11,0.12); }
        .settle-actions { display:flex; gap:10px; justify-content:flex-end; margin-top:16px; }
        .btn-cancel { padding:10px 22px; border:1.5px solid #e2e8f0; border-radius:10px; cursor:pointer; background:#fff; font-size:14px; font-weight:600; color:#64748b; }
        .toast { position:fixed; bottom:30px; right:30px; padding:14px 24px; border-radius:12px; color:#fff; font-size:14px; font-weight:600; z-index:10000; opacity:0; transform:translateY(20px); transition:all 0.3s; pointer-events:none; box-shadow:0 8px 30px rgba(0,0,0,0.2); }
        .toast.show { opacity:1; transform:translateY(0); }
        .toast-success { background:#16a34a; }
        .toast-error { background:#dc2626; }
    </style>
<body>
<div class="dashboard">
    <?php $currentPage = 'report'; include "sidebar.php"; ?>
    <header class="topbar">
        <h1 class="topbar-title">Sub-Dealer Report</h1>
        <div class="topbar-right">
            <div class="topbar-user">
                <span>👤 <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></span>
                <a href="Main/logout.php" class="topbar-logout-btn">Logout</a>
            </div>
        </div>
    </header>
    <main class="main-content">

        <!-- DEALER SELECTOR -->
        <section class="card-section">
            <div class="card-header-tag">Select Sub-Dealer</div>
            <form id="dealerSelectForm" class="product-form">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="dealerSelect">Sub-Dealer</label>
                        <select id="dealerSelect" required>
                            <option value="">-- Choose a Sub-Dealer --</option>
                            <?php
                                $rs = Database::search("SELECT * FROM sub_name WHERE deleted_at IS NULL ORDER BY sub_name ASC");
                                while ($row = $rs->fetch_assoc()) {
                                    echo '<option value="'.$row['sub_id'].'">'.$row['sub_name'].' - '.$row['owner_name'].'</option>';
                                }
                            ?>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn-primary">📊 Load Report</button>
            </form>
        </section>

        <!-- REPORT CONTENT (hidden until dealer selected) -->
        <div id="reportContent" style="display:none">

            <!-- DEALER INFO BANNER -->
            <section class="card-section report-banner">
                <div class="card-header-tag">Dealer Info</div>
                <div class="dealer-info-grid">
                    <div class="dealer-info-item">
                        <span class="info-label">Shop Name</span>
                        <span class="info-value" id="infoShop">-</span>
                    </div>
                    <div class="dealer-info-item">
                        <span class="info-label">Owner</span>
                        <span class="info-value" id="infoOwner">-</span>
                    </div>
                    <div class="dealer-info-item">
                        <span class="info-label">Mobile</span>
                        <span class="info-value" id="infoMobile">-</span>
                    </div>
                    <div class="dealer-info-item">
                        <span class="info-label">Address</span>
                        <span class="info-value" id="infoAddress">-</span>
                    </div>
                </div>
            </section>

            <!-- SUMMARY CARDS -->
            <section class="report-summary-grid">
                <div class="report-card report-card--purchases">
                    <div class="report-card-icon">🛒</div>
                    <div class="report-card-body">
                        <span class="report-card-label">Total Purchases</span>
                        <span class="report-card-value" id="sumPurchases">Rs. 0.00</span>
                    </div>
                </div>
                <div class="report-card report-card--payments">
                    <div class="report-card-icon">💰</div>
                    <div class="report-card-body">
                        <span class="report-card-label">Total Payments</span>
                        <span class="report-card-value" id="sumPayments">Rs. 0.00</span>
                    </div>
                </div>
                <div class="report-card report-card--returns">
                    <div class="report-card-icon">↩️</div>
                    <div class="report-card-body">
                        <span class="report-card-label">Total Returns</span>
                        <span class="report-card-value" id="sumReturns">Rs. 0.00</span>
                    </div>
                </div>
                <div class="report-card report-card--balance">
                    <div class="report-card-icon">📋</div>
                    <div class="report-card-body">
                        <span class="report-card-label">Outstanding Balance</span>
                        <span class="report-card-value" id="sumBalance">Rs. 0.00</span>
                    </div>
                </div>
            </section>

            <!-- SETTLEMENT INFO BANNER -->
            <div class="settle-banner" id="settleBanner">
                📅 <strong>Last settled:</strong> <span id="settleDate">-</span> by <span id="settleBy">-</span>
                &nbsp;|&nbsp; Showing totals since settlement. Outstanding balance is lifetime.
            </div>

            <!-- SETTLE ACCOUNT BUTTON -->
            <?php if (in_array($_SESSION['role'] ?? 'operator', ['admin', 'manager'])): ?>
            <div style="margin-bottom:18px;" id="settleSection" class="no-print">
                <button class="settle-btn" id="settleBtn" onclick="openSettleModal()">🔄 Settle / Renew Account</button>
                <span style="font-size:12px;color:#94a3b8;margin-left:10px;">Reset totals and carry forward balance</span>
            </div>
            <?php endif; ?>

            <!-- TAB NAVIGATION -->
            <section class="card-section">
                <div class="report-tabs">
                    <button class="report-tab active" data-tab="tabPurchases">🛒 Purchases by Day</button>
                    <button class="report-tab" data-tab="tabPayments">💰 Payments</button>
                    <button class="report-tab" data-tab="tabReturns">↩️ Returns</button>
                    <button class="report-tab" data-tab="tabLedger">📖 Full Ledger</button>
                    <button class="report-tab" data-tab="tabSettlements">🔄 Settlements</button>
                </div>

                <!-- PURCHASES BY DAY TAB -->
                <div class="report-tab-content active" id="tabPurchases">
                    <div class="table-wrapper">
                        <table class="product-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Date</th>
                                    <th>Orders</th>
                                    <th>Total Qty</th>
                                    <th>Day Total (Rs.)</th>
                                </tr>
                            </thead>
                            <tbody id="purchaseDayBody"></tbody>
                        </table>
                        <p class="empty-msg" id="purchaseDayEmpty">No purchases found.</p>
                    </div>
                </div>

                <!-- PAYMENTS TAB -->
                <div class="report-tab-content" id="tabPayments">
                    <div class="table-wrapper">
                        <table class="product-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Date</th>
                                    <th>Method</th>
                                    <th>Reference</th>
                                    <th>Amount (Rs.)</th>
                                </tr>
                            </thead>
                            <tbody id="paymentBody"></tbody>
                        </table>
                        <p class="empty-msg" id="paymentEmpty">No payments found.</p>
                    </div>
                </div>

                <!-- RETURNS TAB -->
                <div class="report-tab-content" id="tabReturns">
                    <div class="table-wrapper">
                        <table class="product-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Date</th>
                                    <th>Product</th>
                                    <th>Qty</th>
                                    <th>Value (Rs.)</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="returnBody"></tbody>
                        </table>
                        <p class="empty-msg" id="returnEmpty">No returns found.</p>
                    </div>
                </div>

                <!-- FULL LEDGER TAB -->
                <div class="report-tab-content" id="tabLedger">
                    <div class="table-wrapper">
                        <table class="product-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Date</th>
                                    <th>Type</th>
                                    <th>Debit (Rs.)</th>
                                    <th>Credit (Rs.)</th>
                                    <th>Balance (Rs.)</th>
                                </tr>
                            </thead>
                            <tbody id="ledgerBody"></tbody>
                        </table>
                        <p class="empty-msg" id="ledgerEmpty">No transactions found.</p>
                    </div>
                </div>

                <!-- SETTLEMENTS TAB -->
                <div class="report-tab-content" id="tabSettlements">
                    <div class="table-wrapper">
                        <table class="product-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Date</th>
                                    <th>Settled By</th>
                                    <th>Total Purchases</th>
                                    <th>Total Paid</th>
                                    <th>Total Returns</th>
                                    <th>Balance Carried</th>
                                    <th>Note</th>
                                </tr>
                            </thead>
                            <tbody id="settlementBody"></tbody>
                        </table>
                        <p class="empty-msg" id="settlementEmpty">No settlements yet. Account has never been settled.</p>
                    </div>
                </div>
            </section>

        </div><!-- /reportContent -->

        <!-- SETTLE CONFIRMATION MODAL -->
        <div class="modal-overlay" id="settleModal">
            <div class="modal-box">
                <div class="modal-header">
                    <h3>🔄 Settle Account</h3>
                    <button class="modal-close" onclick="closeSettleModal()">&times;</button>
                </div>
                <p style="color:#64748b;font-size:13px;margin-bottom:16px;">
                    This will reset the displayed totals (purchases, payments, returns) for this dealer.<br>
                    The <strong>outstanding balance will NOT change</strong> — it carries forward.
                </p>
                <div class="settle-summary-grid">
                    <div class="settle-stat"><div class="ss-label">Total Purchases</div><div class="ss-val" id="smPurchases">Rs. 0.00</div></div>
                    <div class="settle-stat"><div class="ss-label">Total Payments</div><div class="ss-val" id="smPayments">Rs. 0.00</div></div>
                    <div class="settle-stat"><div class="ss-label">Total Returns</div><div class="ss-val" id="smReturns">Rs. 0.00</div></div>
                    <div class="settle-stat"><div class="ss-label">Balance Carried</div><div class="ss-val" id="smBalance">Rs. 0.00</div></div>
                </div>
                <div class="settle-note">
                    <label style="font-size:12px;font-weight:600;color:#475569;text-transform:uppercase;letter-spacing:0.5px;display:block;margin-bottom:6px;">Note (optional)</label>
                    <textarea id="settleNote" placeholder="e.g. Monthly settlement — January 2026"></textarea>
                </div>
                <div class="settle-actions">
                    <button class="btn-cancel" onclick="closeSettleModal()">Cancel</button>
                    <button class="settle-btn" onclick="confirmSettle()">✅ Confirm Settlement</button>
                </div>
            </div>
        </div>

        <div class="toast" id="toast"></div>

<script>
let currentSubId = null;
let currentSummary = null;

function showToast(msg, type = 'success') {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.className = 'toast toast-' + type + ' show';
    setTimeout(() => t.classList.remove('show'), 3000);
}

// ===================== TABS =====================
document.querySelectorAll('.report-tab').forEach(tab => {
    tab.addEventListener('click', function() {
        document.querySelectorAll('.report-tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.report-tab-content').forEach(c => c.classList.remove('active'));
        this.classList.add('active');
        document.getElementById(this.dataset.tab).classList.add('active');
    });
});

// ===================== LOAD REPORT =====================
document.getElementById('dealerSelectForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const subId = document.getElementById('dealerSelect').value;
    if (!subId) return;
    loadReport(subId);
});

function loadReport(subId) {
    currentSubId = subId;
    fetch('Main/get_dealer_report.php?sub_id=' + subId)
        .then(r => r.json())
        .then(data => {
            if (!data.success) { alert(data.message); return; }

            document.getElementById('reportContent').style.display = '';

            // -- Dealer info --
            const d = data.dealer;
            document.getElementById('infoShop').textContent = d.sub_name;
            document.getElementById('infoOwner').textContent = d.owner_name;
            document.getElementById('infoMobile').textContent = d.mobile_number;
            document.getElementById('infoAddress').textContent = d.address;

            // -- Summary cards --
            const s = data.summary;
            currentSummary = s;
            document.getElementById('sumPurchases').textContent = 'Rs. ' + parseFloat(s.total_purchases).toFixed(2);
            document.getElementById('sumPayments').textContent  = 'Rs. ' + parseFloat(s.total_payments).toFixed(2);
            document.getElementById('sumReturns').textContent   = 'Rs. ' + parseFloat(s.total_returns).toFixed(2);

            const bal = parseFloat(s.balance);
            const balEl = document.getElementById('sumBalance');
            balEl.textContent = 'Rs. ' + Math.abs(bal).toFixed(2);
            if (bal > 0) {
                balEl.style.color = '#dc2626';
                balEl.textContent += ' (Due)';
            } else if (bal < 0) {
                balEl.style.color = '#16a34a';
                balEl.textContent += ' (Credit)';
            } else {
                balEl.style.color = '#64748b';
                balEl.textContent += ' (Settled)';
            }

            // -- Settlement info banner --
            const banner = document.getElementById('settleBanner');
            if (data.last_settlement) {
                banner.style.display = 'block';
                document.getElementById('settleDate').textContent = data.last_settlement.settled_at;
                document.getElementById('settleBy').textContent = data.last_settlement.settled_by;
            } else {
                banner.style.display = 'none';
            }

            // -- Purchases by day --
            renderTable('purchaseDayBody', 'purchaseDayEmpty', data.purchases_by_day, (row, i) => `
                <tr>
                    <td>${i+1}</td>
                    <td>${row.issued_date}</td>
                    <td>${row.order_count}</td>
                    <td>${row.total_qty}</td>
                    <td>Rs. ${parseFloat(row.day_total).toFixed(2)}</td>
                </tr>`);

            // -- Payments --
            renderTable('paymentBody', 'paymentEmpty', data.payments, (row, i) => `
                <tr>
                    <td>${i+1}</td>
                    <td>${row.payment_date}</td>
                    <td><span class="method-badge method-${row.payment_method.replace(/\s+/g,'-').toLowerCase()}">${row.payment_method}</span></td>
                    <td>${row.reference_number || '-'}</td>
                    <td>Rs. ${parseFloat(row.payment_ammount).toFixed(2)}</td>
                </tr>`);

            // -- Returns --
            renderTable('returnBody', 'returnEmpty', data.returns, (row, i) => `
                <tr>
                    <td>${i+1}</td>
                    <td>${row.return_date}</td>
                    <td>${row.product_name}</td>
                    <td>${row.return_quantity}</td>
                    <td>Rs. ${parseFloat(row.return_value).toFixed(2)}</td>
                    <td><span class="status-badge status-${row.status.toLowerCase()}">${row.status}</span></td>
                </tr>`);

            // -- Ledger --
            renderTable('ledgerBody', 'ledgerEmpty', data.ledger, (row, i) => `
                <tr>
                    <td>${i+1}</td>
                    <td>${row.created_at}</td>
                    <td><span class="ledger-type ledger-${row.transaction_type.toLowerCase()}">${row.transaction_type}</span></td>
                    <td class="${parseFloat(row.debit) > 0 ? 'text-danger' : ''}">
                        ${parseFloat(row.debit) > 0 ? 'Rs. ' + parseFloat(row.debit).toFixed(2) : '-'}
                    </td>
                    <td class="${parseFloat(row.credit) > 0 ? 'text-success' : ''}">
                        ${parseFloat(row.credit) > 0 ? 'Rs. ' + parseFloat(row.credit).toFixed(2) : '-'}
                    </td>
                    <td><strong>Rs. ${parseFloat(row.balance_after).toFixed(2)}</strong></td>
                </tr>`);

            // -- Settlements --
            renderTable('settlementBody', 'settlementEmpty', data.settlements, (row, i) => `
                <tr>
                    <td>${i+1}</td>
                    <td>${row.settled_at}</td>
                    <td>${row.settled_by}</td>
                    <td>Rs. ${parseFloat(row.total_purchases).toFixed(2)}</td>
                    <td>Rs. ${parseFloat(row.total_payments).toFixed(2)}</td>
                    <td>Rs. ${parseFloat(row.total_returns).toFixed(2)}</td>
                    <td><strong>Rs. ${parseFloat(row.balance_carried).toFixed(2)}</strong></td>
                    <td>${row.note || '-'}</td>
                </tr>`);

            // Scroll report into view
            document.getElementById('reportContent').scrollIntoView({ behavior: 'smooth' });
        });
}

// ===================== SETTLEMENT =====================
function openSettleModal() {
    if (!currentSubId || !currentSummary) return;
    const s = currentSummary;
    document.getElementById('smPurchases').textContent = 'Rs. ' + parseFloat(s.total_purchases).toFixed(2);
    document.getElementById('smPayments').textContent = 'Rs. ' + parseFloat(s.total_payments).toFixed(2);
    document.getElementById('smReturns').textContent = 'Rs. ' + parseFloat(s.total_returns).toFixed(2);
    document.getElementById('smBalance').textContent = 'Rs. ' + parseFloat(s.balance).toFixed(2);
    document.getElementById('settleNote').value = '';
    document.getElementById('settleModal').classList.add('active');
}

function closeSettleModal() {
    document.getElementById('settleModal').classList.remove('active');
}

function confirmSettle() {
    if (!currentSubId) return;
    const note = document.getElementById('settleNote').value.trim();

    fetch('Main/settle_dealer.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ sub_id: parseInt(currentSubId), note: note })
    })
    .then(r => r.json())
    .then(d => {
        closeSettleModal();
        if (d.success) {
            showToast('Account settled! Totals have been renewed.');
            loadReport(currentSubId); // Reload to show new totals
        } else {
            showToast(d.message, 'error');
        }
    })
    .catch(() => showToast('Connection error', 'error'));
}

function renderTable(tbodyId, emptyId, rows, rowFn) {
    const tbody = document.getElementById(tbodyId);
    const empty = document.getElementById(emptyId);
    tbody.innerHTML = '';
    if (rows.length === 0) {
        empty.style.display = 'block';
        return;
    }
    empty.style.display = 'none';
    rows.forEach((row, i) => { tbody.innerHTML += rowFn(row, i); });
}
</script>
    </main>
</div>
</body>
</html>
