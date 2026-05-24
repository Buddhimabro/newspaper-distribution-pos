<?php include "connection.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management | PBK</title>
    <link rel="stylesheet" href="bootstrap.css">
    <link rel="stylesheet" href="home.css">
    <style>
        .user-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .user-stat-card { padding: 20px 22px; border-radius: 16px; background: #fff; border: 1.5px solid #e2e8f0; transition: transform 0.2s, box-shadow 0.2s; }
        .user-stat-card:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,0,0,0.06); }
        .user-stat-card .stat-num { font-size: 28px; font-weight: 800; line-height: 1.2; }
        .user-stat-card .stat-label { font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; margin-top: 4px; }

        .user-card { display: flex; align-items: center; gap: 16px; padding: 18px 22px; background: #fff; border-radius: 16px; border: 1.5px solid #e2e8f0; margin-bottom: 10px; transition: all 0.2s; }
        .user-card:hover { border-color: #cbd5e1; box-shadow: 0 4px 16px rgba(0,0,0,0.05); }
        .user-avatar { width: 46px; height: 46px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; font-weight: 800; color: #fff; flex-shrink: 0; }
        .user-avatar.admin-bg { background: linear-gradient(135deg, #6366f1, #4f46e5); }
        .user-avatar.manager-bg { background: linear-gradient(135deg, #f59e0b, #d97706); }
        .user-avatar.operator-bg { background: linear-gradient(135deg, #10b981, #059669); }
        .user-info { flex: 1; min-width: 0; }
        .user-info .name { font-size: 15px; font-weight: 700; color: #1e293b; }
        .user-info .you-tag { font-size: 11px; color: #94a3b8; font-weight: 400; }
        .user-role-badge { display: inline-block; padding: 4px 12px; border-radius: 8px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
        .badge-admin { background: #ede9fe; color: #6d28d9; }
        .badge-manager { background: #fef3c7; color: #92400e; }
        .badge-operator { background: #ecfdf5; color: #059669; }
        .user-actions { display: flex; gap: 8px; flex-shrink: 0; }
        .user-actions .ubtn { padding: 7px 16px; border-radius: 10px; font-size: 12px; font-weight: 600; cursor: pointer; border: 1.5px solid transparent; transition: all 0.15s; display: inline-flex; align-items: center; gap: 5px; }
        .ubtn-edit { background: #dbeafe; color: #2563eb; border-color: #bfdbfe; }
        .ubtn-edit:hover { background: #bfdbfe; transform: translateY(-1px); }
        .ubtn-reset { background: #fef3c7; color: #92400e; border-color: #fcd34d; }
        .ubtn-reset:hover { background: #fde68a; transform: translateY(-1px); }
        .ubtn-delete { background: #fee2e2; color: #dc2626; border-color: #fca5a5; }
        .ubtn-delete:hover { background: #fecaca; transform: translateY(-1px); }

        .add-form-row { display: grid; grid-template-columns: 1fr 1fr 1fr auto; gap: 14px; align-items: end; }
        @media (max-width: 768px) { .add-form-row { grid-template-columns: 1fr; } }

        /* Toast notification */
        .toast { position: fixed; bottom: 30px; right: 30px; padding: 14px 24px; border-radius: 12px; color: #fff; font-size: 14px; font-weight: 600; z-index: 10000; opacity: 0; transform: translateY(20px); transition: all 0.3s; pointer-events: none; box-shadow: 0 8px 30px rgba(0,0,0,0.2); }
        .toast.show { opacity: 1; transform: translateY(0); }
        .toast-success { background: #16a34a; }
        .toast-error { background: #dc2626; }
    </style>
</head>
<body>
<div class="dashboard">
    <?php $currentPage = 'users'; include "sidebar.php"; ?>
    <?php
        if (($_SESSION['role'] ?? 'operator') !== 'admin') {
            echo '<header class="topbar"><h1 class="topbar-title">Access Denied</h1></header>';
            echo '<main class="main-content"><p style="padding:30px;color:#f43f5e;font-size:18px;">You do not have permission to access this page.</p></main></div></body></html>';
            exit;
        }
    ?>
    <header class="topbar">
        <h1 class="topbar-title">👥 User Management</h1>
        <div class="topbar-right">
            <div class="topbar-user">
                <span>👤 <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></span>
                <a href="Main/logout.php" class="topbar-logout-btn">Logout</a>
            </div>
        </div>
    </header>
    <main class="main-content">

        <!-- STATS -->
        <div class="user-stats" id="userStats">
            <div class="user-stat-card">
                <div class="stat-num" style="color:#6366f1;" id="statTotal">0</div>
                <div class="stat-label">Total Users</div>
            </div>
            <div class="user-stat-card">
                <div class="stat-num" style="color:#7c3aed;" id="statAdmins">0</div>
                <div class="stat-label">Administrators</div>
            </div>
            <div class="user-stat-card">
                <div class="stat-num" style="color:#d97706;" id="statManagers">0</div>
                <div class="stat-label">Managers</div>
            </div>
            <div class="user-stat-card">
                <div class="stat-num" style="color:#059669;" id="statOperators">0</div>
                <div class="stat-label">Operators</div>
            </div>
        </div>

        <!-- ADD USER FORM -->
        <section class="card-section">
            <div class="card-header-tag">➕ Add New User</div>
            <form id="addUserForm">
                <div class="add-form-row">
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" placeholder="Enter username" required minlength="3" />
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" placeholder="Min 6 characters" required minlength="6" />
                    </div>
                    <div class="form-group">
                        <label>Role</label>
                        <select name="role" required>
                            <option value="operator">Operator</option>
                            <option value="manager">Manager</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn-primary" style="white-space:nowrap;">➕ Add User</button>
                    </div>
                </div>
            </form>
        </section>

        <!-- USER LIST -->
        <section class="card-section">
            <div class="card-header-tag">📋 All Users</div>
            <div id="userListContainer">
                <p style="color:#94a3b8;text-align:center;padding:30px;">Loading users...</p>
            </div>
        </section>

        <!-- EDIT MODAL -->
        <div class="modal-overlay" id="editModal">
            <div class="modal-box">
                <div class="modal-header">
                    <h3>✏️ Edit User</h3>
                    <button class="modal-close" id="editModalClose">&times;</button>
                </div>
                <form id="editUserForm">
                    <input type="hidden" name="user_id" id="editUserId" />
                    <div class="form-group" style="margin-bottom:14px;">
                        <label>Username</label>
                        <input type="text" name="username" id="editUsername" required minlength="3" />
                    </div>
                    <div class="form-group" style="margin-bottom:14px;">
                        <label>New Password <span style="font-weight:400;color:#94a3b8;font-size:11px;">(leave blank to keep current)</span></label>
                        <input type="password" name="password" id="editPassword" placeholder="Min 6 characters" minlength="6" />
                    </div>
                    <div class="form-group" style="margin-bottom:20px;">
                        <label>Role</label>
                        <select name="role" id="editRole">
                            <option value="operator">Operator</option>
                            <option value="manager">Manager</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div style="display:flex;gap:10px;justify-content:flex-end;">
                        <button type="button" class="btn-cancel" id="editCancelBtn" style="padding:10px 22px;border:1.5px solid #e2e8f0;border-radius:10px;cursor:pointer;background:#fff;font-size:14px;font-weight:600;color:#64748b;">Cancel</button>
                        <button type="submit" class="btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- RESET PASSWORD MODAL -->
        <div class="modal-overlay" id="resetPwModal">
            <div class="modal-box" style="max-width:420px;">
                <div class="modal-header">
                    <h3>🔑 Reset Password</h3>
                    <button class="modal-close" id="resetPwModalClose">&times;</button>
                </div>
                <p id="resetPwLabel" style="color:#64748b;font-size:13px;margin:-8px 0 18px;"></p>
                <form id="resetPwForm">
                    <input type="hidden" id="resetPwUserId" />
                    <div class="form-group" style="margin-bottom:14px;">
                        <label>New Password</label>
                        <input type="password" id="resetPwNew" required minlength="6" placeholder="Min 6 characters" />
                    </div>
                    <div class="form-group" style="margin-bottom:20px;">
                        <label>Confirm Password</label>
                        <input type="password" id="resetPwConfirm" required minlength="6" placeholder="Re-enter password" />
                    </div>
                    <p id="resetPwError" style="color:#f43f5e;font-size:13px;display:none;margin-bottom:10px;font-weight:500;"></p>
                    <div style="display:flex;gap:10px;justify-content:flex-end;">
                        <button type="button" class="btn-cancel" id="resetPwCancelBtn" style="padding:10px 22px;border:1.5px solid #e2e8f0;border-radius:10px;cursor:pointer;background:#fff;font-size:14px;font-weight:600;color:#64748b;">Cancel</button>
                        <button type="submit" style="padding:10px 22px;background:linear-gradient(135deg,#f59e0b,#d97706);color:#fff;border:none;border-radius:10px;cursor:pointer;font-weight:600;font-size:14px;transition:transform 0.15s,box-shadow 0.2s;">Reset Password</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- TOAST -->
        <div class="toast" id="toast"></div>

    </main>
</div>

<script>
function esc(s) {
    const d = document.createElement('div');
    d.textContent = s;
    return d.innerHTML;
}

function showToast(msg, type = 'success') {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.className = 'toast toast-' + type + ' show';
    setTimeout(() => t.classList.remove('show'), 3000);
}

const currentUsername = '<?= htmlspecialchars($_SESSION['username'] ?? '') ?>';

// Load users
function loadUsers() {
    fetch('Main/get_users.php')
        .then(r => r.json())
        .then(d => {
            if (!d.success) { showToast(d.message, 'error'); return; }
            const container = document.getElementById('userListContainer');
            container.innerHTML = '';

            // Update stats
            const admins = d.users.filter(u => u.role === 'admin').length;
            const managers = d.users.filter(u => u.role === 'manager').length;
            document.getElementById('statTotal').textContent = d.users.length;
            document.getElementById('statAdmins').textContent = admins;
            document.getElementById('statManagers').textContent = managers;
            document.getElementById('statOperators').textContent = d.users.length - admins - managers;

            if (d.users.length === 0) {
                container.innerHTML = '<p style="color:#94a3b8;text-align:center;padding:30px;">No users found.</p>';
                return;
            }

            d.users.forEach(u => {
                const isCurrentUser = u.username === currentUsername;
                const card = document.createElement('div');
                card.className = 'user-card';
                
                const initial = u.username.charAt(0).toUpperCase();
                const isAdmin = u.role === 'admin';
                const isManager = u.role === 'manager';
                const avatarClass = isAdmin ? 'admin-bg' : isManager ? 'manager-bg' : 'operator-bg';
                const badgeClass = isAdmin ? 'badge-admin' : isManager ? 'badge-manager' : 'badge-operator';
                const badgeLabel = isAdmin ? '🛡️ Admin' : isManager ? '📋 Manager' : '👤 Operator';

                card.innerHTML = `
                    <div class="user-avatar ${avatarClass}">${esc(initial)}</div>
                    <div class="user-info">
                        <div class="name">${esc(u.username)}${isCurrentUser ? ' <span class="you-tag">(you)</span>' : ''}</div>
                        <span class="user-role-badge ${badgeClass}">${badgeLabel}</span>
                    </div>
                    <div class="user-actions"></div>
                `;

                const actions = card.querySelector('.user-actions');

                const editBtn = document.createElement('button');
                editBtn.className = 'ubtn ubtn-edit';
                editBtn.innerHTML = '✏️ Edit';
                editBtn.addEventListener('click', () => openEditModal(u.user_id, u.username, u.role));
                actions.appendChild(editBtn);

                const resetBtn = document.createElement('button');
                resetBtn.className = 'ubtn ubtn-reset';
                resetBtn.innerHTML = '🔑 Reset PW';
                resetBtn.addEventListener('click', () => openResetPwModal(u.user_id, u.username));
                actions.appendChild(resetBtn);

                if (!isCurrentUser) {
                    const delBtn = document.createElement('button');
                    delBtn.className = 'ubtn ubtn-delete';
                    delBtn.innerHTML = '🗑️ Remove';
                    delBtn.addEventListener('click', () => deleteUser(u.user_id, u.username));
                    actions.appendChild(delBtn);
                }

                container.appendChild(card);
            });
        })
        .catch(() => showToast('Failed to load users', 'error'));
}

// Add user
document.getElementById('addUserForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const fd = new FormData(this);
    fetch('Main/add_user.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(d => {
            if (d.success) {
                this.reset();
                loadUsers();
                showToast('User added successfully');
            } else {
                showToast(d.message, 'error');
            }
        })
        .catch(() => showToast('Connection error', 'error'));
});

// Edit modal
function openEditModal(userId, username, role) {
    document.getElementById('editUserId').value = userId;
    document.getElementById('editUsername').value = username;
    document.getElementById('editPassword').value = '';
    document.getElementById('editRole').value = role;
    document.getElementById('editModal').classList.add('active');
}

function closeEditModal() {
    document.getElementById('editModal').classList.remove('active');
}

document.getElementById('editModalClose').addEventListener('click', closeEditModal);
document.getElementById('editCancelBtn').addEventListener('click', closeEditModal);
document.getElementById('editModal').addEventListener('click', function(e) {
    if (e.target === this) closeEditModal();
});

document.getElementById('editUserForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const fd = new FormData(this);
    fetch('Main/update_user.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(d => {
            if (d.success) {
                closeEditModal();
                loadUsers();
                showToast('User updated successfully');
            } else {
                showToast(d.message, 'error');
            }
        })
        .catch(() => showToast('Connection error', 'error'));
});

// Delete user
function deleteUser(userId, username) {
    if (!confirm(`Are you sure you want to delete user "${username}"? This cannot be undone.`)) return;
    const fd = new FormData();
    fd.append('user_id', userId);
    fetch('Main/delete_user.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(d => {
            if (d.success) {
                loadUsers();
                showToast('User removed successfully');
            } else {
                showToast(d.message, 'error');
            }
        })
        .catch(() => showToast('Connection error', 'error'));
}

// Reset Password modal
function openResetPwModal(userId, username) {
    document.getElementById('resetPwUserId').value = userId;
    document.getElementById('resetPwLabel').textContent = 'Set a new password for "' + username + '"';
    document.getElementById('resetPwNew').value = '';
    document.getElementById('resetPwConfirm').value = '';
    document.getElementById('resetPwError').style.display = 'none';
    document.getElementById('resetPwModal').classList.add('active');
    setTimeout(() => document.getElementById('resetPwNew').focus(), 100);
}

function closeResetPwModal() {
    document.getElementById('resetPwModal').classList.remove('active');
}

document.getElementById('resetPwModalClose').addEventListener('click', closeResetPwModal);
document.getElementById('resetPwCancelBtn').addEventListener('click', closeResetPwModal);
document.getElementById('resetPwModal').addEventListener('click', function(e) {
    if (e.target === this) closeResetPwModal();
});

document.getElementById('resetPwForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const errEl = document.getElementById('resetPwError');
    const pw = document.getElementById('resetPwNew').value;
    const cfm = document.getElementById('resetPwConfirm').value;
    
    if (pw !== cfm) {
        errEl.textContent = 'Passwords do not match';
        errEl.style.display = 'block';
        return;
    }
    
    const fd = new FormData();
    fd.append('user_id', document.getElementById('resetPwUserId').value);
    fd.append('password', pw);
    
    fetch('Main/reset_password.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(d => {
            if (d.success) {
                closeResetPwModal();
                showToast('Password reset successfully');
            } else {
                errEl.textContent = d.message;
                errEl.style.display = 'block';
            }
        })
        .catch(() => {
            errEl.textContent = 'Connection error';
            errEl.style.display = 'block';
        });
});

loadUsers();
</script>
</body>
</html>
