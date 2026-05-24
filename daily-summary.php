<?php
include "connection.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include "Main/settings_helper.php";
$biz = getBusinessSettings();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Summary Reports | <?= htmlspecialchars($biz['business_name']) ?></title>
    <link rel="stylesheet" href="bootstrap.css">
    <link rel="stylesheet" href="home.css">
    <style>
        .summary-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .summary-card { background: #fff; border-radius: 14px; padding: 18px 20px; border: 1.5px solid #e2e8f0; }
        .summary-card h4 { font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; margin-bottom: 8px; }
        .summary-card .val { font-size: 24px; font-weight: 800; color: #1e293b; }
        .summary-card .sub { font-size: 12px; color: #94a3b8; margin-top: 4px; }
        .summary-card.green  .val { color: #16a34a; }
        .summary-card.red    .val { color: #dc2626; }
        .summary-card.blue   .val { color: #2563eb; }
        .summary-card.amber  .val { color: #d97706; }
        .summary-card.purple .val { color: #7c3aed; }
        .breakdown-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .breakdown-table th { background: #f1f5f9; padding: 10px 12px; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #475569; border-bottom: 2px solid #e2e8f0; }
        .breakdown-table td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; }
        .breakdown-table tr:hover { background: #f8fafc; }
        .tabs { display: flex; gap: 6px; margin-bottom: 18px; flex-wrap: wrap; }
        .tab-btn { padding: 8px 18px; border-radius: 10px; border: 1.5px solid #e2e8f0; background: #fff; cursor: pointer; font-size: 13px; font-weight: 600; color: #64748b; transition: all 0.2s; }
        .tab-btn.active { background: #1e293b; color: #fff; border-color: #1e293b; }
        .tab-btn:hover { border-color: #94a3b8; }
        .tab-panel { display: none; }
        .tab-panel.active { display: block; }
        .log-row { display: flex; gap: 12px; padding: 10px 14px; border-bottom: 1px solid #f1f5f9; font-size: 13px; align-items: flex-start; }
        .log-row:hover { background: #f8fafc; }
        .log-time { min-width: 140px; color: #94a3b8; font-size: 12px; font-family: monospace; }
        .log-badge { padding: 2px 10px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
        .log-badge.CREATE { background: #dcfce7; color: #166534; }
        .log-badge.UPDATE { background: #dbeafe; color: #1e40af; }
        .log-badge.DELETE { background: #fef2f2; color: #991b1b; }
        .log-badge.CLOSE, .log-badge.OPEN { background: #fef3c7; color: #92400e; }
        .log-entity { min-width: 80px; color: #6366f1; font-weight: 600; }
        .log-details { color: #475569; flex: 1; }
        .log-user { min-width: 80px; color: #94a3b8; text-align: right; }
        .stock-bar { display: flex; height: 14px; border-radius: 7px; overflow: hidden; background: #f1f5f9; }
        .stock-bar .sold { background: #16a34a; }
        .stock-bar .avail { background: #3b82f6; }
        .stock-closed-badge { display: inline-block; padding: 3px 10px; border-radius: 6px; font-size: 11px; font-weight: 700; background: #fef2f2; color: #dc2626; }
        .stock-open-badge { display: inline-block; padding: 3px 10px; border-radius: 6px; font-size: 11px; font-weight: 700; background: #f0fdf4; color: #16a34a; }

        /* Mode toggle */
        .mode-toggle { display: inline-flex; border-radius: 10px; overflow: hidden; border: 1.5px solid #e2e8f0; }
        .mode-toggle button { padding: 8px 20px; border: none; cursor: pointer; font-size: 13px; font-weight: 600; background: #fff; color: #64748b; transition: all 0.2s; }
        .mode-toggle button.active { background: #1e293b; color: #fff; }

        /* Print button */
        .print-btn { padding: 8px 20px; border-radius: 10px; border: 1.5px solid #e2e8f0; background: #fff; cursor: pointer; font-size: 13px; font-weight: 600; color: #64748b; transition: all 0.2s; }
        .print-btn:hover { border-color: #94a3b8; background: #f8fafc; }

        /* Print styles */
        @media print {
            body { background: #fff !important; margin: 0; }
            .sidebar, .topbar, .no-print, .mode-toggle, .print-btn { display: none !important; }
            .dashboard { display: block !important; }
            .main-content { padding: 0 !important; margin: 0 !important; }
            .card-section { break-inside: avoid; box-shadow: none !important; border: 1px solid #ddd !important; margin-bottom: 12px !important; }
            .summary-grid { gap: 8px !important; }
            .summary-card { padding: 10px 14px !important; }
            .tab-panel { display: block !important; page-break-inside: avoid; margin-bottom: 16px; }
            .tab-panel.monthly-only { display: none !important; }
            .tab-panel.daily-only { display: none !important; }
            .tabs { display: none !important; }
            .print-header { display: block !important; text-align: center; margin-bottom: 18px; border-bottom: 2px solid #1e293b; padding-bottom: 10px; }
            .print-header h2 { margin: 0; font-size: 20px; }
            .print-header p { margin: 4px 0 0; color: #475569; font-size: 13px; }
            .log-row { padding: 6px 8px !important; font-size: 11px !important; }
            .breakdown-table { font-size: 11px !important; }
            .breakdown-table th, .breakdown-table td { padding: 6px 8px !important; }
        }
    </style>
</head>
<body>
<div class="dashboard">
    <?php $currentPage = 'summary'; include "sidebar.php"; ?>

    <?php if (!in_array($_SESSION['role'] ?? 'operator', ['admin', 'manager'])): ?>
        <header class="topbar"><h1 class="topbar-title">Access Denied</h1></header>
        <main class="main-content"><p style="padding:30px;color:#f43f5e;font-size:18px;">You do not have permission to access this page.</p></main></div></body></html>
        <?php exit; endif; ?>

    <header class="topbar">
        <h1 class="topbar-title">📋 Summary Reports</h1>
        <div class="topbar-right">
            <div class="topbar-user">
                <span>👤 <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></span>
                <a href="Main/logout.php" class="topbar-logout-btn">Logout</a>
            </div>
        </div>
    </header>
    <main class="main-content">

        <!-- PRINT HEADER (hidden on screen, shown on print) -->
        <div class="print-header" style="display:none;">
            <h2><?= htmlspecialchars($biz['print_shop_name']) ?> — <span id="printTitle"></span></h2>
            <p style="margin:2px 0;font-size:12px;color:#555;"><?= htmlspecialchars($biz['print_subtitle']) ?> | <?= htmlspecialchars($biz['print_address']) ?> | Tel: <?= htmlspecialchars($biz['print_phone']) ?></p>
            <p id="printSubtitle"></p>
            <p>Generated: <?= date('Y-m-d H:i') ?> by <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></p>
        </div>

        <!-- CONTROLS -->
        <section class="card-section no-print">
            <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
                <div class="mode-toggle">
                    <button id="modeDaily" class="active" onclick="setMode('daily')">Daily</button>
                    <button id="modeMonthly" onclick="setMode('monthly')">Monthly</button>
                </div>

                <div id="dailyPicker">
                    <input type="date" id="summaryDate" value="<?= date('Y-m-d') ?>" style="padding:10px 14px;border:1.5px solid #cbd5e1;border-radius:10px;font-size:14px;" />
                </div>
                <div id="monthPicker" style="display:none;">
                    <input type="month" id="summaryMonth" value="<?= date('Y-m') ?>" style="padding:10px 14px;border:1.5px solid #cbd5e1;border-radius:10px;font-size:14px;" />
                </div>

                <span id="dateLabel" style="font-size:13px;color:#64748b;font-weight:600;"></span>
                <span id="stockStatusBadge"></span>

                <button class="print-btn" onclick="printSummary()">🖨️ Print Summary</button>
            </div>
        </section>

        <!-- SUMMARY CARDS -->
        <div class="summary-grid" id="summaryCards">
            <div class="summary-card green">
                <h4>📦 Stock Received</h4>
                <div class="val" id="cardStockReceived">0</div>
                <div class="sub" id="cardStockReceivedVal">Rs. 0.00</div>
            </div>
            <div class="summary-card blue">
                <h4>🛒 Stock Sold</h4>
                <div class="val" id="cardStockSold">0</div>
                <div class="sub" id="cardStockAvailable">0 remaining</div>
            </div>
            <div class="summary-card">
                <h4>🧾 Sales Revenue</h4>
                <div class="val" id="cardSalesTotal">Rs. 0.00</div>
                <div class="sub" id="cardSalesOrders">0 orders</div>
            </div>
            <div class="summary-card green">
                <h4>💰 Payments Collected</h4>
                <div class="val" id="cardPayments">Rs. 0.00</div>
                <div class="sub" id="cardPaymentCount">0 payments</div>
            </div>
            <div class="summary-card amber">
                <h4>↩️ Returns</h4>
                <div class="val" id="cardReturns">Rs. 0.00</div>
                <div class="sub" id="cardReturnCount">0 returns</div>
            </div>
            <div class="summary-card purple">
                <h4>📒 Net Ledger Movement</h4>
                <div class="val" id="cardLedgerNet">Rs. 0.00</div>
                <div class="sub" id="cardLedgerEntries">0 entries</div>
            </div>
        </div>

        <!-- TABS -->
        <div class="tabs">
            <button class="tab-btn active" data-tab="dealerTab">Dealer Breakdown</button>
            <button class="tab-btn daily-tab" data-tab="stockTab">Stock Breakdown</button>
            <button class="tab-btn" data-tab="paymentTab">Payment Breakdown</button>
            <button class="tab-btn monthly-tab" data-tab="trendTab" style="display:none;">Daily Trend</button>
            <button class="tab-btn monthly-tab" data-tab="topProductsTab" style="display:none;">Top Products</button>
            <button class="tab-btn daily-tab" data-tab="logTab">Activity Log</button>
        </div>

        <!-- DEALER BREAKDOWN TAB -->
        <div class="tab-panel active" id="dealerTab">
            <section class="card-section">
                <div class="card-header-tag">Dealer Activity — <span id="dealerDateLabel"></span></div>
                <div class="table-wrapper">
                    <table class="breakdown-table">
                        <thead>
                            <tr>
                                <th>Dealer</th>
                                <th>Sales</th>
                                <th>Payments</th>
                                <th>Returns</th>
                                <th>Net</th>
                            </tr>
                        </thead>
                        <tbody id="dealerBody"></tbody>
                        <tfoot id="dealerFoot"></tfoot>
                    </table>
                </div>
            </section>
        </div>

        <!-- STOCK BREAKDOWN TAB (Daily only) -->
        <div class="tab-panel" id="stockTab">
            <section class="card-section">
                <div class="card-header-tag">Stock Distribution — <span id="stockDateLabel"></span></div>
                <div class="table-wrapper">
                    <table class="breakdown-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Received</th>
                                <th>Sold</th>
                                <th>Available</th>
                                <th>Distribution</th>
                                <th>Cost</th>
                                <th>Sell Price</th>
                            </tr>
                        </thead>
                        <tbody id="stockBody"></tbody>
                    </table>
                </div>
            </section>
        </div>

        <!-- PAYMENT BREAKDOWN TAB -->
        <div class="tab-panel" id="paymentTab">
            <section class="card-section">
                <div class="card-header-tag">Payment Breakdown</div>
                <div style="display:flex;gap:24px;flex-wrap:wrap;padding:20px 0;">
                    <div style="flex:1;min-width:200px;text-align:center;">
                        <div style="font-size:11px;text-transform:uppercase;color:#94a3b8;letter-spacing:0.5px;">Cash</div>
                        <div style="font-size:28px;font-weight:800;color:#16a34a;" id="payCash">Rs. 0.00</div>
                    </div>
                    <div style="flex:1;min-width:200px;text-align:center;">
                        <div style="font-size:11px;text-transform:uppercase;color:#94a3b8;letter-spacing:0.5px;">Bank Transfer</div>
                        <div style="font-size:28px;font-weight:800;color:#2563eb;" id="payBank">Rs. 0.00</div>
                    </div>
                    <div style="flex:1;min-width:200px;text-align:center;">
                        <div style="font-size:11px;text-transform:uppercase;color:#94a3b8;letter-spacing:0.5px;">Cheque</div>
                        <div style="font-size:28px;font-weight:800;color:#d97706;" id="payCheque">Rs. 0.00</div>
                    </div>
                </div>
                <div style="text-align:center;border-top:2px solid #e2e8f0;padding-top:14px;">
                    <div style="font-size:11px;text-transform:uppercase;color:#94a3b8;">Total Collected</div>
                    <div style="font-size:32px;font-weight:900;color:#1e293b;" id="payTotal">Rs. 0.00</div>
                </div>
            </section>
        </div>

        <!-- DAILY TREND TAB (Monthly only) -->
        <div class="tab-panel" id="trendTab">
            <section class="card-section">
                <div class="card-header-tag">Daily Trend — <span id="trendMonthLabel"></span></div>
                <div class="table-wrapper">
                    <table class="breakdown-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Stock Received</th>
                                <th>Sales</th>
                                <th>Payments</th>
                                <th>Returns</th>
                                <th>Net</th>
                            </tr>
                        </thead>
                        <tbody id="trendBody"></tbody>
                        <tfoot id="trendFoot"></tfoot>
                    </table>
                </div>
            </section>
        </div>

        <!-- TOP PRODUCTS TAB (Monthly only) -->
        <div class="tab-panel" id="topProductsTab">
            <section class="card-section">
                <div class="card-header-tag">Top Products — <span id="topProdMonthLabel"></span></div>
                <div class="table-wrapper">
                    <table class="breakdown-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Product</th>
                                <th>Received</th>
                                <th>Sold</th>
                                <th>Sell %</th>
                                <th>Cost Value</th>
                                <th>Revenue</th>
                                <th>Margin</th>
                            </tr>
                        </thead>
                        <tbody id="topProdBody"></tbody>
                    </table>
                </div>
            </section>
        </div>

        <!-- ACTIVITY LOG TAB (Daily only) -->
        <div class="tab-panel" id="logTab">
            <section class="card-section">
                <div class="card-header-tag">Activity Log — <span id="logDateLabel"></span></div>
                <div id="logContainer" style="max-height:500px;overflow-y:auto;">
                    <p style="color:#94a3b8;text-align:center;padding:30px;">Loading...</p>
                </div>
            </section>
        </div>

    </main>
</div>

<script>
function fmt(n) { return 'Rs. ' + parseFloat(n).toLocaleString('en-LK', {minimumFractionDigits: 2, maximumFractionDigits: 2}); }

let currentMode = 'daily';

function setMode(mode) {
    currentMode = mode;
    document.getElementById('modeDaily').classList.toggle('active', mode === 'daily');
    document.getElementById('modeMonthly').classList.toggle('active', mode === 'monthly');
    document.getElementById('dailyPicker').style.display = mode === 'daily' ? '' : 'none';
    document.getElementById('monthPicker').style.display = mode === 'monthly' ? '' : 'none';

    // Show/hide mode-specific tabs
    document.querySelectorAll('.monthly-tab').forEach(b => b.style.display = mode === 'monthly' ? '' : 'none');
    document.querySelectorAll('.daily-tab').forEach(b => b.style.display = mode === 'daily' ? '' : 'none');

    // Reset to dealer tab
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
    document.querySelector('.tab-btn[data-tab="dealerTab"]').classList.add('active');
    document.getElementById('dealerTab').classList.add('active');

    loadData();
}

// Tab switching
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById(btn.dataset.tab).classList.add('active');
        if (btn.dataset.tab === 'logTab') loadActivityLog();
    });
});

function loadData() {
    if (currentMode === 'daily') loadDailySummary();
    else loadMonthlySummary();
}

function loadDailySummary() {
    const date = document.getElementById('summaryDate').value;
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('dateLabel').textContent = date === today ? "Today's Summary" : 'Summary for ' + date;
    document.getElementById('dealerDateLabel').textContent = date;
    document.getElementById('stockDateLabel').textContent = date;
    document.getElementById('logDateLabel').textContent = date;

    // Mark panels for print visibility
    document.getElementById('stockTab').classList.remove('monthly-only');
    document.getElementById('stockTab').classList.add('daily-only-print');
    document.getElementById('logTab').classList.remove('monthly-only');
    document.getElementById('logTab').classList.add('daily-only-print');
    document.getElementById('trendTab').classList.add('monthly-only');
    document.getElementById('trendTab').classList.remove('daily-only-print');
    document.getElementById('topProductsTab').classList.add('monthly-only');
    document.getElementById('topProductsTab').classList.remove('daily-only-print');

    fetch('Main/get_daily_summary.php?date=' + date)
        .then(r => r.json())
        .then(d => {
            const badge = document.getElementById('stockStatusBadge');
            if (d.stock.is_closed) {
                badge.innerHTML = '<span class="stock-closed-badge">🔒 STOCK CLOSED</span>';
            } else if (d.stock.received > 0) {
                badge.innerHTML = '<span class="stock-open-badge">🔓 OPEN</span>';
            } else {
                badge.innerHTML = '';
            }
            fillCards(d);
            fillDealerTable(d.dealer_breakdown);
            fillStockTable(d.stock_breakdown);
            fillPayments(d.payments);
        });
}

function loadMonthlySummary() {
    const month = document.getElementById('summaryMonth').value;
    const monthName = new Date(month + '-01').toLocaleDateString('en-US', { year: 'numeric', month: 'long' });
    document.getElementById('dateLabel').textContent = monthName + ' Summary';
    document.getElementById('dealerDateLabel').textContent = monthName;
    document.getElementById('trendMonthLabel').textContent = monthName;
    document.getElementById('topProdMonthLabel').textContent = monthName;
    document.getElementById('stockStatusBadge').innerHTML = '';

    // Mark panels for print visibility
    document.getElementById('trendTab').classList.remove('monthly-only');
    document.getElementById('trendTab').classList.add('daily-only-print');
    document.getElementById('topProductsTab').classList.remove('monthly-only');
    document.getElementById('topProductsTab').classList.add('daily-only-print');
    document.getElementById('stockTab').classList.add('monthly-only');
    document.getElementById('stockTab').classList.remove('daily-only-print');
    document.getElementById('logTab').classList.add('monthly-only');
    document.getElementById('logTab').classList.remove('daily-only-print');

    fetch('Main/get_monthly_summary.php?month=' + month)
        .then(r => r.json())
        .then(d => {
            fillCards(d);
            document.getElementById('cardStockReceivedVal').textContent = fmt(d.stock.received_value) + ' (' + d.stock_days + ' days)';
            document.getElementById('cardSalesOrders').textContent = d.sales.orders + ' orders, ' + d.sales.qty + ' items';
            fillDealerTable(d.dealer_breakdown);
            fillPayments(d.payments);
            fillDailyTrend(d.daily_trend);
            fillTopProducts(d.top_products);
        });
}

function fillCards(d) {
    document.getElementById('cardStockReceived').textContent = d.stock.received.toLocaleString();
    document.getElementById('cardStockReceivedVal').textContent = fmt(d.stock.received_value);
    document.getElementById('cardStockSold').textContent = d.stock.sold.toLocaleString();
    document.getElementById('cardStockAvailable').textContent = d.stock.available.toLocaleString() + ' remaining';
    document.getElementById('cardSalesTotal').textContent = fmt(d.sales.total);
    document.getElementById('cardSalesOrders').textContent = d.sales.orders + ' order' + (d.sales.orders !== 1 ? 's' : '') + ', ' + d.sales.qty + ' items';
    document.getElementById('cardPayments').textContent = fmt(d.payments.total);
    document.getElementById('cardPaymentCount').textContent = d.payments.count + ' payment' + (d.payments.count !== 1 ? 's' : '');
    document.getElementById('cardReturns').textContent = fmt(d.returns.total);
    document.getElementById('cardReturnCount').textContent = d.returns.count + ' return' + (d.returns.count !== 1 ? 's' : '') + ' (' + fmt(d.returns.refunded) + ' refunded)';
    document.getElementById('cardLedgerNet').textContent = fmt(d.ledger.net);
    document.getElementById('cardLedgerEntries').textContent = d.ledger.entries + ' entries (Debit: ' + fmt(d.ledger.debits) + ' / Credit: ' + fmt(d.ledger.credits) + ')';
}

function fillDealerTable(dealers) {
    const dealerBody = document.getElementById('dealerBody');
    dealerBody.innerHTML = '';
    let tSales = 0, tPay = 0, tRet = 0;
    dealers.forEach(dl => {
        const s = parseFloat(dl.sale_total);
        const p = parseFloat(dl.pay_total);
        const r = parseFloat(dl.ret_total);
        const net = s - p - r;
        tSales += s; tPay += p; tRet += r;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td style="font-weight:600;">${dl.sub_name}</td>
            <td>${fmt(s)}</td>
            <td style="color:#16a34a;">${fmt(p)}</td>
            <td style="color:#d97706;">${fmt(r)}</td>
            <td style="font-weight:700;color:${net > 0 ? '#dc2626' : '#16a34a'};">${fmt(net)}</td>`;
        dealerBody.appendChild(tr);
    });
    document.getElementById('dealerFoot').innerHTML = `<tr style="font-weight:700;background:#f1f5f9;">
        <td>TOTAL</td><td>${fmt(tSales)}</td><td style="color:#16a34a;">${fmt(tPay)}</td>
        <td style="color:#d97706;">${fmt(tRet)}</td><td>${fmt(tSales - tPay - tRet)}</td></tr>`;
}

function fillStockTable(stockItems) {
    const stockBody = document.getElementById('stockBody');
    stockBody.innerHTML = '';
    if (!stockItems) return;
    stockItems.forEach(st => {
        const rcv = parseInt(st.quantity_recevied);
        const sold = parseInt(st.qty_sold);
        const avail = parseInt(st.quantity_available);
        const soldPct = rcv > 0 ? Math.round((sold / rcv) * 100) : 0;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td style="font-weight:600;">${st.product_name}</td>
            <td>${rcv}</td>
            <td style="color:#16a34a;font-weight:600;">${sold}</td>
            <td>${avail}</td>
            <td><div class="stock-bar" title="${soldPct}% sold">
                <div class="sold" style="width:${soldPct}%"></div>
                <div class="avail" style="width:${100 - soldPct}%"></div>
            </div><div style="font-size:11px;color:#94a3b8;margin-top:3px;">${soldPct}% sold</div></td>
            <td>Rs. ${parseFloat(st.unit_price).toFixed(2)}</td>
            <td>Rs. ${parseFloat(st.selling_price).toFixed(2)}</td>`;
        stockBody.appendChild(tr);
    });
}

function fillPayments(payments) {
    document.getElementById('payCash').textContent = fmt(payments.cash);
    document.getElementById('payBank').textContent = fmt(payments.bank);
    document.getElementById('payCheque').textContent = fmt(payments.cheque);
    document.getElementById('payTotal').textContent = fmt(payments.total);
}

function fillDailyTrend(trend) {
    const tbody = document.getElementById('trendBody');
    tbody.innerHTML = '';
    if (!trend) return;
    let tStock = 0, tSales = 0, tPay = 0, tRet = 0;
    trend.forEach(row => {
        const stk = parseInt(row.stock_received);
        const sal = parseFloat(row.sales);
        const pay = parseFloat(row.payments);
        const ret = parseFloat(row.returns);
        const net = sal - pay - ret;
        tStock += stk; tSales += sal; tPay += pay; tRet += ret;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td style="font-weight:600;white-space:nowrap;">${row.date}</td>
            <td>${stk.toLocaleString()}</td>
            <td>${fmt(sal)}</td>
            <td style="color:#16a34a;">${fmt(pay)}</td>
            <td style="color:#d97706;">${fmt(ret)}</td>
            <td style="font-weight:700;color:${net > 0 ? '#dc2626' : '#16a34a'};">${fmt(net)}</td>`;
        tbody.appendChild(tr);
    });
    document.getElementById('trendFoot').innerHTML = `<tr style="font-weight:700;background:#f1f5f9;">
        <td>TOTAL</td><td>${tStock.toLocaleString()}</td><td>${fmt(tSales)}</td>
        <td style="color:#16a34a;">${fmt(tPay)}</td><td style="color:#d97706;">${fmt(tRet)}</td>
        <td>${fmt(tSales - tPay - tRet)}</td></tr>`;
}

function fillTopProducts(products) {
    const tbody = document.getElementById('topProdBody');
    tbody.innerHTML = '';
    if (!products) return;
    products.forEach((p, i) => {
        const rcv = parseInt(p.total_received);
        const sold = parseInt(p.total_sold);
        const cost = parseFloat(p.total_cost);
        const rev = parseFloat(p.total_revenue);
        const sellPct = rcv > 0 ? Math.round((sold / rcv) * 100) : 0;
        const margin = rev - cost;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td style="font-weight:700;color:#94a3b8;">${i + 1}</td>
            <td style="font-weight:600;">${p.product_name}</td>
            <td>${rcv.toLocaleString()}</td>
            <td style="color:#16a34a;font-weight:600;">${sold.toLocaleString()}</td>
            <td><div class="stock-bar" title="${sellPct}% sold" style="width:80px;display:inline-flex;">
                <div class="sold" style="width:${sellPct}%"></div>
                <div class="avail" style="width:${100 - sellPct}%"></div>
            </div> <span style="font-size:11px;color:#94a3b8;">${sellPct}%</span></td>
            <td>${fmt(cost)}</td>
            <td>${fmt(rev)}</td>
            <td style="font-weight:700;color:${margin >= 0 ? '#16a34a' : '#dc2626'};">${fmt(margin)}</td>`;
        tbody.appendChild(tr);
    });
}

function loadActivityLog() {
    const date = document.getElementById('summaryDate').value;
    document.getElementById('logDateLabel').textContent = date;
    fetch('Main/get_activity_log.php?date=' + date + '&limit=200')
        .then(r => r.json())
        .then(logs => {
            const container = document.getElementById('logContainer');
            if (logs.length === 0) {
                container.innerHTML = '<p style="color:#94a3b8;text-align:center;padding:30px;">No activity recorded for this date.</p>';
                return;
            }
            container.innerHTML = '';
            logs.forEach(log => {
                const row = document.createElement('div');
                row.className = 'log-row';
                row.innerHTML = `
                    <div class="log-time">${log.created_at}</div>
                    <span class="log-badge ${log.action}">${log.action}</span>
                    <span class="log-entity">${log.entity}</span>
                    <span class="log-details">${log.details || ''} ${log.entity_id ? '<span style="color:#94a3b8;">#' + log.entity_id + '</span>' : ''}</span>
                    <span class="log-user">👤 ${log.username}</span>`;
                container.appendChild(row);
            });
        });
}

// Print
function printSummary() {
    const title = currentMode === 'daily' ? 'Daily Summary' : 'Monthly Summary';
    const period = currentMode === 'daily'
        ? document.getElementById('summaryDate').value
        : new Date(document.getElementById('summaryMonth').value + '-01').toLocaleDateString('en-US', { year: 'numeric', month: 'long' });
    document.getElementById('printTitle').textContent = title;
    document.getElementById('printSubtitle').textContent = 'Period: ' + period;

    // For print: show relevant panels, hide irrelevant ones
    if (currentMode === 'daily') {
        document.getElementById('stockTab').classList.remove('daily-only');
        document.getElementById('logTab').classList.remove('daily-only');
        document.getElementById('trendTab').classList.add('monthly-only');
        document.getElementById('topProductsTab').classList.add('monthly-only');
        // Load activity log for print
        loadActivityLog();
    } else {
        document.getElementById('trendTab').classList.remove('monthly-only');
        document.getElementById('topProductsTab').classList.remove('monthly-only');
        document.getElementById('stockTab').classList.add('daily-only');
        document.getElementById('logTab').classList.add('daily-only');
    }

    setTimeout(() => window.print(), 300);
}

// Event listeners
document.getElementById('summaryDate').addEventListener('change', loadData);
document.getElementById('summaryMonth').addEventListener('change', loadData);

// Initial load
loadData();
</script>
</body>
</html>
