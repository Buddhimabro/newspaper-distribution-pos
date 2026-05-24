<?php include "connection.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | PBK POS</title>
    <link rel="stylesheet" href="bootstrap.css">
    <link rel="stylesheet" href="home.css">
</head>
<body>
<div class="dashboard">
    <?php $currentPage = 'home'; include "sidebar.php"; ?>
    <header class="topbar">
        <h1 class="topbar-title">📊 Dashboard</h1>
        <div class="topbar-right">
            <span class="topbar-date"><?= date('l, d M Y') ?></span>
            <div class="topbar-user">
                <span>👤 <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></span>
                <a href="Main/logout.php" class="topbar-logout-btn">Logout</a>
            </div>
        </div>
    </header>
    <main class="main-content">

        <!-- GREETING -->
        <div class="dash-greeting">
            <h2>Welcome back 👋</h2>
            <p>Here's what's happening with your business today.</p>
        </div>

        <!-- STATS CARDS -->
        <?php
            $totalProducts = Database::search("SELECT COUNT(*) as c FROM product WHERE deleted_at IS NULL")->fetch_assoc()['c'];
            $totalDealers  = Database::search("SELECT COUNT(*) as c FROM sub_name WHERE deleted_at IS NULL")->fetch_assoc()['c'];
            $todaySales    = Database::search("SELECT IFNULL(SUM(total_amount),0) as t FROM shop_sales WHERE issued_date = CURDATE()")->fetch_assoc()['t'];
            $todayOrders   = Database::search("SELECT COUNT(*) as c FROM shop_sales WHERE issued_date = CURDATE()")->fetch_assoc()['c'];
            $totalStock    = Database::search("SELECT IFNULL(SUM(CAST(ds.quantity_availalble AS UNSIGNED)),0) as t FROM daily_stock ds WHERE ds.date = CURDATE()")->fetch_assoc()['t'];
            $todayPayments = Database::search("SELECT IFNULL(SUM(payment_ammount),0) as t FROM payments WHERE payment_date = CURDATE()")->fetch_assoc()['t'];
            $totalOutstanding = Database::search("
                SELECT IFNULL(SUM(latest_bal), 0) AS total 
                FROM (
                    SELECT l1.balance_after AS latest_bal 
                    FROM ledger l1 
                    INNER JOIN (SELECT sub_id, MAX(ledger_id) AS max_id FROM ledger GROUP BY sub_id) l2 
                    ON l1.ledger_id = l2.max_id
                    WHERE l1.balance_after > 0
                ) outstanding
            ")->fetch_assoc()['total'];
            $monthSales = Database::search("SELECT IFNULL(SUM(total_amount),0) as t FROM shop_sales WHERE MONTH(issued_date) = MONTH(CURDATE()) AND YEAR(issued_date) = YEAR(CURDATE())")->fetch_assoc()['t'];
        ?>
        <div class="stats-grid">
            <div class="stat-card stat-card--sales">
                <div class="stat-icon">💰</div>
                <div class="stat-body">
                    <div class="stat-label">Today's Sales</div>
                    <div class="stat-value">Rs. <?= number_format($todaySales, 2) ?></div>
                    <div class="stat-sub"><?= $todayOrders ?> order<?= $todayOrders != 1 ? 's' : '' ?> today</div>
                </div>
            </div>
            <div class="stat-card stat-card--payments">
                <div class="stat-icon">🏦</div>
                <div class="stat-body">
                    <div class="stat-label">Today's Payments</div>
                    <div class="stat-value">Rs. <?= number_format($todayPayments, 2) ?></div>
                    <div class="stat-sub">Received today</div>
                </div>
            </div>
            <div class="stat-card stat-card--outstanding">
                <div class="stat-icon">⚠️</div>
                <div class="stat-body">
                    <div class="stat-label">Total Outstanding</div>
                    <div class="stat-value">Rs. <?= number_format($totalOutstanding, 2) ?></div>
                    <div class="stat-sub">Across all dealers</div>
                </div>
            </div>
            <div class="stat-card stat-card--month">
                <div class="stat-icon">📈</div>
                <div class="stat-body">
                    <div class="stat-label">This Month</div>
                    <div class="stat-value">Rs. <?= number_format($monthSales, 2) ?></div>
                    <div class="stat-sub"><?= date('F Y') ?></div>
                </div>
            </div>
        </div>

        <!-- SECONDARY STATS ROW -->
        <div class="mini-stats-row">
            <div class="mini-stat">
                <span class="mini-stat-icon">📦</span>
                <div>
                    <div class="mini-stat-value"><?= $totalProducts ?></div>
                    <div class="mini-stat-label">Products</div>
                </div>
            </div>
            <div class="mini-stat">
                <span class="mini-stat-icon">👥</span>
                <div>
                    <div class="mini-stat-value"><?= $totalDealers ?></div>
                    <div class="mini-stat-label">Sub-Dealers</div>
                </div>
            </div>
            <div class="mini-stat">
                <span class="mini-stat-icon">📋</span>
                <div>
                    <div class="mini-stat-value"><?= number_format($totalStock) ?></div>
                    <div class="mini-stat-label">Stock Available</div>
                </div>
            </div>
        </div>

        <!-- ===================== DEALER OUTSTANDING SLIDER ===================== -->
        <section class="card-section dealer-slider-section">
            <div class="slider-header">
                <div class="card-header-tag">🏷️ Dealer Outstanding Balances</div>
                <div class="slider-controls">
                    <button class="slider-btn" id="sliderPrev" onclick="slideOutstanding(-1)">‹</button>
                    <button class="slider-btn" id="sliderNext" onclick="slideOutstanding(1)">›</button>
                </div>
            </div>
            <div class="slider-viewport" id="sliderViewport">
                <div class="slider-track" id="sliderTrack">
                    <?php
                        // Get all dealers with their latest balance
                        $dealerBals = Database::search("
                            SELECT sn.sub_id, sn.sub_name, sn.owner_name, sn.mobile_number,
                                   IFNULL(lb.balance_after, 0) AS balance,
                                   IFNULL(tp.total_purchases, 0) AS total_purchases,
                                   IFNULL(tpay.total_payments, 0) AS total_payments
                            FROM sub_name sn
                            LEFT JOIN (
                                SELECT l1.sub_id, l1.balance_after
                                FROM ledger l1
                                INNER JOIN (SELECT sub_id, MAX(ledger_id) AS max_id FROM ledger GROUP BY sub_id) l2
                                ON l1.ledger_id = l2.max_id
                            ) lb ON sn.sub_id = lb.sub_id
                            LEFT JOIN (
                                SELECT fk_sub_id, SUM(total_amount) AS total_purchases FROM shop_sales GROUP BY fk_sub_id
                            ) tp ON sn.sub_id = tp.fk_sub_id
                            LEFT JOIN (
                                SELECT sub_id, SUM(payment_ammount) AS total_payments FROM payments GROUP BY sub_id
                            ) tpay ON sn.sub_id = tpay.sub_id
                            WHERE sn.deleted_at IS NULL
                            ORDER BY IFNULL(lb.balance_after, 0) DESC
                        ");
                        $dealerCount = 0;
                        while ($d = $dealerBals->fetch_assoc()) {
                            $dealerCount++;
                            $bal = floatval($d['balance']);
                            $purchases = floatval($d['total_purchases']);
                            $payments = floatval($d['total_payments']);
                            
                            // Determine status
                            if ($bal > 0) {
                                $statusClass = 'outstanding-due';
                                $statusText = 'Due';
                                $statusIcon = '🔴';
                            } elseif ($bal < 0) {
                                $statusClass = 'outstanding-credit';
                                $statusText = 'Credit';
                                $statusIcon = '🟢';
                            } else {
                                $statusClass = 'outstanding-settled';
                                $statusText = 'Settled';
                                $statusIcon = '✅';
                            }

                            // Payment progress (how much of purchases have been paid)
                            $progressPct = ($purchases > 0) ? min(round(($payments / $purchases) * 100), 100) : 100;
                    ?>
                    <div class="slider-card <?= $statusClass ?>">
                        <div class="slider-card-header">
                            <div class="slider-dealer-name"><?= htmlspecialchars($d['sub_name']) ?></div>
                            <span class="slider-status-badge <?= $statusClass ?>"><?= $statusIcon ?> <?= $statusText ?></span>
                        </div>
                        <div class="slider-dealer-owner"><?= htmlspecialchars($d['owner_name']) ?></div>
                        
                        <div class="slider-balance <?= $statusClass ?>">
                            Rs. <?= number_format(abs($bal), 2) ?>
                        </div>

                        <div class="slider-progress-wrap">
                            <div class="slider-progress-bar">
                                <div class="slider-progress-fill" style="width:<?= $progressPct ?>%"></div>
                            </div>
                            <div class="slider-progress-label"><?= $progressPct ?>% paid</div>
                        </div>

                        <div class="slider-card-footer">
                            <div class="slider-detail">
                                <span class="slider-detail-label">Purchases</span>
                                <span class="slider-detail-value">Rs. <?= number_format($purchases, 2) ?></span>
                            </div>
                            <div class="slider-detail">
                                <span class="slider-detail-label">Paid</span>
                                <span class="slider-detail-value" style="color:#16a34a;">Rs. <?= number_format($payments, 2) ?></span>
                            </div>
                        </div>

                        <a href="dealer-report.php" class="slider-card-link">View Full Report →</a>
                    </div>
                    <?php } ?>
                    <?php if ($dealerCount === 0): ?>
                    <div class="slider-empty">No dealers found. Add sub-dealers to see their balances.</div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="slider-dots" id="sliderDots"></div>
        </section>

        <!-- MAIN CONTENT GRID (Quick Access + Recent Sales side by side) -->
        <div class="dash-content-grid">

            <!-- QUICK ACCESS -->
            <section class="card-section">
                <div class="card-header-tag">⚡ Quick Access</div>
                <div class="quick-tiles">
                    <a href="billing.php" class="quick-tile quick-tile--order">
                        <span class="quick-tile-icon">🧾</span>
                        <span class="quick-tile-label">New Order</span>
                    </a>
                    <a href="payments.php" class="quick-tile quick-tile--payment">
                        <span class="quick-tile-icon">💳</span>
                        <span class="quick-tile-label">Record Payment</span>
                    </a>
                    <a href="daily-stock.php" class="quick-tile quick-tile--stock">
                        <span class="quick-tile-icon">📋</span>
                        <span class="quick-tile-label">Daily Stock</span>
                    </a>
                    <a href="Add-product.php" class="quick-tile quick-tile--product">
                        <span class="quick-tile-icon">📦</span>
                        <span class="quick-tile-label">Add Product</span>
                    </a>
                    <a href="sub-dealers.php" class="quick-tile quick-tile--dealer">
                        <span class="quick-tile-icon">👥</span>
                        <span class="quick-tile-label">Sub-Dealers</span>
                    </a>
                    <a href="returns.php" class="quick-tile quick-tile--return">
                        <span class="quick-tile-icon">↩️</span>
                        <span class="quick-tile-label">Returns</span>
                    </a>
                </div>
            </section>

            <!-- RECENT SALES -->
            <section class="card-section">
                <div class="card-header-tag">🕐 Recent Sales</div>
                <div class="table-wrapper">
                    <table class="product-table">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Sub-Dealer</th>
                                <th>Qty</th>
                                <th>Total (Rs.)</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                                $recent = Database::search("SELECT ss.sales_id, ss.quantity, ss.total_amount, ss.issued_date, sn.sub_name 
                                                            FROM shop_sales ss 
                                                            LEFT JOIN sub_name sn ON ss.fk_sub_id = sn.sub_id 
                                                            ORDER BY ss.sales_id DESC LIMIT 8");
                                if ($recent->num_rows === 0) {
                                    echo '<tr><td colspan="5" style="text-align:center;color:#94a3b8;padding:20px;">No sales yet</td></tr>';
                                } else {
                                    while ($r = $recent->fetch_assoc()) {
                                        echo '<tr>
                                            <td><span style="font-weight:600;color:#6366f1;">#'.$r['sales_id'].'</span></td>
                                            <td>'.$r['sub_name'].'</td>
                                            <td>'.$r['quantity'].'</td>
                                            <td><strong>Rs. '.number_format($r['total_amount'],2).'</strong></td>
                                            <td>'.$r['issued_date'].'</td>
                                        </tr>';
                                    }
                                }
                            ?>
                        </tbody>
                    </table>
                </div>
            </section>

        </div><!-- /dash-content-grid -->

    </main>
</div>

<script>
// ===================== DEALER OUTSTANDING SLIDER =====================
const track = document.getElementById('sliderTrack');
const viewport = document.getElementById('sliderViewport');
const dotsContainer = document.getElementById('sliderDots');
let currentSlide = 0;
let cardsPerView = 3;
let totalCards = track ? track.querySelectorAll('.slider-card').length : 0;
let totalSlides = 0;
let autoSlideTimer = null;

function calculateSlider() {
    const viewportWidth = viewport.offsetWidth;
    if (viewportWidth < 500) {
        cardsPerView = 1;
    } else if (viewportWidth < 800) {
        cardsPerView = 2;
    } else {
        cardsPerView = 3;
    }
    totalSlides = Math.max(1, Math.ceil(totalCards / cardsPerView));
    
    // Set card widths
    const gap = 16;
    const cardWidth = (viewportWidth - (gap * (cardsPerView - 1))) / cardsPerView;
    track.querySelectorAll('.slider-card').forEach(card => {
        card.style.minWidth = cardWidth + 'px';
        card.style.maxWidth = cardWidth + 'px';
    });

    // Build dots
    dotsContainer.innerHTML = '';
    for (let i = 0; i < totalSlides; i++) {
        const dot = document.createElement('button');
        dot.className = 'slider-dot' + (i === currentSlide ? ' active' : '');
        dot.onclick = () => goToSlide(i);
        dotsContainer.appendChild(dot);
    }

    goToSlide(Math.min(currentSlide, totalSlides - 1));
}

function goToSlide(index) {
    currentSlide = index;
    const gap = 16;
    const cardWidth = track.querySelector('.slider-card') ? 
        track.querySelector('.slider-card').offsetWidth + gap : 0;
    const offset = currentSlide * cardsPerView * cardWidth;
    track.style.transform = `translateX(-${offset}px)`;
    
    // Update dots
    dotsContainer.querySelectorAll('.slider-dot').forEach((dot, i) => {
        dot.classList.toggle('active', i === currentSlide);
    });
}

function slideOutstanding(dir) {
    let next = currentSlide + dir;
    if (next < 0) next = totalSlides - 1;
    if (next >= totalSlides) next = 0;
    goToSlide(next);
    resetAutoSlide();
}

function resetAutoSlide() {
    if (autoSlideTimer) clearInterval(autoSlideTimer);
    autoSlideTimer = setInterval(() => {
        slideOutstanding(1);
    }, 5000);
}

if (totalCards > 0) {
    calculateSlider();
    resetAutoSlide();
    window.addEventListener('resize', () => {
        calculateSlider();
    });
}
</script>
</body>
</html>