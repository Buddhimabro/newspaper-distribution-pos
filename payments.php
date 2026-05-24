<?php include "connection.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments | PBK</title>
    <link rel="stylesheet" href="bootstrap.css">
    <link rel="stylesheet" href="home.css">
</head>
<body>
<div class="dashboard">
    <?php $currentPage = 'payments'; include "sidebar.php"; ?>
    <header class="topbar">
        <h1 class="topbar-title">Payments</h1>
        <div class="topbar-right">
            <div class="topbar-user">
                <span>👤 <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></span>
                <a href="Main/logout.php" class="topbar-logout-btn">Logout</a>
            </div>
        </div>
    </header>
    <main class="main-content">

        <!-- ADD PAYMENT -->
        <section class="card-section">
            <div class="card-header-tag">Record Payment</div>
            <form id="addPaymentForm">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Sub-Dealer</label>
                        <select name="sub_id" id="paymentSub" required>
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
                        <label>Payment Method</label>
                        <select name="payment_method" required>
                            <option value="">Select Method</option>
                            <option value="Cash">Cash</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                            <option value="Cheque">Cheque</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Reference Number</label>
                        <input type="text" name="reference_number" placeholder="Ref / Cheque No." />
                    </div>
                    <div class="form-group">
                        <label>Amount (Rs.)</label>
                        <input type="number" name="payment_ammount" placeholder="0.00" step="0.01" required />
                    </div>
                    <div class="form-group">
                        <label>Payment Date</label>
                        <input type="date" name="payment_date" value="<?= date('Y-m-d') ?>" required />
                    </div>
                </div>

                <!-- DEALER BALANCE BANNER (shown when dealer selected) -->
                <div id="paymentBalanceBanner" style="display:none; margin:14px 0; padding:14px 18px; border-radius:12px; background:linear-gradient(135deg,#f8fafc,#e2e8f0); border:1px solid #cbd5e1;">
                    <div style="display:flex;flex-wrap:wrap;gap:18px;align-items:center;">
                        <div style="flex:1;min-width:140px;">
                            <div style="font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:0.5px;">Total Purchases</div>
                            <div style="font-size:16px;font-weight:700;color:#1e293b;" id="payBalPurchases">Rs. 0.00</div>
                        </div>
                        <div style="flex:1;min-width:140px;">
                            <div style="font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:0.5px;">Total Paid</div>
                            <div style="font-size:16px;font-weight:700;color:#16a34a;" id="payBalPaid">Rs. 0.00</div>
                        </div>
                        <div style="flex:1;min-width:140px;">
                            <div style="font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:0.5px;">Total Returns</div>
                            <div style="font-size:16px;font-weight:700;color:#f59e0b;" id="payBalReturns">Rs. 0.00</div>
                        </div>
                        <div style="flex:1;min-width:160px;padding:8px 14px;border-radius:10px;text-align:center;" id="payBalOutstandingBox">
                            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.5px;">Outstanding Balance</div>
                            <div style="font-size:20px;font-weight:800;" id="payBalOutstanding">Rs. 0.00</div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn-primary">+ Record Payment</button>
            </form>
        </section>

        <!-- PAYMENTS TABLE -->
        <section class="card-section">
            <div class="card-header-tag">Payment History</div>
            <div class="table-wrapper">
                <table class="product-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Sub-Dealer</th>
                            <th>Method</th>
                            <th>Reference</th>
                            <th>Amount (Rs.)</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="paymentTableBody"></tbody>
                </table>
                <p class="empty-msg" id="emptyMsg">No payments found.</p>
            </div>
        </section>

    </main>
</div>

<script>
const userRole = '<?= $_SESSION['role'] ?? 'operator' ?>';
function esc(str) { const d = document.createElement('div'); d.textContent = str; return d.innerHTML; }

// ===================== LOAD DEALER BALANCE =====================
function updateBalanceBanner(data) {
    const banner = document.getElementById('paymentBalanceBanner');
    banner.style.display = '';
    document.getElementById('payBalPurchases').textContent = 'Rs. ' + parseFloat(data.total_purchases).toFixed(2);
    document.getElementById('payBalPaid').textContent = 'Rs. ' + parseFloat(data.total_payments).toFixed(2);
    document.getElementById('payBalReturns').textContent = 'Rs. ' + parseFloat(data.total_returns).toFixed(2);

    const bal = parseFloat(data.outstanding_balance);
    const balEl = document.getElementById('payBalOutstanding');
    const balBox = document.getElementById('payBalOutstandingBox');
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
}

document.getElementById('paymentSub').addEventListener('change', function() {
    const subId = this.value;
    const banner = document.getElementById('paymentBalanceBanner');
    if (!subId) {
        banner.style.display = 'none';
        return;
    }
    fetch('Main/get_dealer_balance.php?sub_id=' + subId)
        .then(r => r.json())
        .then(d => {
            if (!d.success) return;
            updateBalanceBanner(d);
        });
});

function loadPayments() {
    fetch('Main/get_payments.php').then(r => r.json()).then(data => {
        const tbody = document.getElementById('paymentTableBody');
        const emptyMsg = document.getElementById('emptyMsg');
        tbody.innerHTML = '';
        if (data.length === 0) { emptyMsg.style.display = 'block'; return; }
        emptyMsg.style.display = 'none';
        data.forEach((p, i) => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${i+1}</td>
                <td>${esc(p.sub_name)}</td>
                <td>${esc(p.payment_method)}</td>
                <td>${esc(p.reference_number || '-')}</td>
                <td>Rs. ${parseFloat(p.payment_ammount).toFixed(2)}</td>
                <td>${p.payment_date}</td>
                <td class="action-btns">
                    ${userRole === 'admin' ? '<button class="btn-delete">Remove</button>' : ''}
                </td>`;
            const delBtn = tr.querySelector('.btn-delete');
            if (delBtn) delBtn.addEventListener('click', () => deletePayment(p.payment_id));
            tbody.appendChild(tr);
        });
    });
}

document.getElementById('addPaymentForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const subId = formData.get('sub_id');
    fetch('Main/add_payment.php', { method: 'POST', body: formData })
        .then(r => r.json()).then(d => {
            if (d.success) {
                // Show updated balance
                updateBalanceBanner(d);
                alert('✅ Payment recorded!\n\nNew Outstanding Balance: Rs. ' + Math.abs(parseFloat(d.outstanding_balance)).toFixed(2) + 
                      (parseFloat(d.outstanding_balance) > 0 ? ' (Due)' : parseFloat(d.outstanding_balance) < 0 ? ' (Credit)' : ' (Settled)'));
                this.reset();
                // Keep dealer selected and balance visible
                document.getElementById('paymentSub').value = subId;
                loadPayments();
            } else {
                alert(d.message);
            }
        });
});

function deletePayment(id) {
    if (!confirm('Remove this payment? This will reverse the balance.')) return;
    fetch('Main/delete_payment.php', { method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'}, body: 'payment_id=' + id })
        .then(r => r.json()).then(d => {
            if (d.success) {
                loadPayments();
                // Refresh balance if a dealer is selected
                const subId = document.getElementById('paymentSub').value;
                if (subId) {
                    fetch('Main/get_dealer_balance.php?sub_id=' + subId)
                        .then(r => r.json())
                        .then(bd => { if (bd.success) updateBalanceBanner(bd); });
                }
            } else {
                alert(d.message || 'Error removing payment');
            }
        })
        .catch(err => { alert('Failed to delete payment.'); console.error(err); });
}

loadPayments();
</script>
</body>
</html>
