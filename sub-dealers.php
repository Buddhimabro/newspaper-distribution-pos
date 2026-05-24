<?php include "connection.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sub-Dealers | PBK</title>
    <link rel="stylesheet" href="bootstrap.css">
    <link rel="stylesheet" href="home.css">
</head>
<body>
<div class="dashboard">
    <?php $currentPage = 'dealers'; include "sidebar.php"; ?>

    <?php if (!in_array($_SESSION['role'] ?? 'operator', ['admin', 'manager'])): ?>
        <header class="topbar"><h1 class="topbar-title">Access Denied</h1></header>
        <main class="main-content"><p style="padding:30px;color:#f43f5e;font-size:18px;">You do not have permission to access this page.</p></main></div></body></html>
        <?php exit; endif; ?>

    <header class="topbar">
        <h1 class="topbar-title">Sub-Dealers</h1>
        <div class="topbar-right">
            <div class="topbar-user">
                <span>👤 <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></span>
                <a href="Main/logout.php" class="topbar-logout-btn">Logout</a>
            </div>
        </div>
    </header>
    <main class="main-content">

        <!-- ADD SUB-DEALER FORM -->
        <section class="card-section">
            <div class="card-header-tag">New Sub-Dealer</div>
            <form id="addDealerForm">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Shop Name</label>
                        <input type="text" name="sub_name" placeholder="Enter shop name" required />
                    </div>
                    <div class="form-group">
                        <label>Owner Name</label>
                        <input type="text" name="owner_name" placeholder="Enter owner name" required />
                    </div>
                    <div class="form-group">
                        <label>Mobile Number</label>
                        <input type="text" name="mobile_number" placeholder="07XXXXXXXX" required />
                    </div>
                    <div class="form-group">
                        <label>Address</label>
                        <input type="text" name="address" placeholder="Enter address" required />
                    </div>
                </div>
                <button type="submit" class="btn-primary">+ Add Sub-Dealer</button>
            </form>
        </section>

        <!-- DEALER TABLE -->
        <section class="card-section">
            <div class="card-header-tag">All Sub-Dealers</div>
            <div class="table-wrapper">
                <table class="product-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Shop Name</th>
                            <th>Owner</th>
                            <th>Mobile</th>
                            <th>Address</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="dealerTableBody"></tbody>
                </table>
                <p class="empty-msg" id="emptyMsg">No sub-dealers found.</p>
            </div>
        </section>

    </main>
</div>

<div class="modal-overlay" id="updateModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Update Sub-Dealer</h3>
            <button class="modal-close" id="closeModal">&times;</button>
        </div>
        <form id="updateDealerForm">
            <input type="hidden" id="updateId" name="sub_id" />
            <div class="form-grid">
                <div class="form-group">
                    <label>Shop Name</label>
                    <input type="text" id="updateName" name="sub_name" required />
                </div>
                <div class="form-group">
                    <label>Owner Name</label>
                    <input type="text" id="updateOwner" name="owner_name" required />
                </div>
                <div class="form-group">
                    <label>Mobile</label>
                    <input type="text" id="updateMobile" name="mobile_number" required />
                </div>
                <div class="form-group">
                    <label>Address</label>
                    <input type="text" id="updateAddress" name="address" required />
                </div>
            </div>
            <button type="submit" class="btn-primary btn-update">Save Changes</button>
        </form>
    </div>
</div>

<script>
function esc(str) { const d = document.createElement('div'); d.textContent = str; return d.innerHTML; }

function loadDealers() {
    fetch('Main/get_dealers.php').then(r => r.json()).then(data => {
        const tbody = document.getElementById('dealerTableBody');
        const emptyMsg = document.getElementById('emptyMsg');
        tbody.innerHTML = '';
        if (data.length === 0) { emptyMsg.style.display = 'block'; return; }
        emptyMsg.style.display = 'none';
        data.forEach((d, i) => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${i+1}</td>
                <td>${esc(d.sub_name)}</td>
                <td>${esc(d.owner_name)}</td>
                <td>${esc(d.mobile_number)}</td>
                <td>${esc(d.address)}</td>
                <td class="action-btns">
                    <button class="btn-edit">Edit</button>
                    <button class="btn-delete">Remove</button>
                </td>`;
            tr.querySelector('.btn-edit').addEventListener('click', () => openUpdate(d.sub_id, d.sub_name, d.owner_name, d.mobile_number, d.address));
            tr.querySelector('.btn-delete').addEventListener('click', () => deleteDealer(d.sub_id));
            tbody.appendChild(tr);
        });
    });
}

document.getElementById('addDealerForm').addEventListener('submit', function(e) {
    e.preventDefault();
    fetch('Main/add_dealer.php', { method: 'POST', body: new FormData(this) })
        .then(r => r.json()).then(d => { if (d.success) { this.reset(); loadDealers(); } else alert(d.message); });
});

function deleteDealer(id) {
    if (!confirm('Remove this sub-dealer?')) return;
    fetch('Main/delete_dealer.php', { method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'}, body: 'sub_id=' + id })
        .then(r => r.json()).then(d => { if (d.success) loadDealers(); else alert(d.message || 'Error removing dealer'); })
        .catch(err => { alert('Failed to delete dealer. It may have linked records.'); console.error(err); });
}

function openUpdate(id, name, owner, mobile, address) {
    document.getElementById('updateId').value = id;
    document.getElementById('updateName').value = name;
    document.getElementById('updateOwner').value = owner;
    document.getElementById('updateMobile').value = mobile;
    document.getElementById('updateAddress').value = address;
    document.getElementById('updateModal').classList.add('active');
}

document.getElementById('closeModal').addEventListener('click', () => document.getElementById('updateModal').classList.remove('active'));
document.getElementById('updateModal').addEventListener('click', e => { if (e.target === e.currentTarget) e.currentTarget.classList.remove('active'); });

document.getElementById('updateDealerForm').addEventListener('submit', function(e) {
    e.preventDefault();
    fetch('Main/update_dealer.php', { method: 'POST', body: new FormData(this) })
        .then(r => r.json()).then(d => { if (d.success) { document.getElementById('updateModal').classList.remove('active'); loadDealers(); } else alert(d.message); });
});

loadDealers();
</script>
</body>
</html>
