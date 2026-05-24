<?php
// sidebar.php — shared sidebar component
// Set $currentPage before including to highlight the active link
if (!isset($currentPage)) { $currentPage = ''; }
if (session_status() === PHP_SESSION_NONE) { session_start(); }
// Redirect to login if not logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: index.php');
    exit;
}
$userRole = $_SESSION['role'] ?? 'operator';
$isAdmin = $userRole === 'admin';
$isManagerOrAbove = in_array($userRole, ['admin', 'manager']);

// Load business settings
include_once __DIR__ . "/Main/settings_helper.php";
$biz = getBusinessSettings();
?>
<aside class="sidebar">
    <div class="sidebar-brand" style="display:flex;align-items:center;gap:12px;">
        <img src="<?= htmlspecialchars($biz['business_logo']) ?>" alt="Logo" style="width:38px;height:38px;border-radius:8px;object-fit:contain;background:#fff;padding:2px;" />
        <span><?= htmlspecialchars($biz['business_name']) ?></span>
    </div>
    <nav class="sidebar-nav">
        <a href="home.php" class="sidebar-link <?= $currentPage === 'home' ? 'active' : '' ?>">🏠 Dashboard</a>
        <?php if ($isManagerOrAbove): ?>
        <a href="Add-product.php" class="sidebar-link <?= $currentPage === 'products' ? 'active' : '' ?>">📦 Products</a>
        <a href="daily-stock.php" class="sidebar-link <?= $currentPage === 'stock' ? 'active' : '' ?>">📋 Daily Stock</a>
        <a href="sub-dealers.php" class="sidebar-link <?= $currentPage === 'dealers' ? 'active' : '' ?>">👥 Sub-Dealers</a>
        <?php endif; ?>
        <a href="billing.php" class="sidebar-link <?= $currentPage === 'billing' ? 'active' : '' ?>">🧾 New Order</a>
        <a href="bill-history.php" class="sidebar-link <?= $currentPage === 'bills' ? 'active' : '' ?>">📄 Bill History</a>
        <a href="returns.php" class="sidebar-link <?= $currentPage === 'returns' ? 'active' : '' ?>">↩️ Returns</a>
        <a href="payments.php" class="sidebar-link <?= $currentPage === 'payments' ? 'active' : '' ?>">💰 Payments</a>
        <a href="dealer-report.php" class="sidebar-link <?= $currentPage === 'report' ? 'active' : '' ?>">📊 Dealer Report</a>
        <?php if ($isManagerOrAbove): ?>
        <a href="daily-summary.php" class="sidebar-link <?= $currentPage === 'summary' ? 'active' : '' ?>">📋 Daily Summary</a>
        <?php endif; ?>
        <?php if ($isAdmin): ?>
        <a href="user-management.php" class="sidebar-link <?= $currentPage === 'users' ? 'active' : '' ?>">🔐 User Management</a>
        <a href="settings.php" class="sidebar-link <?= $currentPage === 'settings' ? 'active' : '' ?>">⚙️ Settings</a>
        <?php endif; ?>
    </nav>
    <div class="sidebar-footer">
        <div class="sidebar-user">👤 <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?> <span style="font-size:11px;opacity:0.7;text-transform:uppercase;">(<?= htmlspecialchars($_SESSION['role'] ?? 'operator') ?>)</span></div>
        <a href="Main/logout.php" class="sidebar-link sidebar-logout">🚪 Logout</a>
    </div>
</aside>
