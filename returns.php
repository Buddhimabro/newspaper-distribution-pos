<?php include "connection.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Returns | PBK</title>
    <link rel="stylesheet" href="bootstrap.css">
    <link rel="stylesheet" href="home.css">
</head>
<body>
<div class="dashboard">
    <?php $currentPage = 'returns'; include "sidebar.php"; ?>
    <header class="topbar">
        <h1 class="topbar-title">Shop Returns</h1>
        <div class="topbar-right">
            <div class="topbar-user">
                <span>👤 <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></span>
                <a href="Main/logout.php" class="topbar-logout-btn">Logout</a>
            </div>
        </div>
    </header>
    <main class="main-content">

        <!-- ADD RETURN -->
        <section class="card-section">
            <div class="card-header-tag">New Return</div>
            <form id="addReturnForm">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Stock Item</label>
                        <select name="daily_stock_id" required>
                            <option value="">Select Stock</option>
                            <?php
                                $rs = Database::search("SELECT ds.daily_stock_id, ds.selling_price, p.product_name 
                                                        FROM daily_stock ds 
                                                        INNER JOIN product p ON ds.fk_product_id = p.product_id 
                                                        ORDER BY ds.date DESC");
                                while ($row = $rs->fetch_assoc()) {
                                    echo '<option value="'.$row['daily_stock_id'].'" data-price="'.$row['selling_price'].'">'.$row['product_name'].' (Rs. '.number_format($row['selling_price'],2).')</option>';
                                }
                            ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Sub-Dealer</label>
                        <select name="sub_id" required>
                            <option value="">Select Sub-Dealer</option>
                            <?php
                                $rs2 = Database::search("SELECT * FROM sub_name WHERE deleted_at IS NULL ORDER BY sub_name ASC");
                                while ($row2 = $rs2->fetch_assoc()) {
                                    echo '<option value="'.$row2['sub_id'].'">'.$row2['sub_name'].'</option>';
                                }
                            ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Return Qty</label>
                        <input type="number" name="return_quantity" placeholder="0" required />
                    </div>
                    <div class="form-group">
                        <label>Return Value (Rs.)</label>
                        <input type="number" name="return_value" placeholder="0.00" step="0.01" required />
                    </div>
                    <div class="form-group">
                        <label>Return Date</label>
                        <input type="date" name="return_date" value="<?= date('Y-m-d') ?>" required />
                    </div>
                    <div class="form-group">
                        <label>Refund Status</label>
                        <select name="refund_status_id" required>
                            <option value="">Select Status</option>
                            <?php
                                $rs3 = Database::search("SELECT * FROM refund_status ORDER BY refund_status_id ASC");
                                while ($row3 = $rs3->fetch_assoc()) {
                                    echo '<option value="'.$row3['refund_status_id'].'">'.$row3['status'].'</option>';
                                }
                            ?>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn-primary">+ Add Return</button>
            </form>
        </section>

        <!-- RETURNS TABLE -->
        <section class="card-section">
            <div class="card-header-tag">Return Records</div>
            <div class="table-wrapper">
                <table class="product-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Sub-Dealer</th>
                            <th>Qty</th>
                            <th>Value (Rs.)</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="returnTableBody"></tbody>
                </table>
                <p class="empty-msg" id="emptyMsg">No returns found.</p>
            </div>
        </section>

    </main>
</div>

<script>
const userRole = '<?= $_SESSION['role'] ?? 'operator' ?>';
function esc(str) { const d = document.createElement('div'); d.textContent = str; return d.innerHTML; }

// Available refund statuses from DB
const refundStatuses = [
<?php
    $rs4 = Database::search("SELECT * FROM refund_status ORDER BY refund_status_id ASC");
    while ($row4 = $rs4->fetch_assoc()) {
        echo '    { id: '.$row4['refund_status_id'].', name: "'.$row4['status'].'" },';
    }
?>
];

function loadReturns() {
    fetch('Main/get_returns.php').then(r => r.json()).then(data => {
        const tbody = document.getElementById('returnTableBody');
        const emptyMsg = document.getElementById('emptyMsg');
        tbody.innerHTML = '';
        if (data.length === 0) { emptyMsg.style.display = 'block'; return; }
        emptyMsg.style.display = 'none';
        data.forEach((r, i) => {
            const tr = document.createElement('tr');
            const statusClass = r.status.toLowerCase().replace(' ','-');
            let statusOptions = refundStatuses.map(s => 
                `<option value="${s.id}" ${s.id == r.refund_status_id ? 'selected' : ''}>${s.name}</option>`
            ).join('');
            tr.innerHTML = `
                <td>${i+1}</td>
                <td>${esc(r.product_name)}</td>
                <td>${esc(r.sub_name)}</td>
                <td>${r.return_quantity}</td>
                <td>Rs. ${parseFloat(r.return_value).toFixed(2)}</td>
                <td>${r.return_date}</td>
                <td>
                    <span class="status-badge status-${statusClass} status-clickable" title="Click to change status">${esc(r.status)}</span>
                    <select class="status-select" style="display:none;padding:5px 8px;border-radius:8px;border:1.5px solid #cbd5e1;font-size:12px;font-weight:600;cursor:pointer;">
                        ${statusOptions}
                    </select>
                </td>
                <td class="action-btns">
                    ${userRole === 'admin' ? '<button class="btn-delete">Remove</button>' : ''}
                </td>`;
            // Click badge to show dropdown
            const badge = tr.querySelector('.status-badge');
            const select = tr.querySelector('.status-select');
            if (userRole === 'admin') {
                badge.addEventListener('click', () => {
                    badge.style.display = 'none';
                    select.style.display = 'inline-block';
                    select.focus();
                });
            } else {
                badge.style.cursor = 'default';
                badge.title = '';
            }
            // On change, update status
            select.addEventListener('change', () => {
                updateReturnStatus(r.shop_returns_id, select.value);
            });
            // On blur (click away), hide dropdown
            select.addEventListener('blur', () => {
                select.style.display = 'none';
                badge.style.display = '';
            });
            const delBtn = tr.querySelector('.btn-delete');
            if (delBtn) delBtn.addEventListener('click', () => deleteReturn(r.shop_returns_id));
            tbody.appendChild(tr);
        });
    });
}

document.getElementById('addReturnForm').addEventListener('submit', function(e) {
    e.preventDefault();
    fetch('Main/add_return.php', { method: 'POST', body: new FormData(this) })
        .then(r => r.json()).then(d => { if (d.success) { this.reset(); loadReturns(); } else alert(d.message); });
});

function deleteReturn(id) {
    if (!confirm('Remove this return?')) return;
    fetch('Main/delete_return.php', { method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'}, body: 'shop_returns_id=' + id })
        .then(r => r.json()).then(d => { if (d.success) loadReturns(); else alert(d.message || 'Error removing return'); })
        .catch(err => { alert('Failed to delete return record.'); console.error(err); });
}

function updateReturnStatus(id, statusId) {
    fetch('Main/update_return_status.php', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: 'shop_returns_id=' + id + '&refund_status_id=' + statusId
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            loadReturns();
        } else {
            alert(d.message || 'Error updating status');
            loadReturns();
        }
    })
    .catch(err => { alert('Failed to update status.'); console.error(err); });
}

loadReturns();
</script>
</body>
</html>
