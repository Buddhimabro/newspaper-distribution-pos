<?php
include "connection.php";
include "Main/settings_helper.php";
$biz = getBusinessSettings();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Order | PBK</title>
    <link rel="stylesheet" href="bootstrap.css">
    <link rel="stylesheet" href="home.css">
</head>
<body>
<div class="dashboard">
    <?php $currentPage = 'billing'; include "sidebar.php"; ?>
    <header class="topbar">
        <h1 class="topbar-title">New Order</h1>
        <div class="topbar-right">
            <div class="topbar-user">
                <span>👤 <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></span>
                <a href="Main/logout.php" class="topbar-logout-btn">Logout</a>
            </div>
        </div>
    </header>
    <main class="main-content">

        <!-- ORDER HEADER -->
        <section class="card-section">
            <div class="card-header-tag">Order Details</div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Sub-Dealer</label>
                    <select id="orderSub" required>
                        <option value="">Select Sub-Dealer</option>
                        <?php
                            $rs = Database::search("SELECT * FROM sub_name WHERE deleted_at IS NULL ORDER BY sub_name ASC");
                            while ($row = $rs->fetch_assoc()) {
                                echo '<option value="'.$row['sub_id'].'">'.$row['sub_name'].' - '.$row['owner_name'].'</option>';
                            }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" id="orderDate" value="<?= date('Y-m-d') ?>" required />
                </div>
            </div>

            <!-- DEALER BALANCE BANNER (shown when dealer selected) -->
            <div id="dealerBalanceBanner" class="dealer-balance-banner" style="display:none; margin-top:14px; padding:14px 18px; border-radius:12px; background:linear-gradient(135deg,#f8fafc,#e2e8f0); border:1px solid #cbd5e1;">
                <div style="display:flex;flex-wrap:wrap;gap:18px;align-items:center;">
                    <div style="flex:1;min-width:140px;">
                        <div style="font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:0.5px;">Total Purchases</div>
                        <div style="font-size:18px;font-weight:700;color:#1e293b;" id="balPurchases">Rs. 0.00</div>
                    </div>
                    <div style="flex:1;min-width:140px;">
                        <div style="font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:0.5px;">Total Paid</div>
                        <div style="font-size:18px;font-weight:700;color:#16a34a;" id="balPaid">Rs. 0.00</div>
                    </div>
                    <div style="flex:1;min-width:140px;">
                        <div style="font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:0.5px;">Total Returns</div>
                        <div style="font-size:18px;font-weight:700;color:#f59e0b;" id="balReturns">Rs. 0.00</div>
                    </div>
                    <div style="flex:1;min-width:160px;padding:8px 14px;border-radius:10px;text-align:center;" id="balOutstandingBox" >
                        <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.5px;">Outstanding Balance</div>
                        <div style="font-size:22px;font-weight:800;" id="balOutstanding">Rs. 0.00</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ADD ITEMS -->
        <section class="card-section">
            <div class="card-header-tag">Add Items</div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Product (from stock)</label>
                    <select id="itemStock">
                        <option value="">Select Product</option>
                        <?php
                            $rs2 = Database::search("SELECT ds.daily_stock_id, ds.selling_price, CAST(ds.quantity_availalble AS UNSIGNED) AS quantity_available,
                                                     p.product_name 
                                                     FROM daily_stock ds 
                                                     INNER JOIN product p ON ds.fk_product_id = p.product_id 
                                                     WHERE ds.date = CURDATE() AND CAST(ds.quantity_availalble AS UNSIGNED) > 0 
                                                     ORDER BY p.product_name ASC");
                            while ($row2 = $rs2->fetch_assoc()) {
                                echo '<option value="'.$row2['daily_stock_id'].'" data-price="'.$row2['selling_price'].'" data-available="'.$row2['quantity_available'].'">'
                                    .$row2['product_name'].' (Avail: '.$row2['quantity_available'].', Rs. '.number_format($row2['selling_price'],2).')</option>';
                            }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Qty</label>
                    <input type="number" id="itemQty" placeholder="0" min="1" />
                </div>
                <div class="form-group">
                    <label>Unit Price (Rs.)</label>
                    <input type="number" id="itemPrice" placeholder="0.00" step="0.01" readonly />
                </div>
                <div class="form-group" style="justify-content:flex-end">
                    <button type="button" class="btn-primary" onclick="addItem()">+ Add Item</button>
                </div>
            </div>
        </section>

        <!-- ORDER ITEMS TABLE -->
        <section class="card-section">
            <div class="card-header-tag">Order Items</div>
            <div class="table-wrapper">
                <table class="product-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Qty</th>
                            <th>Unit Price</th>
                            <th>Line Total</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="orderItemsBody"></tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4" style="text-align:right;font-weight:700;">Grand Total:</td>
                            <td id="grandTotal" style="font-weight:700;color:#16a34a;">Rs. 0.00</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div style="margin-top:16px;display:flex;gap:10px;">
                <button class="btn-primary" onclick="placeOrder()">✔ Place Order</button>
                <button class="btn-delete" style="padding:10px 22px;border-radius:10px;font-size:14px;" onclick="clearOrder()">✖ Clear</button>
            </div>
        </section>

    </main>
</div>

<script>
function esc(str) { const d = document.createElement('div'); d.textContent = str; return d.innerHTML; }

let orderItems = [];
let currentDealerBalance = null;

// Auto-fill price when product selected
document.getElementById('itemStock').addEventListener('change', function() {
    const opt = this.options[this.selectedIndex];
    document.getElementById('itemPrice').value = opt.dataset.price || '';
    document.getElementById('itemQty').value = '';
    document.getElementById('itemQty').max = opt.dataset.available || '';
});

// ===================== LOAD DEALER BALANCE =====================
document.getElementById('orderSub').addEventListener('change', function() {
    const subId = this.value;
    const banner = document.getElementById('dealerBalanceBanner');
    if (!subId) {
        banner.style.display = 'none';
        currentDealerBalance = null;
        return;
    }
    fetch('Main/get_dealer_balance.php?sub_id=' + subId)
        .then(r => r.json())
        .then(d => {
            if (!d.success) return;
            currentDealerBalance = d;
            banner.style.display = '';
            document.getElementById('balPurchases').textContent = 'Rs. ' + parseFloat(d.total_purchases).toFixed(2);
            document.getElementById('balPaid').textContent = 'Rs. ' + parseFloat(d.total_payments).toFixed(2);
            document.getElementById('balReturns').textContent = 'Rs. ' + parseFloat(d.total_returns).toFixed(2);

            const bal = parseFloat(d.outstanding_balance);
            const balEl = document.getElementById('balOutstanding');
            const balBox = document.getElementById('balOutstandingBox');
            balEl.textContent = 'Rs. ' + Math.abs(bal).toFixed(2);
            if (bal > 0) {
                balEl.textContent += ' (Due)';
                balEl.style.color = '#dc2626';
                balBox.style.background = '#fef2f2';
                balBox.style.border = '2px solid #fca5a5';
            } else if (bal < 0) {
                balEl.textContent += ' (Credit)';
                balEl.style.color = '#16a34a';
                balBox.style.background = '#f0fdf4';
                balBox.style.border = '2px solid #86efac';
            } else {
                balEl.textContent += ' (Settled)';
                balEl.style.color = '#64748b';
                balBox.style.background = '#f8fafc';
                balBox.style.border = '2px solid #cbd5e1';
            }
        });
});

function addItem() {
    const stockSelect = document.getElementById('itemStock');
    const stockId = stockSelect.value;
    const opt = stockSelect.options[stockSelect.selectedIndex];
    const productName = opt.text;
    const qty = parseInt(document.getElementById('itemQty').value);
    const price = parseFloat(document.getElementById('itemPrice').value);
    const available = parseInt(opt.dataset.available);

    if (!stockId || !qty || !price) { alert('Select product and enter quantity'); return; }
    if (qty > available) { alert('Only ' + available + ' available'); return; }

    // Check if already added
    const existing = orderItems.find(i => i.stockId === stockId);
    if (existing) { alert('Product already added. Remove first to change qty.'); return; }

    const lineTotal = qty * price;
    orderItems.push({ stockId, productName, qty, price, lineTotal });
    renderItems();
    stockSelect.value = '';
    document.getElementById('itemQty').value = '';
    document.getElementById('itemPrice').value = '';
}

function removeItem(index) {
    orderItems.splice(index, 1);
    renderItems();
}

function renderItems() {
    const tbody = document.getElementById('orderItemsBody');
    tbody.innerHTML = '';
    let total = 0;
    orderItems.forEach((item, i) => {
        total += item.lineTotal;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${i+1}</td>
            <td>${esc(item.productName)}</td>
            <td>${item.qty}</td>
            <td>Rs. ${item.price.toFixed(2)}</td>
            <td>Rs. ${item.lineTotal.toFixed(2)}</td>
            <td><button class="btn-delete">Remove</button></td>`;
        tr.querySelector('.btn-delete').addEventListener('click', () => { removeItem(i); });
        tbody.appendChild(tr);
    });
    document.getElementById('grandTotal').textContent = 'Rs. ' + total.toFixed(2);
}

function clearOrder() {
    orderItems = [];
    renderItems();
}

function placeOrder() {
    const subId = document.getElementById('orderSub').value;
    const date = document.getElementById('orderDate').value;
    const subSelect = document.getElementById('orderSub');
    const subName = subSelect.options[subSelect.selectedIndex].text;

    if (!subId) { alert('Select a sub-dealer'); return; }
    if (orderItems.length === 0) { alert('Add at least one item'); return; }

    const total = orderItems.reduce((s, i) => s + i.lineTotal, 0);
    const totalQty = orderItems.reduce((s, i) => s + i.qty, 0);

    const payload = {
        fk_sub_id: subId,
        issued_date: date,
        quantity: totalQty,
        total_amount: total,
        items: orderItems.map(i => ({
            fk_daily_stock_id: i.stockId,
            quantity: i.qty,
            unit_price: i.price,
            line_total: i.lineTotal
        }))
    };

    fetch('Main/place_order.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            // Build balance info for receipt
            const balanceInfo = {
                previous_balance: parseFloat(d.previous_balance || 0),
                outstanding_balance: parseFloat(d.outstanding_balance || 0),
                total_purchases: parseFloat(d.total_purchases || 0),
                total_payments: parseFloat(d.total_payments || 0),
                total_returns: parseFloat(d.total_returns || 0)
            };
            const invoiceNum = d.invoice_number || d.sales_id;
            printBill(d.sales_id, invoiceNum, subName, date, orderItems, totalQty, total, balanceInfo);
            orderItems = [];
            renderItems();
            document.getElementById('orderSub').value = '';
            document.getElementById('dealerBalanceBanner').style.display = 'none';
            currentDealerBalance = null;
        } else {
            alert(d.message || 'Error placing order');
        }
    });
}

// ===================== 80mm THERMAL RECEIPT =====================
const PRINT_SHOP_NAME = <?= json_encode($biz['print_shop_name']) ?>;
const PRINT_SUBTITLE  = <?= json_encode($biz['print_subtitle']) ?>;
const PRINT_ADDRESS   = <?= json_encode($biz['print_address']) ?>;
const PRINT_PHONE     = <?= json_encode($biz['print_phone']) ?>;
const PRINT_FOOTER    = <?= json_encode($biz['print_footer']) ?>;
const PRINT_LANG      = <?= json_encode($biz['print_language'] ?? 'english') ?>;

// Receipt label translations
const LABELS = {
    english: {
        tel: 'Tel',
        invoice: 'Invoice #:',
        date: 'Date:',
        time: 'Time:',
        dealer: 'Dealer:',
        item: 'Item',
        qty: 'Qty',
        price: 'Price',
        total: 'Total',
        totalItems: 'Total Items:',
        totalQty: 'Total Qty:',
        billTotal: 'BILL TOTAL:',
        currency: 'Rs.',
        accountSummary: 'ACCOUNT SUMMARY',
        prevBalance: 'Previous Balance:',
        thisInvoice: 'This Invoice (+):',
        totalPurchases: 'Total Purchases:',
        totalPaid: 'Total Paid (-):',
        totalReturns: 'Total Returns (-):',
        outstanding: 'OUTSTANDING:',
        due: '(DUE)',
        credit: '(CREDIT)',
        settled: '(SETTLED)'
    },
    sinhala: {
        tel: 'දු.ක',
        invoice: 'ඉන්වොයිස #:',
        date: 'දිනය:',
        time: 'වේලාව:',
        dealer: 'බෙදාහරින්නා:',
        item: 'භාණ්ඩය',
        qty: 'ප්\u200Dරමාණය',
        price: 'මිල',
        total: 'එකතුව',
        totalItems: 'මුළු අයිතම:',
        totalQty: 'මුළු ප්\u200Dරමාණය:',
        billTotal: 'බිල් එකතුව:',
        currency: 'රු.',
        accountSummary: 'ගිණුම් සාරාංශය',
        prevBalance: 'පෙර ශේෂය:',
        thisInvoice: 'මෙම ඉන්වොයිසය (+):',
        totalPurchases: 'මුළු මිලදී ගැනීම්:',
        totalPaid: 'මුළු ගෙවීම් (-):',
        totalReturns: 'මුළු ප්\u200Dරතිලාභ (-):',
        outstanding: 'ඉතිරි මුදල:',
        due: '(හිඟ)',
        credit: '(බැර)',
        settled: '(පියවා ඇත)'
    }
};

function printBill(salesId, invoiceNumber, subName, date, items, totalQty, grandTotal, balanceInfo) {
    const L = LABELS[PRINT_LANG] || LABELS.english;
    // Clean product names — remove the "(Avail: X, Rs. X.XX)" suffix
    const cleanItems = items.map(item => {
        const name = item.productName.replace(/\s*\(Avail:.*$/, '').trim();
        return { ...item, productName: name };
    });

    const now = new Date();
    const time = now.toLocaleTimeString('en-LK', { hour: '2-digit', minute: '2-digit' });

    const prevBal = balanceInfo.previous_balance;
    const outBal = balanceInfo.outstanding_balance;
    const totalPaid = balanceInfo.total_payments;
    const totalReturns = balanceInfo.total_returns;
    const totalPurchases = balanceInfo.total_purchases;

    // Determine balance status
    let balStatus = '';
    let balColor = '#000';
    if (outBal > 0) { balStatus = L.due; balColor = '#dc2626'; }
    else if (outBal < 0) { balStatus = L.credit; balColor = '#16a34a'; }
    else { balStatus = L.settled; balColor = '#333'; }

    let html = `
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Receipt ${invoiceNumber}</title>
        <style>
            @page {
                size: 80mm auto;
                margin: 0;
            }
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            body {
                font-family: ${PRINT_LANG === 'sinhala' ? "'Noto Sans Sinhala', 'Iskoola Pota', " : ""}'Courier New', Courier, monospace;
                font-size: 12px;
                width: 80mm;
                padding: 8px 10px;
                color: #000;
                line-height: 1.4;
            }
            .center { text-align: center; }
            .right  { text-align: right; }
            .bold   { font-weight: bold; }
            .divider {
                border-top: 1px dashed #000;
                margin: 6px 0;
            }
            .double-divider {
                border-top: 2px solid #000;
                margin: 6px 0;
            }
            .shop-name {
                font-size: 18px;
                font-weight: bold;
                text-align: center;
                letter-spacing: 1px;
            }
            .shop-sub {
                font-size: 10px;
                text-align: center;
                color: #333;
            }
            .info-row {
                display: flex;
                justify-content: space-between;
                font-size: 11px;
            }
            .items-table {
                width: 100%;
                border-collapse: collapse;
                font-size: 11px;
            }
            .items-table th {
                text-align: left;
                border-bottom: 1px solid #000;
                padding: 3px 0;
                font-size: 10px;
            }
            .items-table th:last-child,
            .items-table td:last-child {
                text-align: right;
            }
            .items-table th:nth-child(2),
            .items-table td:nth-child(2) {
                text-align: center;
            }
            .items-table th:nth-child(3),
            .items-table td:nth-child(3) {
                text-align: right;
            }
            .items-table td {
                padding: 2px 0;
                vertical-align: top;
            }
            .item-name {
                font-size: 11px;
                display: block;
                max-width: 120px;
                word-wrap: break-word;
            }
            .total-row {
                display: flex;
                justify-content: space-between;
                font-size: 12px;
                padding: 2px 0;
            }
            .grand-total {
                font-size: 16px;
                font-weight: bold;
            }
            .balance-section {
                margin-top: 4px;
            }
            .balance-row {
                display: flex;
                justify-content: space-between;
                font-size: 11px;
                padding: 1px 0;
            }
            .balance-outstanding {
                font-size: 14px;
                font-weight: bold;
                display: flex;
                justify-content: space-between;
                padding: 4px 0;
                border-top: 1px solid #000;
                border-bottom: 1px solid #000;
                margin-top: 2px;
            }
            .footer {
                font-size: 10px;
                text-align: center;
                margin-top: 10px;
                color: #333;
            }
            @media print {
                body { width: 80mm; }
            }
        </style>
    </head>
    <body>
        <!-- Shop Header -->
        <div class="shop-name">${PRINT_SHOP_NAME}</div>
        <div class="shop-sub">${PRINT_SUBTITLE}</div>
        <div class="shop-sub">${PRINT_ADDRESS}</div>
        <div class="shop-sub">${L.tel}: ${PRINT_PHONE}</div>

        <div class="divider"></div>

        <!-- Order Info -->
        <div class="info-row"><span>${L.invoice}</span><span class="bold">${invoiceNumber}</span></div>
        <div class="info-row"><span>${L.date}</span><span>${date}</span></div>
        <div class="info-row"><span>${L.time}</span><span>${time}</span></div>
        <div class="info-row"><span>${L.dealer}</span><span class="bold">${subName.split(' - ')[0]}</span></div>

        <div class="double-divider"></div>

        <!-- Items -->
        <table class="items-table">
            <thead>
                <tr>
                    <th>${L.item}</th>
                    <th>${L.qty}</th>
                    <th>${L.price}</th>
                    <th>${L.total}</th>
                </tr>
            </thead>
            <tbody>
                ${cleanItems.map(item => `
                <tr>
                    <td><span class="item-name">${item.productName}</span></td>
                    <td>${item.qty}</td>
                    <td>${item.price.toFixed(2)}</td>
                    <td>${item.lineTotal.toFixed(2)}</td>
                </tr>`).join('')}
            </tbody>
        </table>

        <div class="double-divider"></div>

        <!-- Totals -->
        <div class="total-row"><span>${L.totalItems}</span><span>${cleanItems.length}</span></div>
        <div class="total-row"><span>${L.totalQty}</span><span>${totalQty}</span></div>
        <div class="divider"></div>
        <div class="total-row grand-total"><span>${L.billTotal}</span><span>${L.currency} ${grandTotal.toFixed(2)}</span></div>

        <div class="double-divider"></div>

        <!-- PAYMENT & BALANCE SUMMARY -->
        <div class="center bold" style="font-size:12px;margin-bottom:4px;">${L.accountSummary}</div>
        <div class="balance-section">
            <div class="balance-row"><span>${L.prevBalance}</span><span>${L.currency} ${prevBal.toFixed(2)}</span></div>
            <div class="balance-row"><span>${L.thisInvoice}</span><span>${L.currency} ${grandTotal.toFixed(2)}</span></div>
            <div class="divider"></div>
            <div class="balance-row"><span>${L.totalPurchases}</span><span>${L.currency} ${totalPurchases.toFixed(2)}</span></div>
            <div class="balance-row"><span>${L.totalPaid}</span><span>${L.currency} ${totalPaid.toFixed(2)}</span></div>
            <div class="balance-row"><span>${L.totalReturns}</span><span>${L.currency} ${totalReturns.toFixed(2)}</span></div>
            <div class="balance-outstanding" style="color:${balColor}">
                <span>${L.outstanding}</span>
                <span>${L.currency} ${Math.abs(outBal).toFixed(2)} ${balStatus}</span>
            </div>
        </div>

        <div class="double-divider"></div>

        <!-- Footer -->
        <div class="footer">
            ${PRINT_FOOTER.replace(/\n/g, '<br>')}<br><br>
            --- ${PRINT_SHOP_NAME} ---
        </div>

        <script>
            window.onload = function() {
                window.print();
            };
        <\/script>
    </body>
    </html>`;

    const printWindow = window.open('', '_blank', 'width=320,height=600');
    printWindow.document.write(html);
    printWindow.document.close();

    // ===================== AUTO-SAVE BILL BACKUP =====================
    fetch('Main/save_bill.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            sales_id: salesId,
            bill_html: html,
            sub_name: subName.split(' - ')[0],
            date: date,
            total: grandTotal
        })
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            console.log('📄 Bill backup saved: ' + res.filename);
        } else {
            console.warn('⚠️ Bill backup failed: ' + res.message);
        }
    })
    .catch(err => console.warn('⚠️ Bill backup error:', err));
}
</script>
</body>
</html>