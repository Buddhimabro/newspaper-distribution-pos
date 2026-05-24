<?php include "connection.php"; ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product | PBK</title>
    <link rel="stylesheet" href="bootstrap.css">
    <link rel="stylesheet" href="home.css">
</head>
<body>

    <div class="dashboard">

        <!-- SIDEBAR (shared component) -->
        <?php $currentPage = 'products'; include "sidebar.php"; ?>

    <?php if (!in_array($_SESSION['role'] ?? 'operator', ['admin', 'manager'])): ?>
        <header class="topbar"><h1 class="topbar-title">Access Denied</h1></header>
        <main class="main-content"><p style="padding:30px;color:#f43f5e;font-size:18px;">You do not have permission to access this page.</p></main></div></body></html>
        <?php exit; endif; ?>

        <!-- HEADER -->
        <header class="topbar">
            <h1 class="topbar-title">Add Product</h1>
            <div class="topbar-right">
                <div class="topbar-user">
                    <span>👤 <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></span>
                    <a href="Main/logout.php" class="topbar-logout-btn">Logout</a>
                </div>
            </div>
        </header>

        <!-- MAIN CONTENT -->
        <main class="main-content">

            <!-- ======================== ADD PRODUCT FORM ======================== -->
            <section class="card-section">
                <div class="card-header-tag">New Product</div>
                <form id="addProductForm" class="product-form">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="productName">Product Name</label>
                            <input type="text" id="productName" name="product_name" placeholder="Enter product name" required />
                        </div>
                        <div class="form-group">
                            <label for="productPublisher">Publisher</label>
                            <div style="display:flex;gap:8px;align-items:center">
                                <select id="productPublisher" name="fk_publisher_id" required style="flex:1">
                                    <option value="">Select Publisher</option>
                                </select>
                                <button type="button" class="btn-primary" onclick="document.getElementById('publisherSection').scrollIntoView({behavior:'smooth'})" title="Manage Publishers" style="padding:8px 14px;white-space:nowrap;font-size:.85rem">+ New</button>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn-primary">+ Add Product</button>
                </form>
            </section>

            <!-- ======================== PUBLISHER SECTION ======================== -->
            <section class="card-section" id="publisherSection">
                <div class="card-header-tag">Publishers</div>
                <form id="addPublisherForm" class="product-form">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="publisherName">Publisher Name</label>
                            <input type="text" id="publisherName" name="publisher_name" placeholder="Enter publisher name" required />
                        </div>
                    </div>
                    <button type="submit" class="btn-primary">+ Add Publisher</button>
                </form>
                <div class="table-wrapper" style="margin-top:18px">
                    <table class="product-table" id="publisherTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Publisher Name</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="publisherTableBody">
                        </tbody>
                    </table>
                    <p class="empty-msg" id="pubEmptyMsg">No publishers found.</p>
                </div>
            </section>

            <!-- ======================== PRODUCT TABLE ======================== -->
            <section class="card-section">
                <div class="card-header-tag">Current Products</div>
                <div class="table-wrapper">
                    <table class="product-table" id="productTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Product Name</th>
                                <th>Publisher</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="productTableBody">
                            <!-- Rows loaded via AJAX -->
                        </tbody>
                    </table>
                    <p class="empty-msg" id="emptyMsg">No products found.</p>
                </div>
            </section>

        </main>
    </div>

    <!-- ======================== UPDATE MODAL ======================== -->
    <div class="modal-overlay" id="updateModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3>Update Product</h3>
                <button class="modal-close" id="closeModal">&times;</button>
            </div>
            <form id="updateProductForm">
                <input type="hidden" id="updateId" name="product_id" />
                <div class="form-grid">
                    <div class="form-group">
                        <label for="updateName">Product Name</label>
                        <input type="text" id="updateName" name="product_name" required />
                    </div>
                    <div class="form-group">
                        <label for="updatePublisher">Publisher</label>
                        <select id="updatePublisher" name="fk_publisher_id" required>
                            <option value="">Select Publisher</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn-primary btn-update">Save Changes</button>
            </form>
        </div>
    </div>

    <!-- ======================== PUBLISHER UPDATE MODAL ======================== -->
    <div class="modal-overlay" id="pubUpdateModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3>Update Publisher</h3>
                <button class="modal-close" id="closePubModal">&times;</button>
            </div>
            <form id="updatePublisherForm">
                <input type="hidden" id="updatePubId" name="publisher_id" />
                <div class="form-grid">
                    <div class="form-group">
                        <label for="updatePubName">Publisher Name</label>
                        <input type="text" id="updatePubName" name="publisher_name" required />
                    </div>
                </div>
                <button type="submit" class="btn-primary btn-update">Save Changes</button>
            </form>
        </div>
    </div>

    <script>
    // ===================== HELPERS =====================
    function esc(str) { const d = document.createElement('div'); d.textContent = str; return d.innerHTML; }

    // ===================== AJAX HELPERS =====================

    // Load all products into the table
    function loadProducts() {
        fetch('Main/get_products.php')
            .then(res => res.json())
            .then(data => {
                const tbody = document.getElementById('productTableBody');
                const emptyMsg = document.getElementById('emptyMsg');
                tbody.innerHTML = '';

                if (data.length === 0) {
                    emptyMsg.style.display = 'block';
                    return;
                }
                emptyMsg.style.display = 'none';

                data.forEach((p, i) => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${i + 1}</td>
                        <td>${esc(p.product_name)}</td>
                        <td>${esc(p.publisher_name)}</td>
                        <td class="action-btns">
                            <button class="btn-edit">Edit</button>
                            <button class="btn-delete">Remove</button>
                        </td>`;
                    tr.querySelector('.btn-edit').addEventListener('click', () => openUpdate(p.product_id, p.product_name, p.fk_publisher_id));
                    tr.querySelector('.btn-delete').addEventListener('click', () => deleteProduct(p.product_id));
                    tbody.appendChild(tr);
                });
            });
    }

    // Add product
    document.getElementById('addProductForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);

        fetch('Main/add_product.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    this.reset();
                    loadProducts();
                } else {
                    alert(data.message || 'Error adding product');
                }
            });
    });

    // Delete product
    function deleteProduct(id) {
        if (!confirm('Remove this product?')) return;

        fetch('Main/delete_product.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'product_id=' + id
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) loadProducts();
            else alert(data.message || 'Error removing product');
        })
        .catch(err => { alert('Failed to delete product. It may be linked to stock records.'); console.error(err); });
    }

    // Open update modal
    function openUpdate(id, name, publisherId) {
        document.getElementById('updateId').value = id;
        document.getElementById('updateName').value = name;
        document.getElementById('updatePublisher').value = publisherId;
        document.getElementById('updateModal').classList.add('active');
    }

    // Close modal
    document.getElementById('closeModal').addEventListener('click', () => {
        document.getElementById('updateModal').classList.remove('active');
    });
    document.getElementById('updateModal').addEventListener('click', (e) => {
        if (e.target === e.currentTarget) e.currentTarget.classList.remove('active');
    });

    // Update product
    document.getElementById('updateProductForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);

        fetch('Main/update_product.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('updateModal').classList.remove('active');
                    loadProducts();
                } else {
                    alert(data.message || 'Error updating product');
                }
            });
    });

    // ===================== PUBLISHER LOGIC =====================

    // Load publishers into table
    function loadPublishers() {
        fetch('Main/get_publishers.php')
            .then(res => res.json())
            .then(data => {
                const tbody = document.getElementById('publisherTableBody');
                const emptyMsg = document.getElementById('pubEmptyMsg');
                tbody.innerHTML = '';

                if (data.length === 0) {
                    emptyMsg.style.display = 'block';
                    return;
                }
                emptyMsg.style.display = 'none';

                data.forEach((pub, i) => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${i + 1}</td>
                        <td>${esc(pub.publisher_name)}</td>
                        <td class="action-btns">
                            <button class="btn-edit">Edit</button>
                            <button class="btn-delete">Remove</button>
                        </td>`;
                    tr.querySelector('.btn-edit').addEventListener('click', () => openPubUpdate(pub.publisher_id, pub.publisher_name));
                    tr.querySelector('.btn-delete').addEventListener('click', () => deletePublisher(pub.publisher_id));
                    tbody.appendChild(tr);
                });
            });
    }

    // Refresh publisher dropdowns (both add-product and update-product selects)
    function refreshPublisherDropdowns() {
        fetch('Main/get_publishers.php')
            .then(res => res.json())
            .then(data => {
                const selects = [document.getElementById('productPublisher'), document.getElementById('updatePublisher')];
                selects.forEach(sel => {
                    const current = sel.value;
                    sel.innerHTML = '<option value="">Select Publisher</option>';
                    data.forEach(pub => {
                        sel.innerHTML += `<option value="${pub.publisher_id}">${pub.publisher_name}</option>`;
                    });
                    sel.value = current; // keep previous selection if still valid
                });
            });
    }

    // Add publisher
    document.getElementById('addPublisherForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);

        fetch('Main/add_publisher.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    this.reset();
                    loadPublishers();
                    refreshPublisherDropdowns();
                } else {
                    alert(data.message || 'Error adding publisher');
                }
            });
    });

    // Delete publisher
    function deletePublisher(id) {
        if (!confirm('Remove this publisher?')) return;

        fetch('Main/delete_publisher.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'publisher_id=' + id
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                loadPublishers();
                refreshPublisherDropdowns();
            } else {
                alert(data.message || 'Error removing publisher');
            }
        })
        .catch(err => { alert('Failed to delete publisher.'); console.error(err); });
    }

    // Open publisher update modal
    function openPubUpdate(id, name) {
        document.getElementById('updatePubId').value = id;
        document.getElementById('updatePubName').value = name;
        document.getElementById('pubUpdateModal').classList.add('active');
    }

    // Close publisher modal
    document.getElementById('closePubModal').addEventListener('click', () => {
        document.getElementById('pubUpdateModal').classList.remove('active');
    });
    document.getElementById('pubUpdateModal').addEventListener('click', (e) => {
        if (e.target === e.currentTarget) e.currentTarget.classList.remove('active');
    });

    // Update publisher
    document.getElementById('updatePublisherForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);

        fetch('Main/update_publisher.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('pubUpdateModal').classList.remove('active');
                    loadPublishers();
                    refreshPublisherDropdowns();
                    loadProducts(); // refresh product table in case publisher name changed
                } else {
                    alert(data.message || 'Error updating publisher');
                }
            });
    });

    // Load on page ready
    loadProducts();
    loadPublishers();
    refreshPublisherDropdowns();
    </script>

</body>
</html>